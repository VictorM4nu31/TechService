<!DOCTYPE html>
<html lang="es">

<head>
    @include('partials.head', ['title' => '500 — Error del servidor | TechService'])
</head>

<body class="min-h-screen bg-signal-canvas flex items-center justify-center p-6">
    <main class="signal-panel w-full max-w-lg space-y-6 p-6 sm:p-10">
        <x-app-logo href="{{ route('home') }}" />
        <p class="font-mono text-sm font-semibold text-signal-accent">500</p>

        <div class="space-y-2">
            <h1 class="text-4xl font-medium leading-tight text-signal-ink">Error interno del servidor</h1>
            <p class="text-signal-muted text-sm leading-relaxed">
                Algo salió mal en el servidor. El equipo ha sido notificado. Por favor intenta de nuevo en unos
                momentos.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('dashboard') }}"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-signal-accent hover:bg-signal-accent/90 text-accent-foreground text-sm font-medium transition-colors signal-focus">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                Ir al Panel
            </a>
            <a href="javascript:location.reload()"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-signal-elevated hover:bg-signal-sage text-signal-ink text-sm font-medium transition-colors signal-focus">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Reintentar
            </a>
        </div>
    </main>
</body>

</html>