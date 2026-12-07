<?php

namespace Tests\Feature\Api;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TokenApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_credenciales_validas_generan_token(): void
    {
        $usuario = Usuario::factory()->create([
            'email' => 'prueba@sigip.com',
            'password' => Hash::make('ClaveSegura123'),
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $respuesta = $this->postJson(route('api.tokens.store'), [
            'email' => $usuario->email,
            'password' => 'ClaveSegura123',
        ]);

        $respuesta
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure([
                'message',
                'token',
                'token_type',
            ])
            ->assertJsonMissingPath('password');

        $this->assertNotEmpty($respuesta->json('token'));

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $usuario->usuario_id,
            'name' => 'api',
        ]);
    }

    public function test_credenciales_incorrectas_devuelven_401(): void
    {
        $respuesta = $this->postJson(route('api.tokens.store'), [
            'email' => 'inexistente@sigip.com',
            'password' => 'Incorrecta123',
        ]);

        $respuesta
            ->assertUnauthorized()
            ->assertJsonPath(
                'message',
                'Correo o contraseña incorrectos.'
            );

        $this->assertInstanceOf(
            \stdClass::class,
            json_decode($respuesta->getContent())->errors
        );
    }

    public function test_cuenta_inactiva_devuelve_403(): void
    {
        $usuario = Usuario::factory()->create([
            'password' => Hash::make('ClaveSegura123'),
            'activo' => false,
            'email_verified_at' => now(),
        ]);

        $this->postJson(route('api.tokens.store'), [
            'email' => $usuario->email,
            'password' => 'ClaveSegura123',
        ])
            ->assertForbidden()
            ->assertJsonPath(
                'message',
                'Su cuenta se encuentra deshabilitada.'
            );
    }

    public function test_correo_sin_verificar_devuelve_403(): void
    {
        $usuario = Usuario::factory()->create([
            'password' => Hash::make('ClaveSegura123'),
            'activo' => true,
            'email_verified_at' => null,
        ]);

        $this->postJson(route('api.tokens.store'), [
            'email' => $usuario->email,
            'password' => 'ClaveSegura123',
        ])
            ->assertForbidden()
            ->assertJsonPath(
                'message',
                'Debe verificar su correo electrónico antes de utilizar la API.'
            );
    }

    public function test_datos_invalidos_devuelven_422(): void
    {
        $this->postJson(route('api.tokens.store'), [
            'email' => 'correo-invalido',
            'password' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'Los datos proporcionados no son válidos.'
            )
            ->assertJsonValidationErrors([
                'email',
                'password',
            ]);
    }
}