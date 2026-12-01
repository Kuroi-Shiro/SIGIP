<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;

/**
 * Evita la enumeración de usuarios: si el correo no existe se responde igual
 * que cuando sí existe. Los demás errores (p. ej. demasiados intentos) se muestran.
 */
class RespuestaEnlaceRecuperacionFallida implements FailedPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status)
    {
    }

    public function toResponse($request)
    {
        if ($this->status === Password::INVALID_USER) {
            return $request->wantsJson()
                ? response()->json(['message' => trans('passwords.sent')])
                : back()->with('status', trans('passwords.sent'));
        }

        if ($request->wantsJson()) {
            throw ValidationException::withMessages([
                'email' => [trans($this->status)],
            ]);
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => trans($this->status)]);
    }
}
