<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraListados;
use App\Models\Entrega;
use App\Models\Usuario;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Throwable;

/**
 * RF-40: reporte de una o varias entregas (en pantalla y en PDF).
 *
 *  - Sin "ids": reporta todas las entregas que cumplan los filtros.
 *  - Con "ids[]": reporta solo esas entregas (una o varias).
 *  - El Empleado únicamente puede reportar sus propias entregas.
 */
class EntregaReporteController extends Controller
{
    use FiltraListados;

    /** Máximo de entregas por reporte (protege la memoria y el tiempo del PDF). */
    private const LIMITE = 200;

    public function index(Request $request): View
    {
        $esAdmin = $this->esAdmin();
        [$entregas, $truncado] = $this->obtenerEntregas($request);

        return view('entregas.reporte', [
            'entregas' => $entregas,
            'resumen' => $this->resumen($entregas),
            'truncado' => $truncado,
            'limite' => self::LIMITE,
            'esAdmin' => $esAdmin,
            'responsables' => $esAdmin
                ? Usuario::orderBy('nombre')->pluck('nombre', 'usuario_id')
                : collect(),
            'hayFiltros' => $this->hayFiltros($request),
        ]);
    }

    public function pdf(Request $request): RedirectResponse|\Illuminate\Http\Response
    {
        // Se envió la selección manual pero no marcó ninguna entrega
        if ($request->query('seleccion') === '1' && $this->idsSolicitados($request)->isEmpty()) {
            return redirect()
                ->route('entregas.reporte', Arr::except($request->query(), ['ids', 'seleccion']))
                ->with('error', 'Seleccione al menos una entrega para generar el reporte.');
        }

        [$entregas, $truncado] = $this->obtenerEntregas($request);

        if ($entregas->isEmpty()) {
            return redirect()
                ->route('entregas.reporte', Arr::except($request->query(), ['ids', 'seleccion']))
                ->with('error', 'No hay entregas para generar el reporte.');
        }

        try {
            $pdf = Pdf::loadView('entregas.reporte-pdf', [
                'entregas' => $entregas,
                'resumen' => $this->resumen($entregas),
                'filtros' => $this->descripcionFiltros($request),
                'truncado' => $truncado,
                'limite' => self::LIMITE,
                'generadoPor' => auth()->user()->nombre,
                'fecha' => now()->format('d/m/Y H:i'),
            ])->setPaper('a4');

            return $pdf->download('reporte-entregas-' . now()->format('Y-m-d') . '.pdf');
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('entregas.reporte', Arr::except($request->query(), ['ids', 'seleccion']))
                ->with('error', 'No se pudo generar el reporte. Inténtelo de nuevo.');
        }
    }

    // ------------------------------------------------------------------

    private function esAdmin(): bool
    {
        return auth()->user()->rol === 'Administrador';
    }

    /** Ids enviados con ?ids[]=1&ids[]=2 (solo enteros positivos, sin repetir). */
    private function idsSolicitados(Request $request): Collection
    {
        return collect(Arr::wrap($request->query('ids')))
            ->filter(fn ($id) => is_string($id) && ctype_digit($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->take(self::LIMITE)
            ->values();
    }

    private function consulta(Request $request): Builder
    {
        $buscar = $this->texto($request);
        $estado = $this->opcion($request, 'estado', ['pendiente', 'completado', 'cancelado']);
        $desde = $this->fecha($request, 'desde');
        $hasta = $this->fecha($request, 'hasta');
        $responsable = $this->esAdmin() ? $this->entero($request, 'usuario_id') : null;
        $ids = $this->idsSolicitados($request);

        $consulta = Entrega::with(['usuario', 'productos']);

        // El empleado solo puede reportar sus propias entregas (aunque envíe ids ajenos)
        if (! $this->esAdmin()) {
            $consulta->where('usuario_id', auth()->id());
        }

        return $consulta
            ->when($ids->isNotEmpty(), fn ($q) => $q->whereIn('id', $ids))
            ->when($buscar !== null, fn ($q) => $q->where(function ($w) use ($buscar) {
                $w->where('cliente', 'like', "%{$buscar}%")
                    ->orWhere('destino', 'like', "%{$buscar}%")
                    ->orWhere('telefono_cliente', 'like', "%{$buscar}%");

                if (ctype_digit($buscar)) {
                    $w->orWhere('id', (int) $buscar);
                }
            }))
            ->when($estado !== null, fn ($q) => $q->where('estado', $estado))
            ->when($responsable !== null, fn ($q) => $q->where('usuario_id', $responsable))
            ->when($desde !== null, fn ($q) => $q->whereDate('fecha_entrega', '>=', $desde))
            ->when($hasta !== null, fn ($q) => $q->whereDate('fecha_entrega', '<=', $hasta))
            ->orderByDesc('fecha_entrega')
            ->orderByDesc('id');
    }

    /** @return array{0: Collection, 1: bool} [entregas, ¿se recortó por el límite?] */
    private function obtenerEntregas(Request $request): array
    {
        // Se piden LIMITE + 1 para saber si hubo más resultados que el máximo permitido
        $entregas = $this->consulta($request)->limit(self::LIMITE + 1)->get();

        $truncado = $entregas->count() > self::LIMITE;

        return [$entregas->take(self::LIMITE)->values(), $truncado];
    }

    private function resumen(Collection $entregas): array
    {
        return [
            'entregas' => $entregas->count(),
            'unidades' => (int) $entregas->sum(fn ($e) => $e->productos->sum('pivot.cantidad')),
            'pendiente' => $entregas->where('estado', 'pendiente')->count(),
            'completado' => $entregas->where('estado', 'completado')->count(),
            'cancelado' => $entregas->where('estado', 'cancelado')->count(),
        ];
    }

    /** Texto legible de los filtros aplicados (para el encabezado del PDF). */
    private function descripcionFiltros(Request $request): array
    {
        $lineas = [];

        if ($this->idsSolicitados($request)->isNotEmpty()) {
            $n = $this->idsSolicitados($request)->count();
            $lineas[] = 'Selección manual: ' . $n . ($n === 1 ? ' entrega' : ' entregas');
        }
        if ($b = $this->texto($request)) {
            $lineas[] = 'Búsqueda: ' . $b;
        }
        if ($e = $this->opcion($request, 'estado', ['pendiente', 'completado', 'cancelado'])) {
            $lineas[] = 'Estado: ' . ucfirst($e);
        }
        if ($this->esAdmin() && ($u = $this->entero($request, 'usuario_id'))) {
            $lineas[] = 'Responsable: ' . (Usuario::find($u)?->nombre ?? "#{$u}");
        }
        if ($d = $this->fecha($request, 'desde')) {
            $lineas[] = 'Desde: ' . \Carbon\Carbon::parse($d)->format('d/m/Y');
        }
        if ($h = $this->fecha($request, 'hasta')) {
            $lineas[] = 'Hasta: ' . \Carbon\Carbon::parse($h)->format('d/m/Y');
        }
        if (! $this->esAdmin()) {
            $lineas[] = 'Alcance: solo mis entregas';
        }

        return $lineas;
    }
}
