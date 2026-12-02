<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('codigo') · @yield('titulo') - SIGIP</title>
    @yield('head')

    {{-- Sin dependencias de BD, sesión ni Vite: la página debe verse aunque el sistema esté caído. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar: #1C2B2B; --surface: #F5F0E8; --primary: #C4753A; --primary-dark: #A5602E;
            --ink: #2D2416; --muted: #8A7F75; --line: #E5DDD5;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 24px; background: var(--surface); color: var(--ink);
            font-family: 'Outfit', system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .caja {
            width: 100%; max-width: 440px; text-align: center; background: #fff;
            border: 1px solid var(--line); border-radius: 16px; padding: 40px 32px 32px;
        }
        .logo {
            width: 44px; height: 44px; margin: 0 auto; border-radius: 12px; background: var(--sidebar);
            color: #fff; font: 700 22px 'Lora', Georgia, serif; display: flex; align-items: center; justify-content: center;
        }
        .marca { margin-top: 10px; font-size: 14px; font-weight: 600; }
        .codigo {
            margin-top: 28px; font: 600 80px/1 'Lora', Georgia, serif; color: var(--primary); letter-spacing: -2px;
        }
        h1 { margin-top: 12px; font: 600 24px 'Lora', Georgia, serif; }
        .mensaje { margin-top: 10px; font-size: 14px; line-height: 1.6; color: var(--muted); }
        .acciones { margin-top: 28px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn {
            display: inline-block; padding: 11px 20px; border-radius: 10px; font: 600 14px 'Outfit', system-ui, sans-serif;
            text-decoration: none; cursor: pointer; border: 1px solid transparent; transition: background .15s;
        }
        .btn-primario { background: var(--sidebar); color: #fff; }
        .btn-primario:hover { background: #263838; }
        .btn-secundario { background: transparent; color: var(--ink); border-color: var(--line); }
        .btn-secundario:hover { border-color: var(--muted); }
        .nota { margin-top: 20px; font-size: 12px; color: var(--muted); }
    </style>
</head>
<body>
    <main class="caja">
        <div class="logo">S</div>
        <p class="marca">Spacio Muebles · SIGIP</p>

        <div class="codigo">@yield('codigo')</div>
        <h1>@yield('titulo')</h1>
        <p class="mensaje">@yield('mensaje')</p>

        <div class="acciones">
            @hasSection('acciones')
                @yield('acciones')
            @else
                <a class="btn btn-primario" href="{{ url('/dashboard') }}">Ir al inicio</a>
                <button class="btn btn-secundario" type="button" onclick="history.length > 1 ? history.back() : location.href='{{ url('/dashboard') }}'">Volver</button>
            @endif
        </div>

        @hasSection('nota')
            <p class="nota">@yield('nota')</p>
        @endif
    </main>
</body>
</html>
