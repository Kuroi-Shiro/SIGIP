<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pasa a minúsculas y recorta el campo "email" en todas las peticiones web
 * (login, recuperación, restablecimiento), ya que los correos se guardan en minúsculas.
 */
class NormalizarCorreo
{
    public function handle(Request $request, Closure $next): Response
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }

        return $next($request);
    }
}
