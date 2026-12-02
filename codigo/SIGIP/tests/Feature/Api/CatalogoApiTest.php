<?php

namespace Tests\Feature\Api;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogoApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogo_publico_responde_200_y_muestra_solo_productos_activos(): void
    {
        $categoria = Categoria::factory()->create([
            'nombre' => 'Electrónica',
            'activo' => true,
        ]);

        $productoActivo = Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'codigo' => 'PROD-ACTIVO',
            'nombre' => 'Producto Activo',
            'activo' => true,
        ]);

        Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'codigo' => 'PROD-INACTIVO',
            'nombre' => 'Producto Inactivo',
            'activo' => false,
        ]);

        $response = $this->getJson('/api/catalogo');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $productoActivo->id)
            ->assertJsonPath('data.0.codigo', 'PROD-ACTIVO')
            ->assertJsonPath('data.0.nombre', 'Producto Activo')
            ->assertJsonPath('data.0.categoria.nombre', 'Electrónica')
            ->assertJsonMissing([
                'codigo' => 'PROD-INACTIVO',
            ]);
    }

    public function test_catalogo_vacio_responde_200_con_coleccion_vacia(): void
    {
        $response = $this->getJson('/api/catalogo');

        $response
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}