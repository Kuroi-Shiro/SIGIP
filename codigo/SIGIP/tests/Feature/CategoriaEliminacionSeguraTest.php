<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoriaEliminacionSeguraTest extends TestCase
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

    private function producto(Categoria $categoria, string $nombre, bool $activo = true): Producto
    {
        return Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'nombre' => $nombre,
            'descripcion' => 'Producto de prueba',
            'stock_actual' => 12,
            'stock_minimo' => 2,
            'activo' => $activo,
        ]);
    }

    public function test_eliminar_categoria_conserva_productos_activos_y_archivados(): void
    {
        $categoria = Categoria::factory()->create(['nombre' => 'Salas', 'activo' => true]);
        $activo = $this->producto($categoria, 'Sofá de prueba');
        $archivado = $this->producto($categoria, 'Mesa archivada', false);

        $this->actingAs($this->administrador())
            ->delete(route('categorias.destroy', $categoria))
            ->assertRedirect(route('categorias.index'))
            ->assertSessionHas('productos_sin_categoria_despues_eliminar', 2)
            ->assertSessionHas('exito', 'Categoría eliminada. 2 productos se conservaron y quedaron sin categoría.');

        $this->assertDatabaseMissing('categorias', ['id' => $categoria->id]);
        $this->assertDatabaseHas('productos', [
            'id' => $activo->id, 'categoria_id' => null,
            'stock_actual' => 12, 'activo' => true,
        ]);
        $this->assertDatabaseHas('productos', [
            'id' => $archivado->id, 'categoria_id' => null,
            'stock_actual' => 12, 'activo' => false,
        ]);
    }

    public function test_eliminar_categoria_vacia_muestra_mensaje_sin_productos_afectados(): void
    {
        $categoria = Categoria::factory()->create(['activo' => true]);

        $this->actingAs($this->administrador())
            ->delete(route('categorias.destroy', $categoria))
            ->assertRedirect(route('categorias.index'))
            ->assertSessionHas('exito', 'Categoría eliminada correctamente. No tenía productos asociados.')
            ->assertSessionMissing('productos_sin_categoria_despues_eliminar');
    }

    public function test_listado_y_detalle_advierten_cuantos_productos_se_afectarian(): void
    {
        $categoria = Categoria::factory()->create(['activo' => true]);
        $this->producto($categoria, 'Sofá uno');
        $this->producto($categoria, 'Sofá dos', false);
        $admin = $this->administrador();

        $this->actingAs($admin)->get(route('categorias.index'))
            ->assertOk()
            ->assertSee('Esta categoría tiene 2 productos asociados.')
            ->assertSee('se conservarán');

        $this->actingAs($admin)->get(route('categorias.show', $categoria))
            ->assertOk()
            ->assertSee('Esta categoría tiene 2 productos asociados.')
            ->assertSee('se conservarán');
    }

    public function test_filtro_sin_categoria_encuentra_productos_sin_mostrar_otros(): void
    {
        $categoria = Categoria::factory()->create(['activo' => true]);
        $asignado = $this->producto($categoria, 'Mesa con categoría');
        $sinCategoria = $this->producto($categoria, 'Lámpara sin categoría');
        $sinCategoria->update(['categoria_id' => null]);
        $admin = $this->administrador();

        $this->actingAs($admin)
            ->get(route('productos.index', ['categoria_id' => 'sin_categoria']))
            ->assertOk()
            ->assertSee('Lámpara sin categoría')
            ->assertDontSee('Mesa con categoría')
            ->assertSee('Asignar categoría');

        $this->actingAs($admin)
            ->get(route('productos.index', ['categoria_id' => (string) $categoria->id]))
            ->assertOk()
            ->assertSee('Mesa con categoría')
            ->assertDontSee('Lámpara sin categoría');
    }

    public function test_el_filtro_incluye_archivados_para_el_administrador(): void
    {
        $categoria = Categoria::factory()->create(['activo' => true]);
        $archivado = $this->producto($categoria, 'Escritorio archivado', false);
        $archivado->update(['categoria_id' => null]);

        $this->actingAs($this->administrador())
            ->get(route('productos.index', ['categoria_id' => 'sin_categoria']))
            ->assertOk()
            ->assertSee('Escritorio archivado')
            ->assertSee('Asignar categoría');
    }

    public function test_aviso_despues_de_eliminar_incluye_acceso_a_productos_sin_categoria(): void
    {
        $categoria = Categoria::factory()->create(['activo' => true]);
        $this->producto($categoria, 'Sofá anterior');
        $admin = $this->administrador();

        $this->actingAs($admin)->delete(route('categorias.destroy', $categoria));

        $this->actingAs($admin)
            ->get(route('categorias.index'))
            ->assertOk()
            ->assertSee('Ver productos sin categoría')
            ->assertSee('categoria_id=sin_categoria', false);
    }

    public function test_empleado_filtra_productos_sin_categoria_sin_ver_archivados(): void
    {
        $categoria = Categoria::factory()->create(['activo' => true]);
        $visible = $this->producto($categoria, 'Producto activo suelto');
        $archivado = $this->producto($categoria, 'Producto archivado suelto', false);
        $visible->update(['categoria_id' => null]);
        $archivado->update(['categoria_id' => null]);

        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado', 'activo' => true, 'email_verified_at' => now(),
        ]);

        $this->actingAs($empleado)
            ->get(route('productos.index', ['categoria_id' => 'sin_categoria']))
            ->assertOk()
            ->assertSee('Producto activo suelto')
            ->assertDontSee('Producto archivado suelto')
            ->assertDontSee('Asignar categoría');
    }

    public function test_administrador_puede_reasignar_producto_a_otra_categoria(): void
    {
        $anterior = Categoria::factory()->create(['activo' => true]);
        $nueva = Categoria::factory()->create(['activo' => true]);
        $producto = $this->producto($anterior, 'Sofá a reclasificar');
        $producto->update(['categoria_id' => null]);

        $this->actingAs($this->administrador())
            ->put(route('productos.update', $producto), [
                'categoria_id' => $nueva->id,
                'codigo' => $producto->codigo,
                'nombre' => $producto->nombre,
                'descripcion' => $producto->descripcion,
                'precio' => $producto->precio,
                'stock_actual' => $producto->stock_actual,
                'stock_minimo' => $producto->stock_minimo,
            ])
            ->assertRedirect(route('productos.index'));

        $this->assertSame($nueva->id, $producto->fresh()->categoria_id);
        $this->assertSame(12, $producto->fresh()->stock_actual);
    }

    public function test_empleado_no_puede_eliminar_categoria(): void
    {
        $categoria = Categoria::factory()->create(['activo' => true]);
        $producto = $this->producto($categoria, 'Sofá protegido');
        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado', 'activo' => true, 'email_verified_at' => now(),
        ]);

        $this->actingAs($empleado)
            ->delete(route('categorias.destroy', $categoria))
            ->assertForbidden();

        $this->assertDatabaseHas('categorias', ['id' => $categoria->id]);
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'categoria_id' => $categoria->id]);
    }
}
