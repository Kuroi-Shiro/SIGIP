<?php

namespace Tests\Feature;

use App\Models\Entrega;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Control por rol (403 con «No cuenta con permisos para…») y mensajes de inicio de sesión.
 */
class PermisosYMensajesTest extends TestCase
{
    use RefreshDatabase;

    private function empleado(array $extra = []): Usuario
    {
        return Usuario::factory()->create(array_merge(['rol' => 'Empleado', 'activo' => true], $extra));
    }

    public function test_empleado_recibe_403_con_mensaje_por_accion(): void
    {
        $empleado = $this->empleado();

        $casos = [
            '/usuarios' => 'No cuenta con permisos para consultar usuarios.',
            '/usuarios/create' => 'No cuenta con permisos para registrar usuarios.',
            '/productos/create' => 'No cuenta con permisos para registrar productos.',
            '/categorias' => 'No cuenta con permisos para consultar categorías.',
            '/proveedores' => 'No cuenta con permisos para consultar proveedores.',
        ];

        foreach ($casos as $ruta => $mensaje) {
            $this->actingAs($empleado)
                ->get($ruta)
                ->assertForbidden()
                ->assertSee($mensaje);
        }
    }

    public function test_empleado_no_puede_ver_ni_editar_entregas_ajenas(): void
    {
        $empleado = $this->empleado();
        $otro = $this->empleado();

        $entrega = Entrega::create([
            'cliente' => 'Cliente',
            'destino' => 'Destino',
            'estado' => 'pendiente',
            'fecha_entrega' => now(),
            'usuario_id' => $otro->usuario_id,
        ]);

        $this->actingAs($empleado)
            ->get(route('entregas.show', $entrega))
            ->assertForbidden()
            ->assertSee('No cuenta con permisos para consultar esta entrega.');

        $this->actingAs($empleado)
            ->get(route('entregas.edit', $entrega))
            ->assertForbidden()
            ->assertSee('No cuenta con permisos para modificar esta entrega.');

        $this->actingAs($empleado)
            ->delete(route('entregas.destroy', $entrega))
            ->assertForbidden()
            ->assertSee('No cuenta con permisos para eliminar entregas.');
    }

    public function test_empleado_no_puede_modificar_el_catalogo(): void
    {
        $this->actingAs($this->empleado())
            ->put('/catalogo', ['visibles' => []])
            ->assertForbidden()
            ->assertSee('No cuenta con permisos para modificar el catálogo.');
    }

    public function test_la_vista_403_generica_usa_trato_de_usted(): void
    {
        $this->actingAs($this->empleado())
            ->get('/usuarios')
            ->assertForbidden()
            ->assertDontSee('No cuentas con permisos')
            ->assertSee('comuníquese con el administrador');
    }

    public function test_credenciales_incorrectas_muestran_mensaje_en_espanol(): void
    {
        $u = $this->empleado();

        $this->post('/login', ['email' => $u->email, 'password' => 'incorrecta'])
            ->assertSessionHasErrors(['email' => 'Correo o contraseña incorrectos.']);

        $this->post('/login', ['email' => 'noexiste@spacio.mx', 'password' => 'incorrecta'])
            ->assertSessionHasErrors(['email' => 'Correo o contraseña incorrectos.']);

        $this->assertGuest();
    }

    public function test_cuenta_deshabilitada_muestra_su_mensaje_solo_con_contrasena_correcta(): void
    {
        $archivado = $this->empleado(['activo' => false]);

        $this->post('/login', ['email' => $archivado->email, 'password' => 'password1237'])
            ->assertSessionHasErrors(['email' => 'Su cuenta se encuentra deshabilitada.']);

        // Con contraseña incorrecta no se revela que la cuenta existe ni que está archivada
        $this->post('/login', ['email' => $archivado->email, 'password' => 'incorrecta'])
            ->assertSessionHasErrors(['email' => 'Correo o contraseña incorrectos.']);

        $this->assertGuest();
    }
}
