<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoproteccionRolTest extends TestCase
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

    public function test_administrador_no_puede_cambiar_su_propio_rol_a_empleado(): void
    {
        $administrador = $this->administrador();
        $nombreAnterior = $administrador->nombre;

        $this->actingAs($administrador)
            ->from(route('usuarios.edit', $administrador))
            ->put(route('usuarios.update', $administrador), [
                'nombre' => 'Nombre que no debe guardarse',
                'email' => $administrador->email,
                'rol' => 'Empleado',
            ])
            ->assertRedirect(route('usuarios.edit', $administrador))
            ->assertSessionHasErrors([
                'rol' => 'No puede cambiar el rol de su propia cuenta a Empleado.',
            ]);

        $administrador->refresh();

        $this->assertSame('Administrador', $administrador->rol);
        $this->assertSame($nombreAnterior, $administrador->nombre);
    }

    public function test_administrador_puede_actualizar_sus_datos_sin_cambiar_su_rol(): void
    {
        $administrador = $this->administrador();

        $this->actingAs($administrador)
            ->put(route('usuarios.update', $administrador), [
                'nombre' => 'Administrador actualizado',
                'email' => $administrador->email,
                'rol' => 'Administrador',
            ])
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('exito');

        $administrador->refresh();

        $this->assertSame('Administrador', $administrador->rol);
        $this->assertSame(
            'Administrador actualizado',
            $administrador->nombre
        );
    }

    public function test_administrador_puede_cambiar_el_rol_de_otra_cuenta(): void
    {
        $administrador = $this->administrador();

        $otroUsuario = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($administrador)
            ->put(route('usuarios.update', $otroUsuario), [
                'nombre' => $otroUsuario->nombre,
                'email' => $otroUsuario->email,
                'rol' => 'Administrador',
            ])
            ->assertRedirect(route('usuarios.index'));

        $this->assertSame(
            'Administrador',
            $otroUsuario->fresh()->rol
        );
    }

    public function test_administrador_ve_bloqueado_el_selector_de_su_propio_rol(): void
    {
        $administrador = $this->administrador();

        $this->actingAs($administrador)
            ->get(route('usuarios.edit', $administrador))
            ->assertOk()
            ->assertSee(
                'No puede modificar el rol de su propia cuenta.'
            );
    }
}
