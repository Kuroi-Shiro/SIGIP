<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña - SIGIP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { sidebar: '#1C2B2B', surface: '#F5F0E8', primary: '#C4753A', 'primary-dark': '#A5602E', ink: '#2D2416', muted: '#8A7F75', line: '#E5DDD5', danger: '#C43A3A', success: '#3A8A5C' }, fontFamily: { display: ['Lora', 'Georgia', 'serif'], sans: ['Outfit', 'system-ui', 'sans-serif'] } } } }
    </script>
</head>
<body class="bg-surface font-sans text-ink min-h-screen flex justify-center px-4">
    <main class="w-full max-w-sm pt-10">
        <header class="text-center mb-9">
            <div class="w-12 h-12 mx-auto rounded-xl bg-sidebar text-white font-display font-bold text-2xl flex items-center justify-center">S</div>
            <h1 class="mt-3 text-lg font-semibold">Spacio Muebles · SIGIP</h1>
        </header>

        <h2 class="font-display text-2xl font-semibold">¿Olvidaste tu contraseña?</h2>
        <p class="text-sm text-muted mt-2 mb-6">Escribe el correo asociado a tu cuenta y te enviaremos un enlace para crear una contraseña nueva.</p>

        @if (session('status'))
            <div class="bg-success/10 border border-success/30 text-success px-4 py-3 rounded-lg mb-4 text-sm">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="bg-danger/10 border border-danger/30 text-danger px-4 py-3 rounded-lg mb-4 text-sm">{{ $errors->first('email') ?? $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium mb-1.5">Correo electrónico</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                    class="w-full bg-white border border-line rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-sidebar focus:ring-1 focus:ring-sidebar"
                    placeholder="usuario@spacio.mx">
            </div>
            <button type="submit" class="w-full bg-sidebar hover:bg-[#263838] text-white font-semibold py-3 rounded-lg text-sm transition-colors">Enviar enlace de recuperación</button>
        </form>

        <p class="text-center text-sm mt-6"><a href="{{ route('login') }}" class="font-medium text-primary hover:text-primary-dark">Volver a iniciar sesión</a></p>
    </main>
</body>
</html>
