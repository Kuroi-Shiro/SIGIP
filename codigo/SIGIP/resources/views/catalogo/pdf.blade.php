<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Catálogo - Spacio Muebles</title>
    <style>
        /* dompdf: sin flex/grid; tablas y fuente DejaVu (soporta acentos y ñ) */
        @page { margin: 36px 32px 44px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #2D2416; }
        .portada { text-align: center; padding: 18px 0 14px; border-bottom: 2px solid #C4753A; margin-bottom: 18px; }
        .portada h1 { font-size: 22px; margin: 0 0 4px; color: #1C2B2B; }
        .portada p { margin: 0; color: #8A7F75; font-size: 10px; }
        h2 { font-size: 14px; color: #C4753A; margin: 18px 0 8px; padding-bottom: 3px; border-bottom: 1px solid #E5DDD5; }
        table.rejilla { width: 100%; border-collapse: separate; border-spacing: 8px; }
        td.tarjeta { width: 50%; vertical-align: top; border: 1px solid #E5DDD5; padding: 8px; }
        td.vacia { border: none; }
        .foto { width: 100%; height: 130px; background: #F5F0E8; text-align: center; }
        .foto img { max-width: 100%; max-height: 130px; }
        .nombre { font-size: 12px; font-weight: bold; margin-top: 6px; }
        .codigo { font-size: 9px; color: #8A7F75; }
        .desc { margin-top: 3px; color: #5b5146; font-size: 10px; }
        .precio { margin-top: 5px; font-size: 13px; font-weight: bold; color: #1C2B2B; }
        .pie { position: fixed; bottom: -28px; left: 0; right: 0; text-align: center; font-size: 9px; color: #8A7F75; }
        .grupo { page-break-inside: auto; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="pie">Spacio Muebles · Catálogo generado el {{ $fecha }}</div>

    <div class="portada">
        <h1>Spacio Muebles</h1>
        <p>Catálogo de productos · {{ $total }} {{ $total === 1 ? 'producto' : 'productos' }} · {{ $fecha }}</p>
    </div>

    @foreach($grupos as $categoria => $productos)
        <div class="grupo">
            <h2>{{ $categoria }}</h2>
            <table class="rejilla">
                @foreach($productos->chunk(2) as $fila)
                    <tr>
                        @foreach($fila as $p)
                            <td class="tarjeta">
                                <div class="foto">
                                    @if($imagenes[$p->id])
                                        <img src="{{ $imagenes[$p->id] }}" alt="">
                                    @endif
                                </div>
                                <div class="nombre">{{ $p->nombre }}</div>
                                <div class="codigo">Código: {{ $p->codigo }}</div>
                                @if($p->descripcion)
                                    <div class="desc">{{ \Illuminate\Support\Str::limit($p->descripcion, 140) }}</div>
                                @endif
                                <div class="precio">${{ number_format($p->precio, 2) }}</div>
                            </td>
                        @endforeach
                        @if($fila->count() === 1)
                            <td class="tarjeta vacia"></td>
                        @endif
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach
</body>
</html>
