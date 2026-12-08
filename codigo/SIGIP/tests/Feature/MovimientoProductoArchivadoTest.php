<?php

namespace Tests\Feature;

use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MovimientoProductoArchivadoTest extends TestCase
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

    private function movimientoArchivado(
        Usuario $usuario,
        Producto $producto
    ): Movimiento {
        return Movimiento::factory()->create([
            'usuario_id' => $usuario->usuario_id,
            'producto_id' => $producto->id,
            'tipo' => 'entrada',
            'cantidad' => 5,
            'estado' => 'activo',
            'fecha_movimiento' => now(),
        ]);
    }

    public function test_factory_selecciona_solo_productos_activos(): void
    {
        $archivado = Producto::factory()->create(['activo' => false]);
        $activo = Producto::factory()->create(['activo' => true]);

        $movimiento = Movimiento::factory()->make();

        $this->assertSame($activo->id, $movimiento->producto_id);
        $this->assertNotSame($archivado->id, $movimiento->producto_id);
    }

    public function test_factory_crea_producto_activo_si_no_hay_ninguno(): void
    {
        Producto::factory()->create(['activo' => false]);
        $usuario = $this->administrador();

        $movimiento = Movimiento::factory()->create([
            'usuario_id' => $usuario->usuario_id,
        ]);

        $this->assertTrue($movimiento->producto->activo);
    }

    public function test_no_permite_registrar_movimiento_con_producto_archivado(): void
    {
        $admin = $this->administrador();

        $producto = Producto::factory()->create([
            'activo' => false,
            'stock_actual' => 10,
        ]);

        $this->actingAs($admin)
            ->from(route('movimientos.create'))
            ->post(route('movimientos.store'), [
                'producto_id' => $producto->id,
                'usuario_id' => $admin->usuario_id,
                'tipo' => 'entrada',
                'cantidad' => 2,
                'fecha_movimiento' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('movimientos.create'))
            ->assertSessionHasErrors('producto_id');

        $this->assertDatabaseCount('movimientos', 0);
    }

    public function test_edicion_muestra_producto_archivado_original(): void
    {
        $admin = $this->administrador();
        $archivado = Producto::factory()->create(['activo' => false]);

        $movimiento = $this->movimientoArchivado($admin, $archivado);

        $this->actingAs($admin)
            ->get(route('movimientos.edit', $movimiento))
            ->assertOk()
            ->assertSee($archivado->codigo)
            ->assertSee('ARCHIVADO')
            ->assertSee('producto archivado');
    }

    public function test_editar_observaciones_no_modifica_stock_archivado(): void
    {
        $admin = $this->administrador();

        $archivado = Producto::factory()->create([
            'activo' => false,
            'stock_actual' => 0,
        ]);

        $movimiento = $this->movimientoArchivado($admin, $archivado);

        $this->actingAs($admin)
            ->put(route('movimientos.update', $movimiento), [
                'producto_id' => $archivado->id,
                'tipo' => 'entrada',
                'cantidad' => 5,
                'observaciones' => 'Corrección de información histórica',
                'fecha_movimiento' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('movimientos.index'));

        $this->assertSame(0, $archivado->fresh()->stock_actual);
        $this->assertSame($archivado->id, $movimiento->fresh()->producto_id);
        $this->assertSame(
            'Corrección de información histórica',
            $movimiento->fresh()->observaciones
        );
    }

    public function test_no_permite_cambiar_cantidad_de_producto_archivado(): void
    {
        $admin = $this->administrador();

        $archivado = Producto::factory()->create([
            'activo' => false,
            'stock_actual' => 20,
        ]);

        $movimiento = $this->movimientoArchivado($admin, $archivado);

        $this->actingAs($admin)
            ->from(route('movimientos.edit', $movimiento))
            ->put(route('movimientos.update', $movimiento), [
                'producto_id' => $archivado->id,
                'tipo' => 'entrada',
                'cantidad' => 7,
                'fecha_movimiento' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('movimientos.edit', $movimiento))
            ->assertSessionHasErrors('producto_id');

        $this->assertSame(5, $movimiento->fresh()->cantidad);
        $this->assertSame(20, $archivado->fresh()->stock_actual);
    }

    public function test_cambiar_a_producto_activo_recalcula_existencias(): void
    {
        Queue::fake();

        $admin = $this->administrador();

        $archivado = Producto::factory()->create([
            'activo' => false,
            'stock_actual' => 10,
        ]);

        $activo = Producto::factory()->create([
            'activo' => true,
            'stock_actual' => 12,
        ]);

        $movimiento = $this->movimientoArchivado($admin, $archivado);

        $this->actingAs($admin)
            ->put(route('movimientos.update', $movimiento), [
                'producto_id' => $activo->id,
                'tipo' => 'entrada',
                'cantidad' => 3,
                'fecha_movimiento' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('movimientos.index'));

        $this->assertSame($activo->id, $movimiento->fresh()->producto_id);
        $this->assertSame(5, $archivado->fresh()->stock_actual);
        $this->assertSame(15, $activo->fresh()->stock_actual);
    }
}
