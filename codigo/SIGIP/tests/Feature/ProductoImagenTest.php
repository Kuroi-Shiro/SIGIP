<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductoImagenTest extends TestCase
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

    private function datos(array $extra = []): array
    {
        return array_merge([
            'categoria_id' => Categoria::factory()->create(['activo' => true])->id,
            'codigo' => 'IMG-001',
            'nombre' => 'Sofá de prueba',
            'descripcion' => 'Producto de prueba',
            'precio' => 1500,
            'stock_actual' => 3,
            'stock_minimo' => 1,
        ], $extra);
    }

    public function test_login_no_muestra_botones_de_acceso_rapido(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Admin demo')
            ->assertDontSee('Empleado demo')
            ->assertDontSee('Acceso rápido');
    }

    public function test_puede_crear_producto_subiendo_archivo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->administrador())
            ->post(route('productos.store'), $this->datos([
                'imagen' => UploadedFile::fake()->image('sofa.jpg'),
            ]))
            ->assertRedirect(route('productos.index'));

        $producto = Producto::where('codigo', 'IMG-001')->firstOrFail();
        Storage::disk('public')->assertExists($producto->imagen);
    }

    public function test_requiere_imagen(): void
    {
        $this->actingAs($this->administrador())
            ->post(route('productos.store'), $this->datos())
            ->assertSessionHasErrors('imagen');
    }

    public function test_al_editar_con_archivo_se_elimina_el_archivo_anterior(): void
    {
        Storage::fake('public');
        $admin = $this->administrador();

        $this->actingAs($admin)->post(route('productos.store'), $this->datos([
            'imagen' => UploadedFile::fake()->image('sofa.jpg'),
        ]));

        $producto = Producto::where('codigo', 'IMG-001')->firstOrFail();
        $rutaAnterior = $producto->imagen;

        $this->actingAs($admin)->put(route('productos.update', $producto), [
            'categoria_id' => $producto->categoria_id,
            'codigo' => $producto->codigo,
            'nombre' => $producto->nombre,
            'descripcion' => $producto->descripcion,
            'precio' => $producto->precio,
            'stock_actual' => $producto->stock_actual,
            'stock_minimo' => $producto->stock_minimo,
            'imagen' => UploadedFile::fake()->image('nueva.png'),
        ])->assertRedirect(route('productos.index'));

        Storage::disk('public')->assertMissing($rutaAnterior);
        Storage::disk('public')->assertExists($producto->fresh()->imagen);
    }

    public function test_al_eliminar_producto_se_elimina_el_archivo(): void
    {
        Storage::fake('public');
        $admin = $this->administrador();

        $this->actingAs($admin)->post(route('productos.store'), $this->datos([
            'imagen' => UploadedFile::fake()->image('sofa.jpg'),
        ]));

        $producto = Producto::where('codigo', 'IMG-001')->firstOrFail();
        $ruta = $producto->imagen;

        $this->actingAs($admin)
            ->delete(route('productos.destroy', $producto))
            ->assertRedirect(route('productos.index'));

        $this->assertDatabaseMissing('productos', ['id' => $producto->id]);
        Storage::disk('public')->assertMissing($ruta);
    }
}
