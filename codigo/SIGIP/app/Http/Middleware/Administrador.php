<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Administrador
{
    /** Verbo de la acción según el nombre de la ruta (productos.edit → «modificar»). */
    private const VERBOS = [
        'index' => 'consultar',
        'show' => 'consultar',
        'create' => 'registrar',
        'store' => 'registrar',
        'edit' => 'modificar',
        'update' => 'modificar',
        'archivar' => 'archivar',
        'restaurar' => 'restaurar',
        'cancelar' => 'cancelar',
        'destroy' => 'eliminar',
    ];

    /** Recurso tal como se muestra en el mensaje. */
    private const RECURSOS = [
        'productos' => 'productos',
        'categorias' => 'categorías',
        'proveedores' => 'proveedores',
        'usuarios' => 'usuarios',
        'movimientos' => 'movimientos',
        'entregas' => 'entregas',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->user()->rol !== 'Administrador') {
            abort(403, 'No cuenta con permisos para ' . $this->accion($request) . '.');
        }

        return $next($request);
    }

    /** «modificar productos», «eliminar entregas»… o «acceder a esta sección» si no se reconoce la ruta. */
    private function accion(Request $request): string
    {
        $nombre = (string) $request->route()?->getName();

        if ($nombre === 'dashboard.estadisticas') {
            return 'personalizar el dashboard';
        }

        [$recurso, $verbo] = array_pad(explode('.', $nombre, 2), 2, '');

        if (isset(self::RECURSOS[$recurso], self::VERBOS[$verbo])) {
            return self::VERBOS[$verbo] . ' ' . self::RECURSOS[$recurso];
        }

        return 'acceder a esta sección';
    }
}
