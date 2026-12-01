<!DOCTYPE html>
<html lang="es" data-type="software" data-ground="sage" data-radius="soft" data-buttons="pill" data-motion>
<head>
    @include('partials.head', ['title' => 'TechService | Soporte técnico para empresas', 'stylesheet' => 'resources/css/landing.css'])
    <meta name="description" content="Gestiona tickets, inventario de equipos y mantenimientos en TechService.">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="theme-color" content="#f8f6ef">
    <meta property="og:title" content="TechService | Soporte técnico para empresas">
    <meta property="og:description" content="Da seguimiento a incidencias, equipos y mantenimientos.">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ asset('landing/share.png') }}">
    <meta property="og:image:alt" content="Portada de TechService con una vista de la cola de tickets">
    <link rel="stylesheet" href="{{ asset('landing/motion.css') }}">
    <script>document.documentElement.classList.add('m-enter');setTimeout(()=>document.documentElement.classList.add('m-enter-done'),700)</script>
    <script type="module" src="{{ asset('landing/moments/moments.js') }}"></script>
</head>
<body class="landing antialiased">
    {{-- Software · collage · terracota de TechService · Mona Sans / Geist Mono · sage · liquid-type · pill --}}
    @php
        $portalUrl = auth()->check() ? route('dashboard') : route('login');
        $portalLabel = auth()->check() ? __('Abrir el panel') : __('Iniciar sesión');
    @endphp
    <header class="nav landing-header">
        <div class="wrap landing-wrap flex items-center justify-between gap-3">
            <a class="landing-skip" href="#contenido">Saltar al contenido</a>
            <x-app-logo href="{{ route('home') }}" />
            <nav class="flex items-center gap-6" aria-label="Navegación principal">
                <a class="landing-link hidden sm:inline-flex" href="#mantenimiento">Mantenimiento</a>
                @guest
                    @if (Route::has('register'))
                        <a class="landing-link" href="{{ route('register') }}">Crear una cuenta</a>
                    @endif
                @else
                    <a class="landing-link" href="{{ route('tickets.index') }}">Ver tickets</a>
                @endguest
            </nav>
        </div>
    </header>
    <main id="contenido" tabindex="-1">
        <section id="tickets" class="hero hero--collage landing-hero" aria-labelledby="landing-title" data-enter>
            <div class="wrap landing-wrap">
                <div class="hero-text landing-hero-grid">
                    <div>
                        <h1 id="landing-title">Soporte técnico para tu empresa</h1>
                        <p class="landing-lead">Asigna incidencias, consulta el historial de tus equipos y programa el próximo mantenimiento desde el mismo panel.</p>
                        <div class="landing-actions">
                            <flux:button :href="$portalUrl" variant="primary" icon-trailing="arrow-right" class="btn btn--xl landing-button landing-button-primary">{{ $portalLabel }}</flux:button>
                        </div>
                    </div>
                    <div class="hero__art landing-art" data-visual>
                        <div class="app-frame landing-window" role="group" aria-label="Vista de ejemplo de la mesa de ayuda">
                            <div class="landing-window-bar">
                                <span class="landing-window-logo">TS</span>
                                <span>TechService <span class="landing-window-slash">/</span> Mesa de ayuda</span>
                            </div>
                            <div class="landing-workspace">
                                <div class="landing-rail" aria-hidden="true">
                                    <span class="landing-rail-current"><flux:icon.ticket variant="mini" /></span>
                                    <span><flux:icon.cpu-chip variant="mini" /></span>
                                    <span><flux:icon.calendar-days variant="mini" /></span>
                                </div>
                                <div class="landing-queue">
                                    <p class="landing-ui-label">Vista de ejemplo</p>
                                    <p class="landing-ui-heading">Todos los tickets</p>
                                    <div class="landing-ticket-head" aria-hidden="true"><span>Incidencia</span><span>Estado</span></div>
                                    <ul class="landing-tickets">
                                        <li><div><strong>Impresora sin conexión</strong><small>IMP-024 · Impresión</small></div><span class="landing-status landing-status-progress">En Progreso</span></li>
                                        <li><div><strong>Sin acceso a la red</strong><small>PER-018 · Conectividad</small></div><span class="landing-status landing-status-open">Abierto</span></li>
                                        <li><div><strong>Batería de portátil</strong><small>LAP-031 · Hardware</small></div><span class="landing-status">Cerrado</span></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="landing-ticket-detail" aria-label="Ejemplo de equipo vinculado">
                            <span class="landing-detail-icon"><flux:icon.cpu-chip variant="mini" /></span>
                            <div><p class="landing-ui-label">Equipo vinculado</p><p>IMP-024 · Impresora de oficina</p></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section id="mantenimiento" class="landing-maintenance">
            <div class="wrap landing-wrap">
                <h2>Mantenimiento de equipos</h2>
                <p class="landing-lead">Consulta las incidencias de un equipo y programa sus próximas revisiones en el calendario de mantenimiento.</p>
                <div class="landing-record" data-visual data-ui role="group" aria-label="Vista de ejemplo del mantenimiento de un equipo">
                    <div class="landing-record-equipment">
                        <flux:icon.cpu-chip class="size-8" />
                        <p class="landing-ui-label">Inventario de equipos</p>
                        <p class="landing-record-title">Impresora de oficina</p>
                        <p class="landing-record-id">IMP-024</p>
                    </div>
                    <ol class="landing-timeline">
                        <li><span class="landing-timeline-icon"><flux:icon.calendar-days variant="mini" /></span><div><p class="landing-ui-label">Mantenimiento programado</p><strong>Limpieza y revisión de rodillos</strong></div></li>
                        <li><span class="landing-timeline-icon"><flux:icon.ticket variant="mini" /></span><div><p class="landing-ui-label">Incidencia vinculada</p><strong>Impresora sin conexión</strong></div></li>
                        <li><span class="landing-timeline-icon"><flux:icon.check variant="mini" /></span><div><p class="landing-ui-label">Mantenimiento completado</p><strong>Cambio de cartucho</strong></div></li>
                    </ol>
                </div>
            </div>
        </section>
    </main>
    <footer class="closing landing-footer">
        <div class="wrap landing-wrap">
            <div class="landing-close">
                <h2 data-moment="liquid-type" data-moment-opts='{"strength":0.45}'>Portal de soporte</h2>
                <p class="landing-lead">Accede a tus tickets y al calendario de mantenimiento.</p>
                <flux:button :href="$portalUrl" variant="primary" icon-trailing="arrow-right" class="btn btn--xl landing-button landing-button-primary">{{ $portalLabel }}</flux:button>
                <div class="landing-resources" aria-label="Recursos de TechService">
                    @auth
                        <a class="landing-resource" href="{{ route('calendar') }}">Abrir calendario <span aria-hidden="true">→</span></a>
                    @else
                        @if (Route::has('register'))
                            <a class="landing-resource" href="{{ route('register') }}">Crear una cuenta <span aria-hidden="true">→</span></a>
                        @endif
                    @endauth
                    <a class="landing-resource" href="https://github.com/VictorM4nu31/TechService" rel="noopener noreferrer">Ver código en GitHub <span aria-hidden="true">↗</span></a>
                </div>
            </div>
            <div class="landing-footer-links flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
                <x-app-logo href="{{ route('home') }}" />
                <p>© {{ date('Y') }} TechService</p>
            </div>
        </div>
    </footer>
</body>
</html>
