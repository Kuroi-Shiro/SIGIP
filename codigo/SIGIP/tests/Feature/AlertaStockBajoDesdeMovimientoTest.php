<?php

namespace Tests\Feature;

use App\Mail\AlertaStockBajoMail;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AlertaStockBajoDesdeMovimientoTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        // La conexión de base de datos de PHPUnit es SQLite en memoria.
        // El Job se encola realmente, pero ningún correo sale al exterior.
        config()->set('queue.default', 'database');
        Mail::fake();
    }

    public function test_salida_que_alcanza_minimo_encola_y_procesa_alerta(): void
    {
        $admin = Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $producto = Producto::factory()->create([
            'activo' => true,
            'stock_actual' => 6,
            'stock_minimo' => 5,
        ]);

        $this->actingAs($admin)
            ->post(route('movimientos.store'), [
                'producto_id' => $producto->id,
                'usuario_id' => $admin->usuario_id,
                'tipo' => 'salida',
                'cantidad' => 1,
                'observaciones' => 'Prueba integrada de RF-41',
                'fecha_movimiento' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('movimientos.index'))
            ->assertSessionHas('exito');

        $this->assertSame(5, $producto->fresh()->stock_actual);
        $this->assertDatabaseHas('movimientos', [
            'producto_id' => $producto->id,
            'tipo' => 'salida',
            'cantidad' => 1,
            'estado' => 'activo',
        ]);
        $this->assertSame(1, DB::table('jobs')->count());
        Mail::assertNothingSent();

        // Procesa un solo trabajo de la base de datos de PRUEBAS.
        $codigo = Artisan::call('queue:work', [
            'connection' => 'database',
            '--queue' => 'default',
            '--once' => true,
            '--tries' => 1,
            '--sleep' => 0,
        ]);

        $this->assertSame(0, $codigo);
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertDatabaseCount('failed_jobs', 0);

        Mail::assertSent(AlertaStockBajoMail::class, function ($correo) use ($admin, $producto) {
            return $correo->hasTo($admin->email)
                && $correo->producto->id === $producto->id;
        });
        Mail::assertSent(AlertaStockBajoMail::class, 1);
    }

    public function test_salida_que_deja_stock_superior_al_minimo_no_encola_alerta(): void
    {
        $admin = Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $producto = Producto::factory()->create([
            'activo' => true,
            'stock_actual' => 10,
            'stock_minimo' => 5,
        ]);

        $this->actingAs($admin)
            ->post(route('movimientos.store'), [
                'producto_id' => $producto->id,
                'usuario_id' => $admin->usuario_id,
                'tipo' => 'salida',
                'cantidad' => 2,
                'fecha_movimiento' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('movimientos.index'));

        $this->assertSame(8, $producto->fresh()->stock_actual);
        $this->assertSame(0, DB::table('jobs')->count());
        Mail::assertNothingSent();
    }
}
