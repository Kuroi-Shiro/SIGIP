<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Concerns\FiltraListados;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Http\Requests\ActualizarUsuarioRequest;
use App\Http\Requests\GuardarUsuarioRequest;

class UsuarioController extends Controller
{
    use FiltraListados;

    public function index(Request $request): View
    {
        $buscar = $this->texto($request);
        $rol = $this->opcion($request, 'rol', ['Administrador', 'Empleado']);
        $estado = $this->opcion($request, 'estado', ['activo', 'archivado']);

        $usuarios = Usuario::withCount(['movimientos', 'entregas'])
            ->when($buscar !== null, fn ($q) => $q->where(function ($w) use ($buscar) {
                $w->where('nombre', 'like', "%{$buscar}%")
                    ->orWhere('email', 'like', "%{$buscar}%");
            }))
            ->when($rol !== null, fn ($q) => $q->where('rol', $rol))
            ->when($estado !== null, fn ($q) => $q->where('activo', $estado === 'activo'))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'hayFiltros' => $this->hayFiltros($request),
        ]);
    }

    public function create(): View
    {
        return view('usuarios.create');
    }

    public function store(GuardarUsuarioRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        unset($datos['password_confirmation']);

        $datos['password'] = Hash::make($datos['password']);
        $datos['activo'] = true;

        $usuario = Usuario::create($datos);

        // Envía el correo para que el usuario verifique su dirección
        $usuario->sendEmailVerificationNotification();

        return redirect()
            ->route('usuarios.index')
            ->with('exito', 'Usuario registrado correctamente. Se envió un correo de verificación.');
    }

    public function show(Usuario $usuario): View
    {
        $usuario->loadCount(['movimientos', 'entregas']);

        $usuario->load([
            'movimientos' => fn ($consulta) => $consulta->with('producto')->latest('fecha_movimiento')->limit(5),
            'entregas'    => fn ($consulta) => $consulta->latest('fecha_entrega')->limit(5),
        ]);

        return view('usuarios.show', compact('usuario'));
    }

    public function edit(Usuario $usuario): View
    {
        return view('usuarios.edit', compact('usuario'));
    }

    public function update( ActualizarUsuarioRequest $request, Usuario $usuario): RedirectResponse
    {
        $datos = $request->validated();

        unset($datos['password_confirmation']);

        if (!empty($datos['password'])) {
            $datos['password'] = Hash::make($datos['password']);
        } else {
            unset($datos['password']);
        }

        // Si cambia el correo, hay que verificarlo de nuevo
        $correoCambio = isset($datos['email']) && $datos['email'] !== $usuario->email;

        if ($correoCambio) {
            $datos['email_verified_at'] = null;
        }

        $usuario->update($datos);

        if ($correoCambio) {
            $usuario->sendEmailVerificationNotification();
        }

        return redirect()
            ->route('usuarios.index')
            ->with('exito', $correoCambio
                ? 'Usuario actualizado. Se envió un correo para verificar el nuevo correo.'
                : 'Usuario actualizado correctamente.');
    }

    public function destroy(Usuario $usuario): RedirectResponse
    {
        if (auth()->user()->is($usuario)) {
            return redirect()
                ->route('usuarios.index')
                ->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        if ($usuario->movimientos()->exists() || $usuario->entregas()->exists()) {
            return redirect()
                ->route('usuarios.index')
                ->with('error', 'No se puede eliminar un usuario con movimientos o entregas. Archívalo en su lugar.');
        }

        try {
            DB::transaction(function () use ($usuario) {
                // Estas tablas no tienen una clave foránea hacia usuarios.
                $usuario->tokens()->delete();
                DB::table('sessions')->where('user_id', $usuario->getKey())->delete();
                DB::table('password_reset_tokens')->where('email', $usuario->email)->delete();

                // Las passkeys se eliminan por la clave foránea con cascada.
                $usuario->delete();
            });
        } catch (QueryException $exception) {
            report($exception);

            return redirect()
                ->route('usuarios.index')
                ->with('error', 'No fue posible eliminar el usuario. Comprueba que no existan restricciones que impidan eliminarlo.');
        }

        return redirect()
            ->route('usuarios.index')
            ->with('exito', 'Usuario eliminado.');
    }

    public function archivar(Usuario $usuario): RedirectResponse
    {
        if (auth()->user()->is($usuario)) {
            return redirect()
                ->route('usuarios.index')
                ->with('error', 'No puedes archivar tu propia cuenta.');
        }

        if (!$usuario->activo) {
            return redirect()
                ->route('usuarios.index')
                ->with('error', 'El usuario ya se encuentra archivado.');
        }

        $usuario->update([
            'activo' => false,
        ]);

        return redirect()
            ->route('usuarios.index')
            ->with('exito', 'Usuario archivado.');
    }

    public function restaurar(Usuario $usuario): RedirectResponse
    {
        if ($usuario->activo) {
            return redirect()
                ->route('usuarios.index')
                ->with('error', 'El usuario ya se encuentra activo.');
        }

        $usuario->update([
            'activo' => true,
        ]);

        return redirect()
            ->route('usuarios.index')
            ->with('exito', 'Usuario restaurado.');
    }
}
