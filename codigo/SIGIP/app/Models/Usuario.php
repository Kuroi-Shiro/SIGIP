<?php

namespace App\Models;

use App\Notifications\RestablecerContrasenaNotification;
use App\Notifications\VerificarCorreoNotification;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, MustVerifyEmailTrait;

    protected $table = 'usuarios';

    protected $primaryKey = 'usuario_id';

    protected $fillable = [
        'nombre',
        'email',
        'email_verified_at',
        'password',
        'rol',
        'activo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'email_verified_at' => 'datetime',
            'dashboard_estadisticas' => 'array',
            'password' => 'hashed',
        ];
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'usuario_id', 'usuario_id');
    }

    public function entregas(): HasMany
    {
        return $this->hasMany(Entrega::class, 'usuario_id', 'usuario_id');
    }

    /**
     * Correo de verificación en español.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerificarCorreoNotification());
    }

    /**
     * Correo de recuperación de contraseña en español.
     * Las cuentas archivadas no reciben el enlace (la respuesta al usuario
     * sigue siendo genérica, ver RespuestaEnlaceRecuperacionFallida).
     */
    public function sendPasswordResetNotification($token): void
    {
        if (! $this->activo) {
            return;
        }

        $this->notify(new RestablecerContrasenaNotification($token));
    }
}
