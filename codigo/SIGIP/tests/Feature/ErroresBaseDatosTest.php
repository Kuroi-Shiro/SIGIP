<?php

namespace Tests\Feature;

use App\Models\Entrega;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErroresBaseDatosTest extends TestCase
{
    use RefreshDatabase;

    private function administrador(): Usuario
    {
        return Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function errorSimulado(): QueryException
    {
        return new QueryException(
            'testing',
            'DELETE simulado',
            [],
            new \PDOException('Error de base de datos simulado')
        );
    }

    public function test_error_al_eliminar_proveedor_conserva_sus_datos_y_relaciones(): void
    {
        $administrador = $this->administrador();

        $proveedor = Proveedor::factory()->create();
        $producto = Producto::factory()->create();

        $proveedor->productos()->attach($producto->id);

        Proveedor::deleting(function () {
            throw $this->errorSimulado();
        });

        $this->actingAs($administrador)
            ->from(route('proveedores.index'))
            ->delete(route('proveedores.destroy', $proveedor))
            ->assertRedirect(route('proveedores.index'))
            ->assertSessionHas(
                'error',
                'No fue posible eliminar el proveedor. Comprueba que no existan restricciones que impidan eliminarlo.'
            );

        $this->assertDatabaseHas('proveedores', [
            'id' => $proveedor->id,
        ]);

        $this->assertTrue(
            $proveedor->fresh()
                ->productos()
                ->whereKey($producto->id)
                ->exists()
        );
    }

    public function test_proveedor_se_elimina_correctamente_si_no_hay_errores(): void
    {
        $administrador = $this->administrador();

        $proveedor = Proveedor::factory()->create();
        $producto = Producto::factory()->create();

        $proveedor->productos()->attach($producto->id);

        $this->actingAs($administrador)
            ->delete(route('proveedores.destroy', $proveedor))
            ->assertRedirect(route('proveedores.index'))
            ->assertSessionHas(
                'exito',
                'Proveedor eliminado.'
            );

        $this->assertDatabaseMissing('proveedores', [
            'id' => $proveedor->id,
        ]);
    }

    public function test_error_al_eliminar_entrega_conserva_sus_datos_y_productos(): void
    {
        $administrador = $this->administrador();

        $entrega = Entrega::factory()->create([
            'usuario_id' => $administrador->usuario_id,
        ]);

        $producto = Producto::factory()->create();

        $entrega->productos()->attach($producto->id, [
            'cantidad' => 2,
        ]);

        Entrega::deleting(function () {
            throw $this->errorSimulado();
        });

        $this->actingAs($administrador)
            ->from(route('entregas.index'))
            ->delete(route('entregas.destroy', $entrega))
            ->assertRedirect(route('entregas.index'))
            ->assertSessionHas(
                'error',
                'No fue posible eliminar la entrega. Comprueba que no existan restricciones que impidan eliminarla.'
            );

        $this->assertDatabaseHas('entregas', [
            'id' => $entrega->id,
        ]);

        $this->assertTrue(
            $entrega->fresh()
                ->productos()
                ->whereKey($producto->id)
                ->exists()
        );
    }

    public function test_entrega_se_elimina_correctamente_si_no_hay_errores(): void
    {
        $administrador = $this->administrador();

        $entrega = Entrega::factory()->create([
            'usuario_id' => $administrador->usuario_id,
        ]);

        $producto = Producto::factory()->create();

        $entrega->productos()->attach($producto->id, [
            'cantidad' => 2,
        ]);

        $this->actingAs($administrador)
            ->delete(route('entregas.destroy', $entrega))
            ->assertRedirect(route('entregas.index'))
            ->assertSessionHas(
                'exito',
                'Entrega eliminada.'
            );

        $this->assertDatabaseMissing('entregas', [
            'id' => $entrega->id,
        ]);
    }
}
