<?php

namespace Tests\Feature;

use App\Models\Entrega;
use App\Models\Movimiento;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuarioEliminacionSeguraTest extends TestCase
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

    private function credenciales(Usuario $usuario): array
    {
        $token = $usuario->createToken('prueba')->accessToken;
        DB::table('sessions')->insert([
            'id' => 'sesion-prueba-' . $usuario->getKey(),
            'user_id' => $usuario->getKey(),
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        DB::table('password_reset_tokens')->insert([
            'email' => $usuario->email,
            'token' => 'token-de-prueba',
            'created_at' => now(),
        ]);

        return [
            ['personal_access_tokens', ['id' => $token->getKey()]],
            ['sessions', ['user_id' => $usuario->getKey()]],
            ['password_reset_tokens', ['email' => $usuario->email]],
        ];
    }

    public function test_administrador_elimina_otro_usuario_y_revoca_sus_credenciales(): void
    {
        $admin = $this->usuario();
        $otro = $this->usuario('Empleado');
        $credenciales = $this->credenciales($otro);
        $credencialesAdmin = $this->credenciales($admin);

        $this->actingAs($admin)->delete(route('usuarios.destroy', $otro))
            ->assertRedirect(route('usuarios.index'))->assertSessionHas('exito', 'Usuario eliminado.');

        $this->assertDatabaseMissing('usuarios', ['usuario_id' => $otro->getKey()]);
        foreach ($credenciales as [$tabla, $datos]) {
            $this->assertDatabaseMissing($tabla, $datos);
        }
        foreach ($credencialesAdmin as [$tabla, $datos]) {
            $this->assertDatabaseHas($tabla, $datos);
        }
        $this->assertDatabaseHas('usuarios', ['usuario_id' => $admin->getKey()]);
        $this->post('/logout');
        $this->post('/login', ['email' => $otro->email, 'password' => 'password1237'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_no_puede_eliminar_ni_archivar_su_propia_cuenta(): void
    {
        $admin = $this->usuario();
        $this->actingAs($admin)->delete(route('usuarios.destroy', $admin))
            ->assertRedirect(route('usuarios.index'))->assertSessionHas('error');
        $this->patch(route('usuarios.archivar', $admin))
            ->assertRedirect(route('usuarios.index'))->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->activo);
    }

    public function test_no_elimina_usuario_con_movimientos(): void
    {
        $otro = $this->usuario('Empleado');
        $movimiento = Movimiento::factory()->create(['usuario_id' => $otro->getKey(), 'estado' => 'cancelado']);
        $this->actingAs($this->usuario())->delete(route('usuarios.destroy', $otro))
            ->assertRedirect(route('usuarios.index'))->assertSessionHas('error');
        $this->assertDatabaseHas('usuarios', ['usuario_id' => $otro->getKey()]);
        $this->assertDatabaseHas('movimientos', ['id' => $movimiento->id, 'usuario_id' => $otro->getKey()]);
    }

    public function test_no_elimina_usuario_con_entregas(): void
    {
        $otro = $this->usuario('Empleado');
        $entrega = Entrega::factory()->create(['usuario_id' => $otro->getKey(), 'estado' => 'completado']);
        $this->actingAs($this->usuario())->delete(route('usuarios.destroy', $otro))
            ->assertRedirect(route('usuarios.index'))->assertSessionHas('error');
        $this->assertDatabaseHas('usuarios', ['usuario_id' => $otro->getKey()]);
        $this->assertDatabaseHas('entregas', ['id' => $entrega->id, 'usuario_id' => $otro->getKey()]);
    }

    public function test_empleado_no_puede_eliminar_ni_archivar_usuarios(): void
    {
        $otro = $this->usuario();
        $this->actingAs($this->usuario('Empleado'))->delete(route('usuarios.destroy', $otro))->assertForbidden();
        $this->patch(route('usuarios.archivar', $otro))->assertForbidden();
        $this->assertTrue($otro->fresh()->activo);
    }

    public function test_error_de_base_de_datos_conserva_usuario_y_credenciales(): void
    {
        $otro = $this->usuario('Empleado');
        $credenciales = $this->credenciales($otro);
        Usuario::deleting(function () {
            throw new QueryException('testing', 'DELETE simulado', [], new \PDOException('Error simulado'));
        });
        $this->actingAs($this->usuario())->delete(route('usuarios.destroy', $otro))
            ->assertRedirect(route('usuarios.index'))->assertSessionHas('error');
        $this->assertDatabaseHas('usuarios', ['usuario_id' => $otro->getKey()]);
        foreach ($credenciales as [$tabla, $datos]) {
            $this->assertDatabaseHas($tabla, $datos);
        }
    }

    public function test_boton_eliminar_solo_aparece_para_usuario_elegible(): void
    {
        $this->withoutVite();
        $admin = $this->usuario();
        $otro = $this->usuario('Empleado');
        $this->actingAs($admin)->get(route('usuarios.show', $otro))
            ->assertOk()->assertSee('Eliminar</button>', false);
        $this->get(route('usuarios.show', $admin))->assertOk()->assertDontSee('Eliminar</button>', false);
        Movimiento::factory()->create(['usuario_id' => $otro->getKey()]);
        $this->get(route('usuarios.show', $otro))->assertOk()->assertDontSee('Eliminar</button>', false);
    }
}
