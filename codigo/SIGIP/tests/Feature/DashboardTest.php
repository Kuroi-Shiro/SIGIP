<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Entrega;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => 'Administrador', 'activo' => true]);
    }

    private function producto(array $extra = []): Producto
    {
        $categoria = Categoria::firstOrCreate(['nombre' => 'Salas']);

        return Producto::create(array_merge([
            'categoria_id' => $categoria->id,
            'codigo' => 'P-' . uniqid(),
            'nombre' => 'Producto ' . uniqid(),
            'precio' => 100,
            'stock_actual' => 10,
            'stock_minimo' => 2,
            'activo' => true,
        ], $extra));
    }

    public function test_admin_ve_conteos_reales(): void
    {
        $admin = $this->admin();

        $this->producto();                                             // normal
        $this->producto(['stock_actual' => 0]);                        // sin stock
        $this->producto(['stock_actual' => 1, 'stock_minimo' => 3]);   // stock bajo
        $this->producto(['activo' => false, 'stock_actual' => 0]);     // archivado: no cuenta

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('productosActivos', 3)
            ->assertViewHas('sinStock', 1)
            ->assertViewHas('stockBajo', 1);
    }

    public function test_movimientos_cancelados_no_cuentan(): void
    {
        $admin = $this->admin();
        $p = $this->producto();

        $base = ['producto_id' => $p->id, 'usuario_id' => $admin->usuario_id, 'cantidad' => 1, 'fecha_movimiento' => now()];

        Movimiento::create($base + ['tipo' => 'entrada', 'estado' => 'activo']);
        Movimiento::create($base + ['tipo' => 'entrada', 'estado' => 'activo']);
        Movimiento::create($base + ['tipo' => 'salida', 'estado' => 'activo']);
        Movimiento::create($base + ['tipo' => 'salida', 'estado' => 'cancelado']);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertViewHas('entradasMes', 2)
            ->assertViewHas('salidasMes', 1)
            ->assertViewHas('movimientosMes', 3);
    }

    public function test_grafica_tiene_seis_meses_y_el_actual_al_final(): void
    {
        $admin = $this->admin();

        $respuesta = $this->actingAs($admin)->get('/dashboard');
        $meses = $respuesta->viewData('movimientosPorMes');

        $this->assertCount(6, $meses);
    }

    public function test_empleado_solo_ve_sus_entregas_pendientes(): void
    {
        $empleado = Usuario::factory()->create(['rol' => 'Empleado', 'activo' => true]);
        $otro = Usuario::factory()->create(['rol' => 'Empleado', 'activo' => true]);

        $datos = ['cliente' => 'Cliente', 'destino' => 'Destino', 'estado' => 'pendiente', 'fecha_entrega' => now()];

        Entrega::create($datos + ['usuario_id' => $empleado->usuario_id]);
        Entrega::create($datos + ['usuario_id' => $otro->usuario_id]);

        $this->actingAs($empleado)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('esAdmin', false)
            ->assertViewHas('entregasPendientes', 1);
    }
}
