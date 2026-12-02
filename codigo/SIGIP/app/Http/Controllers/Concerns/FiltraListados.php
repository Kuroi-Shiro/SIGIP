<?php

namespace App\Http\Controllers\Concerns;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Lectura segura de los parámetros de búsqueda y filtros (query string) de los listados.
 * Todo valor inválido se ignora en silencio: nunca provoca un error ni un 500.
 */
trait FiltraListados
{
    /** Texto libre de búsqueda (recortado, máx. 100 caracteres) o null si está vacío. */
    protected function texto(Request $request, string $campo = 'buscar'): ?string
    {
        $valor = $request->query($campo);

        if (! is_string($valor)) {
            return null;
        }

        $valor = trim(mb_substr($valor, 0, 100));

        return $valor === '' ? null : $valor;
    }

    /** Valor de una lista cerrada de opciones (ej. estado, tipo, rol) o null. */
    protected function opcion(Request $request, string $campo, array $permitidos): ?string
    {
        $valor = $request->query($campo);

        return is_string($valor) && in_array($valor, $permitidos, true) ? $valor : null;
    }

    /** Entero positivo (ej. id de una categoría) o null. */
    protected function entero(Request $request, string $campo): ?int
    {
        $valor = $request->query($campo);

        return is_string($valor) && ctype_digit($valor) && (int) $valor > 0 ? (int) $valor : null;
    }

    /** Fecha en formato Y-m-d (la que envía <input type="date">) o null si es inválida. */
    protected function fecha(Request $request, string $campo): ?string
    {
        $valor = $request->query($campo);

        if (! is_string($valor) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return null;
        }

        [$anio, $mes, $dia] = array_map('intval', explode('-', $valor));

        return checkdate($mes, $dia, $anio) ? Carbon::create($anio, $mes, $dia)->toDateString() : null;
    }

    /** ¿Hay algún filtro aplicado? (para el mensaje «No se encontraron resultados»). */
    protected function hayFiltros(Request $request): bool
    {
        return collect($request->query())
            ->except('page')
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->isNotEmpty();
    }
}
