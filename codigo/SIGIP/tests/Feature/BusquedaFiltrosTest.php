<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Entrega;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusquedaFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => 'Administrador', 'activo' => true]);
    }

    private function empleado(array $extra = []): Usuario
    {
        return Usuario::factory()->create(array_merge(['rol' => 'Empleado', 'activo' => true], $extra));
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

    private function movimiento(Producto $p, Usuario $u, array $extra = []): Movimiento
    {
        return Movimiento::create(array_merge([
            'producto_id' => $p->id,
            'usuario_id' => $u->usuario_id,
            'tipo' => 'entrada',
            'cantidad' => 1,
            'estado' => 'activo',
            'fecha_movimiento' => now(),
        ], $extra));
    }

    private function entrega(Usuario $u, array $extra = []): Entrega
    {
        return Entrega::create(array_merge([
            'usuario_id' => $u->usuario_id,
            'cliente' => 'Cliente ' . uniqid(),
            'destino' => 'Destino ' . uniqid(),
            'estado' => 'pendiente',
            'fecha_entrega' => now(),
        ], $extra));
    }

    // ---------------- Productos ----------------

    public function test_productos_buscar_por_nombre_o_codigo(): void
    {
        $this->producto(['nombre' => 'Sofá Oslo', 'codigo' => 'SOF-1']);
        $this->producto(['nombre' => 'Mesa Roma', 'codigo' => 'MES-1']);

        $admin = $this->admin();

        $this->actingAs($admin)->get('/productos?buscar=Oslo')
            ->assertOk()->assertSee('Sofá Oslo')->assertDontSee('Mesa Roma');

        $this->actingAs($admin)->get('/productos?buscar=MES-1')
            ->assertOk()->assertSee('Mesa Roma')->assertDontSee('Sofá Oslo');
    }

    public function test_productos_sin_coincidencias_muestra_mensaje(): void
    {
        $this->producto(['nombre' => 'Sofá Oslo']);

        $this->actingAs($this->empleado())->get('/productos?buscar=zzzz')
            ->assertOk()
            ->assertSee('No se encontraron resultados');
    }

    public function test_productos_filtra_por_categoria_y_stock(): void
    {
        $otra = Categoria::create(['nombre' => 'Comedores']);
        $this->producto(['nombre' => 'Sofá Normal']);
        $this->producto(['nombre' => 'Mesa Comedor', 'categoria_id' => $otra->id]);
        $this->producto(['nombre' => 'Silla Agotada', 'stock_actual' => 0]);
        $this->producto(['nombre' => 'Lámpara Baja', 'stock_actual' => 1, 'stock_minimo' => 3]);

        $admin = $this->admin();

        $this->actingAs($admin)->get('/productos?categoria_id=' . $otra->id)
            ->assertSee('Mesa Comedor')->assertDontSee('Sofá Normal');

        $this->actingAs($admin)->get('/productos?stock=sin')
            ->assertSee('Silla Agotada')->assertDontSee('Lámpara Baja')->assertDontSee('Sofá Normal');

        $this->actingAs($admin)->get('/productos?stock=bajo')
            ->assertSee('Lámpara Baja')->assertDontSee('Silla Agotada')->assertDontSee('Sofá Normal');
    }

    public function test_paginacion_conserva_la_busqueda(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->producto(['nombre' => "Mesa {$i}"]);
        }

        $this->actingAs($this->admin())->get('/productos?buscar=Mesa')
            ->assertOk()
            ->assertSee('buscar=Mesa', false);
    }

    public function test_valores_invalidos_se_ignoran_sin_error(): void
    {
        $this->producto(['nombre' => 'Sofá Oslo']);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/productos?stock=hack&categoria_id=abc&buscar[]=x')->assertOk()->assertSee('Sofá Oslo');
        $this->actingAs($admin)->get('/movimientos?tipo=x&estado=y&desde=no-es-fecha&hasta=2026-99-99')->assertOk();
        $this->actingAs($admin)->get('/entregas?estado=x&usuario_id=-1&desde=ayer')->assertOk();
        $this->actingAs($admin)->get('/usuarios?rol=x&estado=y')->assertOk();

        // Parámetros enviados como arreglo (?x[]=1) tampoco deben romper la página
        $this->actingAs($admin)->get('/movimientos?tipo[]=a&desde[]=b&buscar[]=c')->assertOk();
        $this->actingAs($admin)->get('/entregas?estado[]=a&hasta[]=b&usuario_id[]=3')->assertOk();
    }

    // ---------------- Categorías / Proveedores / Usuarios (admin) ----------------

    public function test_categorias_buscar(): void
    {
        Categoria::create(['nombre' => 'Salas']);
        Categoria::create(['nombre' => 'Comedores']);

        $this->actingAs($this->admin())->get('/categorias?buscar=Comed')
            ->assertSee('Comedores')->assertDontSee('Salas');

        $this->actingAs($this->admin())->get('/categorias?buscar=zzzz')
            ->assertSee('No se encontraron resultados');
    }

    public function test_proveedores_buscar(): void
    {
        Proveedor::create(['nombre' => 'Maderas del Norte', 'email' => 'norte@x.com']);
        Proveedor::create(['nombre' => 'Telas del Sur', 'email' => 'sur@x.com']);

        $this->actingAs($this->admin())->get('/proveedores?buscar=Telas')
            ->assertSee('Telas del Sur')->assertDontSee('Maderas del Norte');

        $this->actingAs($this->admin())->get('/proveedores?buscar=zzzz')
            ->assertSee('No se encontraron resultados');
    }

    public function test_usuarios_buscar_y_filtrar_por_rol_y_estado(): void
    {
        $admin = $this->admin();
        $this->empleado(['nombre' => 'Laura Gómez', 'email' => 'laura@sigip.com']);
        $this->empleado(['nombre' => 'Pedro Ruiz', 'email' => 'pedro@sigip.com', 'activo' => false]);

        $this->actingAs($admin)->get('/usuarios?buscar=laura')
            ->assertSee('Laura Gómez')->assertDontSee('Pedro Ruiz');

        $this->actingAs($admin)->get('/usuarios?estado=archivado')
            ->assertSee('Pedro Ruiz')->assertDontSee('Laura Gómez');

        $this->actingAs($admin)->get('/usuarios?rol=Empleado&buscar=zzzz')
            ->assertSee('No se encontraron resultados');
    }

    public function test_empleado_sigue_sin_acceso_a_usuarios(): void
    {
        $this->actingAs($this->empleado())->get('/usuarios?buscar=a')->assertStatus(403);
    }

    // ---------------- Movimientos ----------------

    public function test_movimientos_empleado_solo_ve_los_suyos_aun_con_filtros(): void
    {
        $yo = $this->empleado();
        $otro = $this->empleado();
        $p = $this->producto(['nombre' => 'Sofá Oslo']);

        $this->movimiento($p, $yo, ['tipo' => 'entrada', 'observaciones' => 'lote-mio']);
        $this->movimiento($p, $otro, ['tipo' => 'entrada', 'observaciones' => 'lote-ajeno']);

        $this->actingAs($yo)->get('/movimientos?buscar=lote')
            ->assertOk()
            ->assertDontSee('lote-ajeno');

        $respuesta = $this->actingAs($yo)->get('/movimientos?tipo=entrada');
        $this->assertCount(1, $respuesta->viewData('movimientos'));
    }

    public function test_movimientos_filtra_por_tipo_estado_y_fechas(): void
    {
        $admin = $this->admin();
        $p = $this->producto();

        $this->movimiento($p, $admin, ['tipo' => 'entrada', 'fecha_movimiento' => '2026-01-10 10:00:00']);
        $this->movimiento($p, $admin, ['tipo' => 'salida', 'fecha_movimiento' => '2026-02-10 10:00:00']);
        $this->movimiento($p, $admin, ['tipo' => 'salida', 'estado' => 'cancelado', 'fecha_movimiento' => '2026-03-10 10:00:00']);

        $cuenta = fn (string $q) => $this->actingAs($admin)->get('/movimientos?' . $q)->viewData('movimientos')->total();

        $this->assertSame(1, $cuenta('tipo=entrada'));
        $this->assertSame(2, $cuenta('tipo=salida'));
        $this->assertSame(1, $cuenta('estado=cancelado'));
        $this->assertSame(2, $cuenta('desde=2026-02-01'));
        $this->assertSame(1, $cuenta('desde=2026-02-01&hasta=2026-02-28'));
    }

    public function test_movimientos_empleado_ve_sus_activos_como_activo(): void
    {
        $yo = $this->empleado();
        $this->movimiento($this->producto(), $yo);

        // Se revisa la etiqueta (<span>), no el <option> del filtro
        $this->actingAs($yo)->get('/movimientos')->assertOk()
            ->assertSee('>Activo</span>', false)
            ->assertDontSee('>Cancelado</span>', false);
    }

    // ---------------- Entregas ----------------

    public function test_entregas_buscar_y_filtrar_por_estado(): void
    {
        $admin = $this->admin();
        $this->entrega($admin, ['cliente' => 'Ana Torres', 'estado' => 'pendiente']);
        $this->entrega($admin, ['cliente' => 'Luis Mena', 'estado' => 'completado']);

        $this->actingAs($admin)->get('/entregas?buscar=Ana')
            ->assertSee('Ana Torres')->assertDontSee('Luis Mena');

        $this->actingAs($admin)->get('/entregas?estado=completado')
            ->assertSee('Luis Mena')->assertDontSee('Ana Torres');

        $this->actingAs($admin)->get('/entregas?buscar=zzzz')
            ->assertSee('No se encontraron resultados');
    }

    public function test_entregas_empleado_solo_ve_las_suyas_y_no_puede_filtrar_por_responsable(): void
    {
        $yo = $this->empleado();
        $otro = $this->empleado();

        $this->entrega($yo, ['cliente' => 'Cliente Mio']);
        $this->entrega($otro, ['cliente' => 'Cliente Ajeno']);

        $this->actingAs($yo)->get('/entregas')->assertSee('Cliente Mio')->assertDontSee('Cliente Ajeno');

        // Intentar ver las de otro con usuario_id se ignora para el empleado
        $this->actingAs($yo)->get('/entregas?usuario_id=' . $otro->usuario_id)
            ->assertSee('Cliente Mio')->assertDontSee('Cliente Ajeno');
    }

    public function test_entregas_admin_filtra_por_responsable(): void
    {
        $admin = $this->admin();
        $emp = $this->empleado();

        $this->entrega($admin, ['cliente' => 'Cliente Admin']);
        $this->entrega($emp, ['cliente' => 'Cliente Emp']);

        $this->actingAs($admin)->get('/entregas?usuario_id=' . $emp->usuario_id)
            ->assertSee('Cliente Emp')->assertDontSee('Cliente Admin');
    }
}
