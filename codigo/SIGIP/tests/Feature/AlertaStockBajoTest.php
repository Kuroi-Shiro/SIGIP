<?php

namespace Tests\Feature;

use App\Jobs\EnviarAlertaStockBajo;
use App\Mail\AlertaStockBajoMail;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AlertaStockBajoTest extends TestCase
{
    use DatabaseMigrations;

    public function test_movimiento_que_deja_producto_en_stock_minimo_despacha_job(): void
    {
        Queue::fake();

        $administrador = Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $producto = Producto::factory()->create([
            'stock_actual' => 10,
            'stock_minimo' => 5,
            'activo' => true,
        ]);

        $response = $this
            ->actingAs($administrador)
            ->post(route('movimientos.store'), [
                'producto_id' => $producto->id,
                'usuario_id' => $administrador->usuario_id,
                'tipo' => 'salida',
                'cantidad' => 5,
                'observaciones' => 'Prueba de stock mínimo',
                'fecha_movimiento' => now()->format('Y-m-d H:i:s'),
            ]);

        $response->assertRedirect(route('movimientos.index'));

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'stock_actual' => 5,
        ]);

        Queue::assertPushed(
            EnviarAlertaStockBajo::class,
            fn (EnviarAlertaStockBajo $job) =>
                $job->productoId === $producto->id
        );
    }

    public function test_movimiento_que_deja_producto_sobre_stock_minimo_no_despacha_job(): void
    {
        Queue::fake();

        $administrador = Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $producto = Producto::factory()->create([
            'stock_actual' => 10,
            'stock_minimo' => 5,
            'activo' => true,
        ]);

        $response = $this
            ->actingAs($administrador)
            ->post(route('movimientos.store'), [
                'producto_id' => $producto->id,
                'usuario_id' => $administrador->usuario_id,
                'tipo' => 'salida',
                'cantidad' => 4,
                'observaciones' => 'Prueba sin alerta',
                'fecha_movimiento' => now()->format('Y-m-d H:i:s'),
            ]);

        $response->assertRedirect(route('movimientos.index'));

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'stock_actual' => 6,
        ]);

        Queue::assertNotPushed(EnviarAlertaStockBajo::class);
    }

    public function test_job_envia_correo_solamente_a_administradores_activos(): void
    {
        Mail::fake();

        $administradorActivo = Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $administradorInactivo = Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => false,
            'email_verified_at' => now(),
        ]);

        $empleado = Usuario::factory()->create([
            'rol' => 'Empleado',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $producto = Producto::factory()->create([
            'stock_actual' => 5,
            'stock_minimo' => 5,
            'activo' => true,
        ]);

        $job = new EnviarAlertaStockBajo($producto->id);

        $job->handle();

        Mail::assertSent(
            AlertaStockBajoMail::class,
            fn (AlertaStockBajoMail $mail) =>
                $mail->hasTo($administradorActivo->email)
        );

        Mail::assertNotSent(
            AlertaStockBajoMail::class,
            fn (AlertaStockBajoMail $mail) =>
                $mail->hasTo($administradorInactivo->email)
        );

        Mail::assertNotSent(
            AlertaStockBajoMail::class,
            fn (AlertaStockBajoMail $mail) =>
                $mail->hasTo($empleado->email)
        );
    }

    public function test_job_no_envia_correo_si_producto_ya_fue_reabastecido(): void
    {
        Mail::fake();

        Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $producto = Producto::factory()->create([
            'stock_actual' => 10,
            'stock_minimo' => 5,
            'activo' => true,
        ]);

        $job = new EnviarAlertaStockBajo($producto->id);

        $job->handle();

        Mail::assertNothingSent();
    }
}