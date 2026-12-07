<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_raiz_redirige_a_login_si_no_hay_sesion(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_raiz_redirige_a_dashboard_si_hay_sesion(): void
    {
        $usuario = Usuario::factory()->create(['rol' => 'Administrador', 'activo' => true]);

        $this->actingAs($usuario)->get('/')->assertRedirect(route('dashboard'));
    }
}
