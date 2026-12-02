<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Alerta de stock bajo</title>
</head>
<body>
    <h2>Alerta de stock bajo</h2>

    <p>
        El producto <strong>{{ $producto->nombre }}</strong>
        ha alcanzado o se encuentra por debajo de su stock mínimo.
    </p>

    <p>
        <strong>Código:</strong> {{ $producto->codigo }}<br>
        <strong>Stock actual:</strong> {{ $producto->stock_actual }}<br>
        <strong>Stock mínimo:</strong> {{ $producto->stock_minimo }}
    </p>

    @if ($producto->stock_actual === 0)
        <p><strong>El producto se encuentra agotado.</strong></p>
    @endif

    <p>
        Se recomienda revisar el inventario y realizar el reabastecimiento correspondiente.
    </p>

    <hr>

    <p>
        Este correo fue generado automáticamente por SIGIP.
    </p>
</body>
</html>