<?php

namespace Tests\Feature;

use App\Mail\AlertaEntregasPendientesMail;
use App\Models\Entrega;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AlertaEntregasPendientesTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol = 'Administrador', bool $activo = true): Usuario
    {
        return Usuario::factory()->create([
            'rol' => $rol,
            'activo' => $activo,
        ]);
    }

    private function entrega(Usuario $responsable, string $estado, int $dias): Entrega
    {
        return Entrega::factory()->create([
            'usuario_id' => $responsable->usuario_id,
            'estado' => $estado,
            'created_at' => now()->subDays($dias),
        ]);
    }

    public function test_no_envia_correos_si_no_hay_entregas_vencidas(): void
    {
        Mail::fake();
        $admin = $this->usuario();
        $this->entrega($admin, 'pendiente', 29);

        $this->artisan('entregas:alertar-pendientes')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_avisa_por_entrega_que_cumple_exactamente_30_dias(): void
    {
        Mail::fake();
        $admin = $this->usuario();
        $entrega = $this->entrega($admin, 'pendiente', 30);

        $this->artisan('entregas:alertar-pendientes')->assertSuccessful();

        Mail::assertSent(AlertaEntregasPendientesMail::class, function ($correo) use ($admin, $entrega) {
            return $correo->hasTo($admin->email)
                && $correo->entregas->pluck('id')->contains($entrega->id);
        });
        Mail::assertSentCount(1);
    }

    public function test_agrupa_varias_entregas_en_un_solo_correo_por_administrador(): void
    {
        Mail::fake();
        $admin = $this->usuario();
        $primera = $this->entrega($admin, 'pendiente', 31);
        $segunda = $this->entrega($admin, 'pendiente', 45);

        $this->artisan('entregas:alertar-pendientes')->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(AlertaEntregasPendientesMail::class, function ($correo) use ($primera, $segunda) {
            $ids = $correo->entregas->pluck('id')->all();

            return count($ids) === 2
                && in_array($primera->id, $ids, true)
                && in_array($segunda->id, $ids, true);
        });
    }

    public function test_no_incluye_entregas_completadas_ni_canceladas(): void
    {
        Mail::fake();
        $admin = $this->usuario();
        $this->entrega($admin, 'completado', 40);
        $this->entrega($admin, 'cancelado', 40);

        $this->artisan('entregas:alertar-pendientes')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_solo_los_administradores_activos_reciben_correo(): void
    {
        Mail::fake();
        $adminActivo = $this->usuario('Administrador', true);
        $adminInactivo = $this->usuario('Administrador', false);
        $empleado = $this->usuario('Empleado', true);
        $this->entrega($empleado, 'pendiente', 31);

        $this->artisan('entregas:alertar-pendientes')->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(AlertaEntregasPendientesMail::class, $adminActivo->email);
        Mail::assertNotSent(AlertaEntregasPendientesMail::class, $adminInactivo->email);
        Mail::assertNotSent(AlertaEntregasPendientesMail::class, $empleado->email);
    }

    public function test_envia_un_correo_a_cada_administrador_activo(): void
    {
        Mail::fake();
        $primero = $this->usuario();
        $segundo = $this->usuario();
        $this->entrega($primero, 'pendiente', 40);

        $this->artisan('entregas:alertar-pendientes')->assertSuccessful();

        Mail::assertSentCount(2);
        Mail::assertSent(AlertaEntregasPendientesMail::class, $primero->email);
        Mail::assertSent(AlertaEntregasPendientesMail::class, $segundo->email);
    }

    public function test_no_envia_correos_en_modo_simulacion(): void
    {
        Mail::fake();
        $admin = $this->usuario();
        $this->entrega($admin, 'pendiente', 31);

        $this->artisan('entregas:alertar-pendientes', ['--dry-run' => true])
            ->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_usa_la_fecha_de_registro_y_no_la_fecha_de_entrega(): void
    {
        Mail::fake();
        $admin = $this->usuario();
        $entrega = $this->entrega($admin, 'pendiente', 40);
        $entrega->fecha_entrega = now()->addDays(10);
        $entrega->save();

        $this->artisan('entregas:alertar-pendientes')->assertSuccessful();

        Mail::assertSentCount(1);
    }

    public function test_muestra_advertencia_si_no_hay_administradores_activos(): void
    {
        Mail::fake();
        $empleado = $this->usuario('Empleado', true);
        $this->entrega($empleado, 'pendiente', 31);

        $this->artisan('entregas:alertar-pendientes')->assertFailed();

        Mail::assertNothingSent();
    }

    public function test_la_plantilla_identifica_las_entregas_pendientes(): void
    {
        $admin = $this->usuario();
        $entrega = $this->entrega($admin, 'pendiente', 35);
        $entrega->cliente = 'Cliente ejemplo RF42';
        $entrega->save();

        $html = (new AlertaEntregasPendientesMail(Entrega::with('usuario')->get()))->render();

        $this->assertStringContainsString('Cliente ejemplo RF42', $html);
        $this->assertStringContainsString((string) $entrega->id, $html);
    }
}
