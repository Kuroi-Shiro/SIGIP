<?php

namespace Tests\Feature;

use App\Models\Entrega;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductoEliminacionSeguraTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol = 'Administrador'): Usuario
    {
        return Usuario::factory()->create([
            'rol' => $rol,
            'activo' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_no_elimina_producto_con_movimiento_cancelado_ni_su_imagen(): void
    {
        Storage::fake('public');
        $ruta = 'productos/prueba.jpg';
        Storage::disk('public')->put($ruta, 'imagen');
        $producto = Producto::factory()->create(['imagen' => $ruta]);
        $movimiento = Movimiento::factory()->create(['producto_id' => $producto->id, 'estado' => 'cancelado']);
        $this->actingAs($this->usuario())->delete(route('productos.destroy', $producto))
            ->assertRedirect(route('productos.index'))->assertSessionHas('error');
        $this->assertDatabaseHas('productos', ['id' => $producto->id]);
        $this->assertDatabaseHas('movimientos', ['id' => $movimiento->id, 'producto_id' => $producto->id]);
        Storage::disk('public')->assertExists($ruta);
    }

    public function test_no_elimina_producto_con_entrega_completada(): void
    {
        $producto = Producto::factory()->create();
        $entrega = Entrega::factory()->create(['estado' => 'completado']);
        $entrega->productos()->attach($producto->id, ['cantidad' => 2]);
        $this->actingAs($this->usuario())->delete(route('productos.destroy', $producto))
            ->assertRedirect(route('productos.index'))->assertSessionHas('error');
        $this->assertDatabaseHas('productos', ['id' => $producto->id]);
        $this->assertDatabaseHas('entrega_producto', ['entrega_id' => $entrega->id, 'producto_id' => $producto->id, 'cantidad' => 2]);
    }

    public function test_elimina_producto_sin_historial_pero_conserva_proveedor(): void
    {
        $producto = Producto::factory()->create(['activo' => false]);
        $proveedor = Proveedor::factory()->create();
        $proveedor->productos()->attach($producto->id);
        $this->actingAs($this->usuario())->delete(route('productos.destroy', $producto))
            ->assertRedirect(route('productos.index'))->assertSessionHas('exito', 'Producto eliminado.');
        $this->assertDatabaseMissing('productos', ['id' => $producto->id]);
        $this->assertDatabaseMissing('proveedor_producto', ['producto_id' => $producto->id]);
        $this->assertDatabaseHas('proveedores', ['id' => $proveedor->id]);
    }

    public function test_elimina_producto_con_imagen_externa_sin_acceder_al_disco(): void
    {
        $producto = Producto::factory()->create(['imagen' => 'https://example.com/producto.jpg']);
        Storage::shouldReceive('disk')->never();
        $this->actingAs($this->usuario())->delete(route('productos.destroy', $producto))
            ->assertRedirect(route('productos.index'))->assertSessionHas('exito', 'Producto eliminado.');
        $this->assertDatabaseMissing('productos', ['id' => $producto->id]);
    }

    public function test_empleado_no_puede_eliminar_producto(): void
    {
        $producto = Producto::factory()->create();
        $this->actingAs($this->usuario('Empleado'))->delete(route('productos.destroy', $producto))->assertForbidden();
        $this->assertDatabaseHas('productos', ['id' => $producto->id]);
    }

    public function test_boton_eliminar_producto_respeta_historial_y_rol(): void
    {
        $this->withoutVite();
        $producto = Producto::factory()->create(['activo' => true]);
        $admin = $this->usuario();
        $this->actingAs($admin)->get(route('productos.show', $producto))->assertOk()->assertSee('Eliminar</button>', false);
        $this->actingAs($this->usuario('Empleado'))->get(route('productos.show', $producto))->assertOk()->assertDontSee('Eliminar</button>', false);
        Movimiento::factory()->create(['producto_id' => $producto->id]);
        $this->actingAs($admin)->get(route('productos.show', $producto))->assertOk()->assertDontSee('Eliminar</button>', false);
    }
}
