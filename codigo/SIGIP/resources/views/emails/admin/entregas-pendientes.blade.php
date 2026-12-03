<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Alerta de entregas pendientes</title>
</head>
<body>
    <h2>Entregas pendientes por 30 días o más</h2>

    <p>
        Las siguientes entregas continúan en estado
        <strong>Pendiente</strong> después de 30 días desde su registro.
    </p>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th>Destino</th>
                <th>Fecha de registro</th>
                <th>Días pendientes</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($entregas as $entrega)
                <tr>
                    <td>{{ $entrega->id }}</td>
                    <td>{{ $entrega->cliente }}</td>
                    <td>{{ $entrega->destino }}</td>
                    <td>{{ $entrega->created_at->format('d/m/Y') }}</td>
                    <td>{{ (int) $entrega->created_at->diffInDays(now()) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p>
        Se recomienda revisar si estas entregas aún no se han realizado
        o si su estado no fue actualizado correctamente.
    </p>

    <hr>

    <p>
        Este correo fue generado automáticamente por SIGIP.
    </p>
</body>
</html>