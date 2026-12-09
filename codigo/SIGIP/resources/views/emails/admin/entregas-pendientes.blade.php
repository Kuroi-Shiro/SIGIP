<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Entregas pendientes - SIGIP</title>
</head>
<body>
    <h2>Alerta de entregas pendientes</h2>

    <p>
        Se encontraron <strong>{{ $entregas->count() }}</strong> entregas
        que llevan <strong>30 días o más desde su registro</strong>
        y continúan en estado <strong>Pendiente</strong>.
    </p>

    <table border="1" cellpadding="7" cellspacing="0" style="border-collapse: collapse;">
        <thead>
            <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th>Destino</th>
                <th>Fecha de registro</th>
                <th>Responsable</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($entregas as $entrega)
                <tr>
                    <td>{{ $entrega->id }}</td>
                    <td>{{ $entrega->cliente }}</td>
                    <td>{{ $entrega->destino }}</td>
                    <td>{{ $entrega->created_at?->format('d/m/Y H:i') ?? 'No disponible' }}</td>
                    <td>{{ $entrega->usuario?->nombre ?? 'No disponible' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p>
        Revise estas entregas en SIGIP para confirmar si siguen pendientes
        o si es necesario cambiar su estado a Completado o Cancelado.
    </p>

    <hr>

    <p>Este aviso fue generado automáticamente por SIGIP (RF-42).</p>
</body>
</html>
