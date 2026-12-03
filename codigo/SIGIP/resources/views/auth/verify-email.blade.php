<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifique su correo - SIGIP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface font-sans text-ink min-h-screen flex justify-center px-4">
    <main class="w-full max-w-sm pt-10">
        <header class="text-center mb-9">
            <div class="w-12 h-12 mx-auto rounded-xl bg-sidebar text-white font-display font-bold text-2xl flex items-center justify-center">S</div>
            <h1 class="mt-3 text-lg font-semibold">Spacio Muebles · SIGIP</h1>
        </header>

        <h2 class="font-display text-2xl font-semibold">Verifique su correo</h2>
        <p class="text-sm text-muted mt-2 mb-6">
            Antes de usar el sistema, confirme su dirección de correo haciendo clic en el enlace que le enviamos.
            Si no lo encuentra, revise la carpeta de spam o solicita uno nuevo.
        </p>

        @if (session('status') === 'verification-link-sent')
            <div class="bg-success/10 border border-success/30 text-success px-4 py-3 rounded-lg mb-4 text-sm">
                Se envió un nuevo enlace de verificación a su correo electrónico.
            </div>
        @endif
        @if ($errors->any())
            <div class="bg-danger/10 border border-danger/30 text-danger px-4 py-3 rounded-lg mb-4 text-sm">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="mb-4">
            @csrf
            <button type="submit" class="w-full bg-sidebar hover:bg-[#263838] text-white font-semibold py-3 rounded-lg text-sm transition-colors">
                Reenviar correo de verificación
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit" class="text-sm font-medium text-primary hover:text-primary-dark">Cerrar sesión</button>
        </form>
    </main>
</body>
</html>
