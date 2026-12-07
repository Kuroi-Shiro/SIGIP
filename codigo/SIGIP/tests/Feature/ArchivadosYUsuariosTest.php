<?php

namespace Tests\Feature;

use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchivadosYUsuariosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => 'Administrador', 'activo' => true]);
    }

    public function test_proveedores_archivados_aparecen_abajo_y_con_busqueda(): void
    {
        Proveedor::create(['nombre' => 'Activo SA', 'activo' => true]);
        Proveedor::create(['nombre' => 'Archivado SA', 'activo' => false]);

        $admin = $this->admin();

        $this->actingAs($admin)->get('/proveedores')
            ->assertOk()->assertSee('Archivados (1)')->assertSee('Archivado SA');

        $this->actingAs($admin)->get('/proveedores?buscar=Archivado')
            ->assertOk()->assertSee('Archivado SA')->assertDontSee('Activo SA');
    }

    public function test_restaurar_proveedor(): void
    {
        $proveedor = Proveedor::create(['nombre' => 'Viejo SA', 'activo' => false]);

        $this->actingAs($this->admin())
            ->patch(route('proveedores.restaurar', $proveedor))
            ->assertRedirect(route('proveedores.index'));

        $this->assertTrue($proveedor->fresh()->activo);
    }

    public function test_ver_usuario_funciona(): void
    {
        $admin = $this->admin();
        $otro = Usuario::factory()->create(['rol' => 'Empleado', 'activo' => true]);

        $this->actingAs($admin)->get(route('usuarios.show', $otro))
            ->assertOk()->assertSee($otro->nombre);
    }

    public function test_restaurar_usuario(): void
    {
        $archivado = Usuario::factory()->create(['rol' => 'Empleado', 'activo' => false]);

        $this->actingAs($this->admin())
            ->patch(route('usuarios.restaurar', $archivado))
            ->assertRedirect(route('usuarios.index'));

        $this->assertTrue($archivado->fresh()->activo);
    }
}
