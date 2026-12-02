<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => 'Administrador', 'activo' => true]);
    }

    private function empleado(): Usuario
    {
        return Usuario::factory()->create(['rol' => 'Empleado', 'activo' => true]);
    }

    private function producto(array $extra = []): Producto
    {
        $categoria = Categoria::firstOrCreate(['nombre' => 'Salas']);

        return Producto::create(array_merge([
            'categoria_id' => $categoria->id,
            'codigo' => 'P-' . uniqid(),
            'nombre' => 'Producto ' . uniqid(),
            'precio' => 100,
            'stock_actual' => 5,
            'stock_minimo' => 1,
            'activo' => true,
        ], $extra));
    }

    public function test_admin_elige_productos_visibles(): void
    {
        $a = $this->producto();
        $b = $this->producto();
        $c = $this->producto();

        $this->actingAs($this->admin())
            ->put(route('catalogo.actualizar'), ['visibles' => [$a->id, $c->id]])
            ->assertRedirect(route('catalogo.index'))
            ->assertSessionHas('exito');

        $this->assertTrue($a->fresh()->visible_catalogo);
        $this->assertFalse($b->fresh()->visible_catalogo);
        $this->assertTrue($c->fresh()->visible_catalogo);
    }

    public function test_sin_seleccion_oculta_todos(): void
    {
        $a = $this->producto();

        $this->actingAs($this->admin())->put(route('catalogo.actualizar'), []);

        $this->assertFalse($a->fresh()->visible_catalogo);
    }

    public function test_empleado_no_puede_modificar_el_catalogo(): void
    {
        $a = $this->producto();

        $this->actingAs($this->empleado())
            ->put(route('catalogo.actualizar'), ['visibles' => [$a->id]])
            ->assertStatus(403)
            ->assertSee('modificar el catálogo');
    }

    public function test_no_acepta_productos_archivados_ni_inexistentes(): void
    {
        $archivado = $this->producto(['activo' => false]);

        $this->actingAs($this->admin())
            ->from(route('catalogo.index'))
            ->put(route('catalogo.actualizar'), ['visibles' => [$archivado->id, 999999]])
            ->assertSessionHasErrors('visibles.0');
    }

    public function test_empleado_solo_ve_los_productos_visibles(): void
    {
        $visible = $this->producto(['nombre' => 'Sofá Visible', 'visible_catalogo' => true]);
        $oculto = $this->producto(['nombre' => 'Mesa Oculta', 'visible_catalogo' => false]);

        $this->actingAs($this->empleado())
            ->get(route('catalogo.index'))
            ->assertOk()
            ->assertSee('Sofá Visible')
            ->assertDontSee('Mesa Oculta');
    }

    public function test_admin_ve_todos_los_productos_activos_para_elegir(): void
    {
        $this->producto(['nombre' => 'Sofá Visible', 'visible_catalogo' => true]);
        $this->producto(['nombre' => 'Mesa Oculta', 'visible_catalogo' => false]);
        $this->producto(['nombre' => 'Silla Archivada', 'activo' => false]);

        $this->actingAs($this->admin())
            ->get(route('catalogo.index'))
            ->assertOk()
            ->assertSee('Sofá Visible')
            ->assertSee('Mesa Oculta')
            ->assertDontSee('Silla Archivada');
    }

    public function test_descarga_pdf_del_catalogo(): void
    {
        $this->producto(['visible_catalogo' => true]);

        $respuesta = $this->actingAs($this->empleado())->get(route('catalogo.descargar'));

        $respuesta->assertOk();
        $respuesta->assertHeader('content-type', 'application/pdf');
    }

    public function test_descarga_sin_productos_visibles_avisa(): void
    {
        $this->producto(['visible_catalogo' => false]);

        $this->actingAs($this->admin())
            ->get(route('catalogo.descargar'))
            ->assertRedirect(route('catalogo.index'))
            ->assertSessionHas('error');
    }
}
