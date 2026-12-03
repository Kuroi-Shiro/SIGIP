<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Entrega;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntregaReporteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => 'Administrador', 'activo' => true]);
    }

    private function empleado(): Usuario
    {
        return Usuario::factory()->create(['rol' => 'Empleado', 'activo' => true]);
    }

    private function producto(?string $nombre = null): Producto
    {
        $categoria = Categoria::firstOrCreate(['nombre' => 'Salas']);

        return Producto::create([
            'categoria_id' => $categoria->id,
            'codigo' => 'P-' . uniqid(),
            'nombre' => $nombre ?? 'Producto ' . uniqid(),
            'precio' => 100,
            'stock_actual' => 50,
            'stock_minimo' => 2,
            'activo' => true,
        ]);
    }

    /** Crea una entrega con productos [cantidad, ...] */
    private function entrega(Usuario $u, array $extra = [], array $cantidades = [2]): Entrega
    {
        $entrega = Entrega::create(array_merge([
            'usuario_id' => $u->usuario_id,
            'cliente' => 'Cliente ' . uniqid(),
            'destino' => 'Destino ' . uniqid(),
            'estado' => 'pendiente',
            'fecha_entrega' => now(),
        ], $extra));

        foreach ($cantidades as $cantidad) {
            $entrega->productos()->attach($this->producto()->id, ['cantidad' => $cantidad]);
        }

        return $entrega;
    }

    public function test_la_ruta_del_reporte_no_se_confunde_con_el_detalle_de_una_entrega(): void
    {
        $this->actingAs($this->admin())->get('/entregas/reporte')->assertOk()->assertSee('Reporte de entregas');
    }

    public function test_reporte_muestra_totales(): void
    {
        $admin = $this->admin();
        $this->entrega($admin, ['estado' => 'pendiente'], [2, 3]);       // 5 uds
        $this->entrega($admin, ['estado' => 'completado'], [4]);          // 4 uds

        $resumen = $this->actingAs($admin)->get('/entregas/reporte')->viewData('resumen');

        $this->assertSame(2, $resumen['entregas']);
        $this->assertSame(9, $resumen['unidades']);
        $this->assertSame(1, $resumen['pendiente']);
        $this->assertSame(1, $resumen['completado']);
        $this->assertSame(0, $resumen['cancelado']);
    }

    public function test_reporte_filtra_y_muestra_mensaje_sin_resultados(): void
    {
        $admin = $this->admin();
        $this->entrega($admin, ['cliente' => 'Ana Torres', 'estado' => 'pendiente']);
        $this->entrega($admin, ['cliente' => 'Luis Mena', 'estado' => 'completado']);

        $this->actingAs($admin)->get('/entregas/reporte?estado=completado')
            ->assertSee('Luis Mena')->assertDontSee('Ana Torres');

        $this->actingAs($admin)->get('/entregas/reporte?buscar=zzzz')
            ->assertSee('No se encontraron resultados');
    }

    public function test_reporte_de_una_o_varias_entregas_por_ids(): void
    {
        $admin = $this->admin();
        $a = $this->entrega($admin, ['cliente' => 'Cliente A']);
        $b = $this->entrega($admin, ['cliente' => 'Cliente B']);
        $c = $this->entrega($admin, ['cliente' => 'Cliente C']);

        $respuesta = $this->actingAs($admin)->get("/entregas/reporte?ids[]={$a->id}&ids[]={$c->id}");

        $respuesta->assertSee('Cliente A')->assertSee('Cliente C')->assertDontSee('Cliente B');
        $this->assertCount(2, $respuesta->viewData('entregas'));
    }

    public function test_empleado_solo_reporta_sus_propias_entregas(): void
    {
        $yo = $this->empleado();
        $otro = $this->empleado();

        $mia = $this->entrega($yo, ['cliente' => 'Cliente Mio']);
        $ajena = $this->entrega($otro, ['cliente' => 'Cliente Ajeno']);

        $this->actingAs($yo)->get('/entregas/reporte')
            ->assertSee('Cliente Mio')->assertDontSee('Cliente Ajeno');

        // Aunque pida el id de otra persona, no aparece
        $r = $this->actingAs($yo)->get("/entregas/reporte?ids[]={$ajena->id}");
        $this->assertCount(0, $r->viewData('entregas'));

        // Ni tampoco puede descargarla
        $this->actingAs($yo)->get("/entregas/reporte/pdf?ids[]={$ajena->id}&seleccion=1")
            ->assertRedirect(route('entregas.reporte'))
            ->assertSessionHas('error');
    }

    public function test_descarga_pdf_con_filtros(): void
    {
        $admin = $this->admin();
        $this->entrega($admin);

        $this->actingAs($admin)->get('/entregas/reporte/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_descarga_pdf_de_una_sola_entrega(): void
    {
        $admin = $this->admin();
        $e = $this->entrega($admin);

        $this->actingAs($admin)->get("/entregas/reporte/pdf?ids[]={$e->id}&seleccion=1")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_seleccion_vacia_avisa_y_no_genera_pdf(): void
    {
        $admin = $this->admin();
        $this->entrega($admin);

        $this->actingAs($admin)->get('/entregas/reporte/pdf?seleccion=1')
            ->assertRedirect(route('entregas.reporte'))
            ->assertSessionHas('error');
    }

    public function test_pdf_sin_resultados_avisa(): void
    {
        $this->actingAs($this->admin())->get('/entregas/reporte/pdf?buscar=zzzz')
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_parametros_invalidos_no_rompen_nada(): void
    {
        $admin = $this->admin();
        $this->entrega($admin);

        $this->actingAs($admin)->get('/entregas/reporte?ids[]=abc&ids[]=-1&estado=x&desde=no&usuario_id=zz')->assertOk();
        $this->actingAs($admin)->get('/entregas/reporte?ids=5&buscar[]=x')->assertOk();
        $this->actingAs($admin)->get('/entregas/reporte/pdf?ids=5&estado[]=x')->assertRedirect();
    }

    public function test_detalle_de_entrega_tiene_boton_de_reporte(): void
    {
        $admin = $this->admin();
        $e = $this->entrega($admin);

        $this->actingAs($admin)->get("/entregas/{$e->id}")
            ->assertOk()
            ->assertSee('entregas/reporte/pdf', false);
    }
}
