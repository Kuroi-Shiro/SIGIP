<?php

namespace Tests\Feature;

use App\Models\Entrega;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AutorizacionPropiedadTest extends TestCase
{
    use RefreshDatabase;

    public function test_empleado_puede_ver_su_propio_movimiento(): void
    {
        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $producto = Producto::factory()->create();

        $movimiento = Movimiento::factory()->create([
            'usuario_id' => $empleado->usuario_id,
            'producto_id' => $producto->id,
        ]);

        $this->actingAs($empleado)
            ->get(route('movimientos.show', $movimiento))
            ->assertOk();
    }

    public function test_empleado_no_puede_ver_movimiento_de_otro_usuario(): void
    {
        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $otroEmpleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $producto = Producto::factory()->create();

        $movimiento = Movimiento::factory()->create([
            'usuario_id' => $otroEmpleado->usuario_id,
            'producto_id' => $producto->id,
        ]);

        $this->actingAs($empleado)
            ->get(route('movimientos.show', $movimiento))
            ->assertForbidden();
    }

    public function test_empleado_no_puede_editar_movimiento_de_otro_usuario(): void
    {
        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $otroEmpleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $producto = Producto::factory()->create();

        $movimiento = Movimiento::factory()->create([
            'usuario_id' => $otroEmpleado->usuario_id,
            'producto_id' => $producto->id,
        ]);

        $this->actingAs($empleado)
            ->get(route('movimientos.edit', $movimiento))
            ->assertForbidden();
    }

    public function test_empleado_no_puede_cancelar_movimiento_de_otro_usuario(): void
    {
        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $otroEmpleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $producto = Producto::factory()->create();

        $movimiento = Movimiento::factory()->create([
            'usuario_id' => $otroEmpleado->usuario_id,
            'producto_id' => $producto->id,
            'estado' => 'activo',
        ]);

        $this->actingAs($empleado)
            ->patch(route('movimientos.cancelar', $movimiento))
            ->assertForbidden();

        $this->assertDatabaseHas('movimientos', [
            'id' => $movimiento->id,
            'estado' => 'activo',
        ]);
    }

    public function test_empleado_puede_ver_su_propia_entrega(): void
    {
        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $entrega = Entrega::factory()->create([
            'usuario_id' => $empleado->usuario_id,
        ]);

        $this->actingAs($empleado)
            ->get(route('entregas.show', $entrega))
            ->assertOk();
    }

    public function test_empleado_no_puede_ver_entrega_de_otro_usuario(): void
    {
        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $otroEmpleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $entrega = Entrega::factory()->create([
            'usuario_id' => $otroEmpleado->usuario_id,
        ]);

        $this->actingAs($empleado)
            ->get(route('entregas.show', $entrega))
            ->assertForbidden();
    }

    public function test_empleado_no_puede_editar_entrega_de_otro_usuario(): void
    {
        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $otroEmpleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $entrega = Entrega::factory()->create([
            'usuario_id' => $otroEmpleado->usuario_id,
        ]);

        $this->actingAs($empleado)
            ->get(route('entregas.edit', $entrega))
            ->assertForbidden();
    }

    public function test_empleado_no_puede_eliminar_entrega(): void
    {
        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $entrega = Entrega::factory()->create([
            'usuario_id' => $empleado->usuario_id,
        ]);

        $this->actingAs($empleado)
            ->delete(route('entregas.destroy', $entrega))
            ->assertForbidden();

        $this->assertDatabaseHas('entregas', [
            'id' => $entrega->id,
        ]);
    }

    public function test_api_empleado_no_puede_consultar_entrega_de_otro_usuario(): void
    {
        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $otroEmpleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $entrega = Entrega::factory()->create([
            'usuario_id' => $otroEmpleado->usuario_id,
        ]);

        Sanctum::actingAs($empleado);

        $this->getJson(route('api.entregas.show', $entrega))
            ->assertForbidden()
            ->assertJson([
                'message' => 'No tiene permiso para realizar esta acción.',
            ]);
    }

    public function test_api_empleado_puede_consultar_su_propia_entrega(): void
    {
        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $entrega = Entrega::factory()->create([
            'usuario_id' => $empleado->usuario_id,
        ]);

        Sanctum::actingAs($empleado);

        $this->getJson(route('api.entregas.show', $entrega))
            ->assertOk()
            ->assertJsonPath('data.id', $entrega->id);
    }

    public function test_administrador_puede_consultar_entrega_de_cualquier_usuario(): void
    {
        $administrador = Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $entrega = Entrega::factory()->create([
            'usuario_id' => $empleado->usuario_id,
        ]);

        Sanctum::actingAs($administrador);

        $this->getJson(route('api.entregas.show', $entrega))
            ->assertOk()
            ->assertJsonPath('data.id', $entrega->id);
    }
}