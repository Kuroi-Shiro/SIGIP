<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Notifications\RestablecerContrasenaNotification;
use App\Notifications\VerificarCorreoNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CorreoYContrasenaTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(array $extra = []): Usuario
    {
        return Usuario::factory()->create(array_merge(['rol' => 'Empleado', 'activo' => true], $extra));
    }

    public function test_usuario_no_verificado_es_enviado_a_verificar(): void
    {
        $u = $this->usuario(['email_verified_at' => null]);

        $this->actingAs($u)->get('/dashboard')->assertRedirect(route('verification.notice'));
    }

    public function test_usuario_verificado_entra_al_dashboard(): void
    {
        $this->actingAs($this->usuario())->get('/dashboard')->assertOk();
    }

    public function test_enlace_firmado_verifica_el_correo(): void
    {
        $u = $this->usuario(['email_verified_at' => null]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $u->getKey(),
            'hash' => sha1($u->getEmailForVerification()),
        ]);

        $this->actingAs($u)->get($url);

        $this->assertNotNull($u->fresh()->email_verified_at);
    }

    public function test_se_puede_reenviar_el_correo_de_verificacion(): void
    {
        Notification::fake();
        $u = $this->usuario(['email_verified_at' => null]);

        $this->actingAs($u)->post(route('verification.send'));

        Notification::assertSentTo($u, VerificarCorreoNotification::class);
    }

    public function test_recuperacion_envia_correo_aunque_el_correo_venga_en_mayusculas(): void
    {
        Notification::fake();
        $u = $this->usuario();

        $this->post(route('password.email'), ['email' => strtoupper($u->email)]);

        Notification::assertSentTo($u, RestablecerContrasenaNotification::class);
    }

    public function test_correo_inexistente_recibe_respuesta_generica(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'noexiste@sigip.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_cuenta_archivada_no_recibe_enlace(): void
    {
        Notification::fake();
        $u = $this->usuario(['activo' => false]);

        $this->post(route('password.email'), ['email' => $u->email]);

        Notification::assertNothingSent();
    }

    public function test_restablecer_contrasena_con_token_valido(): void
    {
        $u = $this->usuario();
        $token = Password::broker()->createToken($u);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $u->email,
            'password' => 'NuevaClave2026',
            'password_confirmation' => 'NuevaClave2026',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NuevaClave2026', $u->fresh()->password));
    }

    public function test_restablecer_con_token_invalido_falla(): void
    {
        $u = $this->usuario();

        $this->post(route('password.update'), [
            'token' => 'token-falso',
            'email' => $u->email,
            'password' => 'NuevaClave2026',
            'password_confirmation' => 'NuevaClave2026',
        ])->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check('NuevaClave2026', $u->fresh()->password));
    }
}
