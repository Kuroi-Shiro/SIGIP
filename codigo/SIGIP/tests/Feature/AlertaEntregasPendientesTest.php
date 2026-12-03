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

    public function test_envia_alerta_por_entrega_pendiente_con_30_dias_o_mas(): void
    {
        Mail::fake();

        $administrador = Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        $entrega = Entrega::factory()->create([
            'estado' => 'pendiente',
            'created_at' => now()->subDays(30),
            'updated_at' => now()->subDays(30),
        ]);

        $this->artisan('entregas:alertar-pendientes')
            ->assertSuccessful();

        Mail::assertSent(
            AlertaEntregasPendientesMail::class,
            function (AlertaEntregasPendientesMail $mail) use ($administrador, $entrega) {
                return $mail->hasTo($administrador->email)
                    && $mail->entregas->contains('id', $entrega->id);
            }
        );
    }

    public function test_no_envia_alerta_si_entrega_tiene_menos_de_30_dias(): void
    {
        Mail::fake();

        Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        Entrega::factory()->create([
            'estado' => 'pendiente',
            'created_at' => now()->subDays(29),
            'updated_at' => now()->subDays(29),
        ]);

        $this->artisan('entregas:alertar-pendientes')
            ->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_no_envia_alerta_si_entrega_antigua_ya_no_esta_pendiente(): void
    {
        Mail::fake();

        Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => true,
            'email_verified_at' => now(),
        ]);

        Entrega::factory()->create([
            'estado' => 'completado',
            'created_at' => now()->subDays(40),
            'updated_at' => now()->subDays(40),
        ]);

        $this->artisan('entregas:alertar-pendientes')
            ->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_no_envia_correo_a_administradores_inactivos(): void
    {
        Mail::fake();

        $administradorInactivo = Usuario::factory()->create([
            'rol' => 'Administrador',
            'activo' => false,
            'email_verified_at' => now(),
        ]);

        Entrega::factory()->create([
            'estado' => 'pendiente',
            'created_at' => now()->subDays(35),
            'updated_at' => now()->subDays(35),
        ]);

        $this->artisan('entregas:alertar-pendientes')
            ->assertSuccessful();

        Mail::assertNotSent(
            AlertaEntregasPendientesMail::class,
            fn (AlertaEntregasPendientesMail $mail) =>
                $mail->hasTo($administradorInactivo->email)
        );
    }
}