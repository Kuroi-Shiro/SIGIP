<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProveedorEliminacionSeguraTest extends TestCase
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

    public function test_eliminar_proveedor_conserva_productos_y_otras_asociaciones(): void
    {
        $proveedor = Proveedor::factory()->create(['activo' => false]);
        $otro = Proveedor::factory()->create();
        $producto = Producto::factory()->create(['stock_actual' => 12]);
        $proveedor->productos()->attach($producto->id);
        $otro->productos()->attach($producto->id);
        $this->actingAs($this->usuario())->delete(route('proveedores.destroy', $proveedor))
            ->assertRedirect(route('proveedores.index'))->assertSessionHas('exito', 'Proveedor eliminado.');
        $this->assertDatabaseMissing('proveedores', ['id' => $proveedor->id]);
        $this->assertDatabaseMissing('proveedor_producto', ['proveedor_id' => $proveedor->id]);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'stock_actual' => 12]);
        $this->assertDatabaseHas('proveedor_producto', ['proveedor_id' => $otro->id, 'producto_id' => $producto->id]);
    }

    public function test_empleado_no_puede_eliminar_proveedor(): void
    {
        $proveedor = Proveedor::factory()->create();
        $this->actingAs($this->usuario('Empleado'))->delete(route('proveedores.destroy', $proveedor))->assertForbidden();
        $this->assertDatabaseHas('proveedores', ['id' => $proveedor->id]);
    }

    public function test_detalle_proveedor_advierte_que_no_se_eliminan_productos(): void
    {
        $this->withoutVite();
        $proveedor = Proveedor::factory()->create();
        $this->actingAs($this->usuario())->get(route('proveedores.show', $proveedor))
            ->assertOk()->assertSee('Eliminar</button>', false)
            ->assertSee('pero no los productos');
    }
}
