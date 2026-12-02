<?php

namespace Tests\Feature\Api;

use App\Models\Entrega;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EntregaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_consultar_entrega_sin_token_responde_401(): void
    {
        $usuario = Usuario::factory()->create();

        $entrega = Entrega::factory()->create([
            'usuario_id' => $usuario->usuario_id,
        ]);

        $response = $this->getJson("/api/entregas/{$entrega->id}");

        $response
            ->assertUnauthorized()
            ->assertJson([
                'message' => 'No autenticado.',
                'errors' => [],
            ]);
    }

    public function test_consultar_entrega_con_token_valido_responde_200(): void
    {
        $usuario = Usuario::factory()->create([
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $entrega = Entrega::factory()->create([
            'usuario_id' => $usuario->usuario_id,
        ]);

        $producto = Producto::factory()->create();

        $entrega->productos()->attach($producto->id, [
            'cantidad' => 3,
        ]);

        Sanctum::actingAs($usuario);

        $response = $this->getJson("/api/entregas/{$entrega->id}");

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $entrega->id)
            ->assertJsonPath('data.usuario.usuario_id', $usuario->usuario_id)
            ->assertJsonPath('data.productos.0.id', $producto->id)
            ->assertJsonPath('data.productos.0.cantidad', 3)
            ->assertJsonMissingPath('data.usuario.password')
            ->assertJsonMissingPath('data.usuario.remember_token');
    }

    public function test_consultar_entrega_inexistente_con_token_responde_404(): void
    {
        $usuario = Usuario::factory()->create([
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($usuario);

        $response = $this->getJson('/api/entregas/999999');

        $response
            ->assertNotFound()
            ->assertJson([
                'message' => 'El recurso solicitado no fue encontrado.',
                'errors' => [],
            ]);
    }
}