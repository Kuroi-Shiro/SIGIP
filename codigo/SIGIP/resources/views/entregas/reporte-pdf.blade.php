<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de entregas - SIGIP</title>
    <style>
        /* dompdf: sin flex/grid; fuente DejaVu (soporta acentos y ñ) */
        @page { margin: 34px 30px 46px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #2D2416; }
        .encabezado { border-bottom: 2px solid #C4753A; padding-bottom: 8px; margin-bottom: 12px; }
        .encabezado h1 { font-size: 18px; margin: 0 0 3px; color: #1C2B2B; }
        .meta { color: #8A7F75; font-size: 9px; }
        .filtros { margin-top: 4px; font-size: 9px; color: #5b5146; }
        table.resumen { width: 100%; border-collapse: collapse; margin: 8px 0 14px; }
        table.resumen td { border: 1px solid #E5DDD5; padding: 6px; text-align: center; width: 20%; }
        .num { font-size: 15px; font-weight: bold; color: #1C2B2B; }
        .etq { font-size: 8px; color: #8A7F75; }
        .aviso { background: #FFF4E0; border: 1px solid #D4860F; padding: 5px 8px; margin-bottom: 10px; font-size: 9px; }
        .entrega { border: 1px solid #E5DDD5; margin-bottom: 10px; page-break-inside: avoid; }
        .entrega .cab { background: #F5F0E8; padding: 6px 8px; font-size: 11px; font-weight: bold; }
        .entrega .cab .estado { float: right; font-size: 9px; font-weight: normal; }
        .datos { padding: 5px 8px; font-size: 9px; color: #5b5146; }
        .datos span { color: #8A7F75; }
        table.prod { width: 100%; border-collapse: collapse; }
        table.prod th { text-align: left; font-size: 8px; text-transform: uppercase; color: #8A7F75; border-bottom: 1px solid #E5DDD5; padding: 3px 8px; }
        table.prod td { padding: 3px 8px; border-bottom: 1px solid #F0EAE0; }
        .der { text-align: right; }
        .pie { position: fixed; bottom: -30px; left: 0; right: 0; text-align: center; font-size: 8px; color: #8A7F75; }
    </style>
</head>
<body>
    <div class="pie">Spacio Muebles · SIGIP · Reporte de entregas generado el {{ $fecha }}</div>

    <div class="encabezado">
        <h1>Reporte de entregas</h1>
        <div class="meta">Generado el {{ $fecha }} por {{ $generadoPor }}</div>
        @if(count($filtros))
            <div class="filtros"><strong>Criterios:</strong> {{ implode(' · ', $filtros) }}</div>
        @endif
    </div>

    <table class="resumen">
        <tr>
            <td><div class="num">{{ $resumen['entregas'] }}</div><div class="etq">Entregas</div></td>
            <td><div class="num">{{ $resumen['unidades'] }}</div><div class="etq">Unidades</div></td>
            <td><div class="num">{{ $resumen['pendiente'] }}</div><div class="etq">Pendientes</div></td>
            <td><div class="num">{{ $resumen['completado'] }}</div><div class="etq">Completadas</div></td>
            <td><div class="num">{{ $resumen['cancelado'] }}</div><div class="etq">Canceladas</div></td>
        </tr>
    </table>

    @if($truncado)
        <div class="aviso">El reporte se limitó a las primeras {{ $limite }} entregas. Use filtros para acotarlo.</div>
    @endif

    @foreach($entregas as $entrega)
        <div class="entrega">
            <div class="cab">
                Entrega #{{ $entrega->id }} · {{ $entrega->cliente }}
                <span class="estado">{{ ucfirst($entrega->estado) }}</span>
            </div>
            <div class="datos">
                <span>Destino:</span> {{ $entrega->destino }}
                @if($entrega->telefono_cliente) &nbsp;|&nbsp; <span>Tel.:</span> {{ $entrega->telefono_cliente }} @endif
                &nbsp;|&nbsp; <span>Fecha:</span> {{ $entrega->fecha_entrega?->format('d/m/Y') ?? 'Sin fecha' }}
                &nbsp;|&nbsp; <span>Responsable:</span> {{ $entrega->usuario?->nombre ?? 'Sin usuario' }}
                @if($entrega->observaciones)
                    <br><span>Obs.:</span> {{ $entrega->observaciones }}
                @endif
            </div>
            <table class="prod">
                <thead>
                    <tr><th>Código</th><th>Producto</th><th class="der">Cantidad</th></tr>
                </thead>
                <tbody>
                    @forelse($entrega->productos as $producto)
                        <tr>
                            <td>{{ $producto->codigo }}</td>
                            <td>{{ $producto->nombre }}</td>
                            <td class="der">{{ $producto->pivot->cantidad }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Sin productos.</td></tr>
                    @endforelse
                    <tr>
                        <td colspan="2" class="der"><strong>Total unidades</strong></td>
                        <td class="der"><strong>{{ $entrega->productos->sum('pivot.cantidad') }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endforeach
</body>
</html>
