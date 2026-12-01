<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class Administrador {
 public function handle(Request $request, Closure $next): Response {
  if (!$request->user() || $request->user()->rol !== 'Administrador') abort(403, 'No cuenta con permisos para acceder a esta sección.');
  return $next($request);
 }
}
