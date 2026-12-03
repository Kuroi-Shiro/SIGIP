<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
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
    // ---------------------------------------------------------------
    // RF-33: el administrador elige qué estadísticas ver
    // ---------------------------------------------------------------

    public function test_por_omision_el_admin_ve_todas_las_estadisticas(): void
    {
        $this->actingAs($this->admin())
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('estadisticasSeleccionadas', array_keys(DashboardController::ESTADISTICAS))
            ->assertSee('Personalizar estadísticas')
            // Textos que solo aparecen dentro de cada sección (los títulos también están en el formulario)
            ->assertSee('Entradas vs. salidas')
            ->assertSee('Distribución del catálogo')
            ->assertSee('Sin movimientos registrados')
            ->assertSee('Sin alertas de stock');
    }

    public function test_admin_guarda_su_seleccion_y_el_dashboard_la_respeta(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put('/dashboard/estadisticas', ['estadisticas' => ['kpi_productos', 'alertas_stock']])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('exito');

        $this->assertSame(['kpi_productos', 'alertas_stock'], $admin->fresh()->dashboard_estadisticas);

        $this->actingAs($admin->fresh())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('sin stock')                      // detalle del KPI «Productos activos»
            ->assertSee('Sin alertas de stock')           // sección «Alertas de stock»
            ->assertDontSee('Sin movimientos registrados') // «Movimientos recientes» oculto
            ->assertDontSee('Distribución del catálogo')   // dona oculta
            ->assertDontSee('Entradas vs. salidas');       // barras ocultas
    }

    public function test_la_seleccion_se_guarda_en_el_orden_del_catalogo_y_sin_repetidos(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put('/dashboard/estadisticas', ['estadisticas' => ['alertas_stock', 'kpi_productos']])
            ->assertSessionHasNoErrors();

        $this->assertSame(['kpi_productos', 'alertas_stock'], $admin->fresh()->dashboard_estadisticas);
    }

    public function test_no_se_puede_guardar_una_seleccion_vacia(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from('/dashboard')
            ->put('/dashboard/estadisticas', [])
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors('estadisticas');

        $this->assertNull($admin->fresh()->dashboard_estadisticas);
    }

    public function test_claves_invalidas_o_repetidas_se_rechazan(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put('/dashboard/estadisticas', ['estadisticas' => ['kpi_productos', 'inventada']])
            ->assertSessionHasErrors('estadisticas.1');

        $this->actingAs($admin)
            ->put('/dashboard/estadisticas', ['estadisticas' => ['kpi_productos', 'kpi_productos']])
            ->assertSessionHasErrors('estadisticas.0');

        $this->actingAs($admin)
            ->put('/dashboard/estadisticas', ['estadisticas' => 'kpi_productos'])
            ->assertSessionHasErrors('estadisticas');

        $this->assertNull($admin->fresh()->dashboard_estadisticas);
    }

    public function test_mostrar_todas_restablece_la_seleccion(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['dashboard_estadisticas' => ['kpi_productos']])->save();

        $this->actingAs($admin)
            ->put('/dashboard/estadisticas', ['restablecer' => '1'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('exito');

        $this->assertNull($admin->fresh()->dashboard_estadisticas);
    }

    public function test_una_seleccion_guardada_con_claves_obsoletas_no_rompe_el_dashboard(): void
    {
        $admin = $this->admin();

        // Todas inválidas -> se muestran todas
        $admin->forceFill(['dashboard_estadisticas' => ['ya_no_existe']])->save();
        $this->actingAs($admin->fresh())
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('estadisticasSeleccionadas', array_keys(DashboardController::ESTADISTICAS));

        // Mezcla -> solo las válidas
        $admin->forceFill(['dashboard_estadisticas' => ['ya_no_existe', 'kpi_entregas']])->save();
        $this->actingAs($admin->fresh())
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('estadisticasSeleccionadas', ['kpi_entregas']);
    }

    public function test_cada_admin_tiene_su_propia_seleccion(): void
    {
        $uno = $this->admin();
        $dos = $this->admin();

        $this->actingAs($uno)->put('/dashboard/estadisticas', ['estadisticas' => ['kpi_productos']]);

        $this->assertSame(['kpi_productos'], $uno->fresh()->dashboard_estadisticas);
        $this->assertNull($dos->fresh()->dashboard_estadisticas);
    }

    public function test_empleado_no_puede_personalizar_el_dashboard(): void
    {
        $empleado = Usuario::factory()->create(['rol' => 'Empleado', 'activo' => true]);

        $this->actingAs($empleado)
            ->put('/dashboard/estadisticas', ['estadisticas' => ['kpi_productos']])
            ->assertForbidden();

        $this->assertNull($empleado->fresh()->dashboard_estadisticas);

        $this->actingAs($empleado)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Personalizar estadísticas');
    }

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->put('/dashboard/estadisticas', ['estadisticas' => ['kpi_productos']])
            ->assertRedirect('/login');
    }
}
