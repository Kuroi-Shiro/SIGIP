<?php

namespace App\Http\Controllers;

use App\Models\Entrega;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use App\Http\Controllers\Concerns\FiltraListados;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Http\Requests\ActualizarEntregaRequest;
use App\Http\Requests\GuardarEntregaRequest;
use Illuminate\Support\Facades\DB;

class EntregaController extends Controller
{
    use FiltraListados;

    public function index(Request $request): View
    {
        $esAdmin = auth()->user()->rol === 'Administrador';

        $buscar = $this->texto($request);
        $estado = $this->opcion($request, 'estado', ['pendiente', 'completado', 'cancelado']);
        $desde = $this->fecha($request, 'desde');
        $hasta = $this->fecha($request, 'hasta');
        $responsable = $esAdmin ? $this->entero($request, 'usuario_id') : null;

        $consulta = Entrega::with(['usuario', 'productos']);

        // El empleado solo ve sus propias entregas; los filtros se aplican encima
        if (! $esAdmin) {
            $consulta->where('usuario_id', auth()->id());
        }

        $consulta
            ->when($buscar !== null, fn ($q) => $q->where(function ($w) use ($buscar) {
                $w->where('cliente', 'like', "%{$buscar}%")
                    ->orWhere('destino', 'like', "%{$buscar}%")
                    ->orWhere('telefono_cliente', 'like', "%{$buscar}%");

                if (ctype_digit($buscar)) {
                    $w->orWhere('id', (int) $buscar);
                }
            }))
            ->when($estado !== null, fn ($q) => $q->where('estado', $estado))
            ->when($responsable !== null, fn ($q) => $q->where('usuario_id', $responsable))
            ->when($desde !== null, fn ($q) => $q->whereDate('fecha_entrega', '>=', $desde))
            ->when($hasta !== null, fn ($q) => $q->whereDate('fecha_entrega', '<=', $hasta));

        $entregas = $consulta->orderByDesc('fecha_entrega')->paginate(10)->withQueryString();

        return view('entregas.index', [
            'entregas' => $entregas,
            'responsables' => $esAdmin
                ? \App\Models\Usuario::orderBy('nombre')->pluck('nombre', 'usuario_id')
                : collect(),
            'hayFiltros' => $this->hayFiltros($request),
        ]);
    }



    public function create(): View
    {
        $productos = Producto::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view('entregas.create', compact('productos'));
    }



    public function store(GuardarEntregaRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        if (auth()->user()->rol !== 'Administrador') {
            $datos['usuario_id'] = auth()->id();
        }

        $productosSolicitud = $datos['productos'];
        unset($datos['productos']);

        DB::transaction(function () use ($datos, $productosSolicitud) {
            $entrega = Entrega::create($datos);

            $productos = [];

            foreach ($productosSolicitud as $producto) {
                $productos[$producto['producto_id']] = [
                    'cantidad' => $producto['cantidad'],
                ];
            }

            $entrega->productos()->sync($productos);
        });

        return redirect()
            ->route('entregas.index')
            ->with('exito', 'Entrega registrada correctamente.');
    }



    public function show(Entrega $entrega): View
    {
        abort_unless(
            auth()->user()->rol === 'Administrador' || $entrega->usuario_id == auth()->id(),
            403,
            'No cuenta con permisos para consultar esta entrega.'
        );

        $entrega->load(['usuario', 'productos']);

        return view('entregas.show', compact('entrega'));
    }



    public function edit(Entrega $entrega): View
    {
        abort_unless(
            auth()->user()->rol === 'Administrador' || $entrega->usuario_id == auth()->id(),
            403,
            'No cuenta con permisos para modificar esta entrega.'
        );

        $entrega->load('productos');

        $productos = Producto::where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view(
            'entregas.edit',
            compact('entrega', 'productos')
        );
    }



    public function update( ActualizarEntregaRequest $request, Entrega $entrega): RedirectResponse 
    {
        abort_unless(
            auth()->user()->rol === 'Administrador' || $entrega->usuario_id == auth()->id(),
            403,
            'No cuenta con permisos para modificar esta entrega.'
        );

        $datos = $request->validated();

        $productosSolicitud = $datos['productos'];
        unset($datos['productos']);

        DB::transaction(function () use (
            $datos,
            $productosSolicitud,
            $entrega
        ) {
            $entrega->update($datos);

            $productos = [];

            foreach ($productosSolicitud as $producto) {
                $productos[$producto['producto_id']] = [
                    'cantidad' => $producto['cantidad'],
                ];
            }

            $entrega->productos()->sync($productos);
        });

        return redirect()
            ->route('entregas.index')
            ->with('exito', 'Entrega actualizada correctamente.');
    }



    public function destroy(Entrega $entrega): RedirectResponse
    {
        abort_unless(auth()->user()->rol === 'Administrador', 403, 'No cuenta con permisos para eliminar entregas.');
        $entrega->productos()->detach();

        $entrega->delete();

        return redirect()
            ->route('entregas.index')
            ->with('exito', 'Entrega eliminada.');
    }
}