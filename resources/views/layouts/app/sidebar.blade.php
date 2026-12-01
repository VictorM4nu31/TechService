@php
    $user = auth()->user();
    $isStaff = $user->hasAnyRole(['Admin', 'Agente']);
    $isClient = $user->hasRole('Cliente');
    $filters = array_filter(request()->only(['status', 'category', 'search', 'focus']), fn ($value) => filled($value));
    $openTickets = request()->routeIs('tickets.index') && $filters === ['status' => 'Abierto'];
    $overdueTickets = request()->routeIs('tickets.index') && $filters === ['focus' => 'overdue'];
    $urgentTickets = $isStaff && request()->routeIs('tickets.index') && $filters === ['category' => 'Emergencia'];

    $home = [__('Panel de control'), 'squares-2x2', route('dashboard'), request()->routeIs('dashboard')];
    $support = [
        [$isClient ? __('Mis solicitudes') : __('Todos los tickets'), 'ticket', route('tickets.index'), request()->routeIs('tickets.index', 'tickets.show', 'tickets.edit') && ! $openTickets && ! $urgentTickets && ! $overdueTickets, $sidebarStats['total']],
        [$isClient ? __('Nueva solicitud') : __('Nuevo ticket'), 'plus-circle', route('tickets.create'), request()->routeIs('tickets.create')],
        [__('SLA vencido'), 'clock', route('tickets.index', ['focus' => 'overdue']), $overdueTickets],
        [$isClient ? __('Solicitudes abiertas') : __('Tickets abiertos'), 'clock', route('tickets.index', ['status' => 'Abierto']), $openTickets, $sidebarStats['open']],
    ];

    $assets = [
        [$isClient ? __('Mis equipos') : __('Inventario'), 'cpu-chip', route('equipment.index'), request()->routeIs('equipment.*')],
        [$isClient ? __('Mi calendario') : __('Calendario'), 'calendar', route('calendar'), request()->routeIs('calendar')],
    ];

    $directory = [];

    if ($isStaff) {
        $support[] = [__('Emergencias'), 'fire', route('tickets.index', ['category' => 'Emergencia']), $urgentTickets];
        $assets[] = [__('Programaciones'), 'clipboard-document-list', route('maintenance-schedules.index'), request()->routeIs('maintenance-schedules.*')];
        $directory = [
            [__('Clientes'), 'building-office', route('clients.index'), request()->routeIs('clients.*')],
            [__('Plantilla técnica'), 'user-group', route('teams.index'), request()->routeIs('teams.index')],
        ];
    }

    $navigation = [
        __('Soporte') => $support,
        __('Equipos y mantenimiento') => $assets,
        __('Directorio') => $directory,
    ];
    $quickLinks = [$home, ...$support, ...$assets, ...$directory, [__('Settings'), 'cog-6-tooth', route('profile.edit')]];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-signal-canvas text-signal-ink dark:bg-signal-canvas"
    x-data="{ commandOpen: false, commandQuery: '', openCommand() { this.commandOpen = true; this.commandQuery = ''; this.$nextTick(() => this.$refs.commandInput?.focus()); }, closeCommand() { this.commandOpen = false; } }"
    @keydown.window.meta.k.prevent="openCommand()"
    @keydown.window.ctrl.k.prevent="openCommand()"
    @keydown.window.escape="closeCommand()">
    <a href="#main-content" class="sr-only fixed left-4 top-4 z-[70] rounded-lg bg-signal-accent px-4 py-2 text-sm font-semibold text-accent-foreground focus:not-sr-only focus:outline-hidden focus:ring-2 focus:ring-signal-ink">
        {{ __('Saltar al contenido') }}
    </a>
    <flux:sidebar sticky collapsible="mobile"
        class="border-e border-signal-border bg-signal-elevated dark:bg-signal-elevated data-flux-sidebar-on-mobile:data-flux-sidebar-collapsed-mobile:invisible">
        <flux:sidebar.header class="mb-3 border-b border-signal-border pb-5!">
            <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" aria-label="{{ __('Cerrar navegación') }}" />
        </flux:sidebar.header>

        <div class="px-1 pb-2 lg:hidden">
            <button type="button" @click="openCommand()" class="signal-focus flex w-full items-center justify-between gap-3 rounded-lg border border-signal-border bg-signal-canvas px-3 py-2 text-left text-xs text-signal-muted transition-colors hover:border-signal-accent/60 hover:text-signal-ink">
                <span class="flex items-center gap-2"><flux:icon name="magnifying-glass" size="xs" /> {{ __('Buscar o ejecutar') }}</span>
                <kbd class="rounded border border-signal-border px-1.5 py-0.5 font-mono text-[10px]">⌘K</kbd>
            </button>
        </div>

        <div class="px-1 pb-2">
            <livewire:notification-bell />
        </div>

        <flux:sidebar.nav class="gap-y-1">
            <flux:sidebar.item :icon="$home[1]" :href="$home[2]" :current="$home[3]" wire:navigate>
                {{ $home[0] }}
            </flux:sidebar.item>

            @foreach ($navigation as $heading => $items)
                @if ($items)
                    <flux:sidebar.group :heading="$heading" class="mt-2 grid">
                        @foreach ($items as $item)
                            <flux:sidebar.item :icon="$item[1]" :href="$item[2]" :current="$item[3]" wire:navigate>
                                {{ $item[0] }}
                                @isset($item[4])
                                    <flux:badge variant="light" color="zinc" class="ml-auto" size="sm">{{ $item[4] }}</flux:badge>
                                @endisset
                            </flux:sidebar.item>
                        @endforeach
                    </flux:sidebar.group>
                @endif
            @endforeach
        </flux:sidebar.nav>

        <flux:spacer />

        <x-desktop-user-menu class="hidden lg:block mb-4" />
    </flux:sidebar>


    <flux:header class="workspace-topbar hidden border-b border-signal-border bg-signal-surface lg:flex">
        <span class="truncate text-sm font-medium text-signal-ink">{{ $title ?? __('TechService') }}</span>
        <flux:spacer />
        <flux:button variant="ghost" size="sm" icon="magnifying-glass" @click="openCommand()">
            {{ __('Buscar o ejecutar') }}
        </flux:button>
    </flux:header>

    <!-- Mobile User Menu -->
    <flux:header class="border-b border-signal-border bg-signal-surface lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-3" inset="left" aria-label="{{ __('Abrir navegación') }}" />

        <x-app-logo href="{{ route('dashboard') }}" class="ms-2" wire:navigate />

        <flux:spacer />

        <flux:dropdown position="top" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

            <flux:menu class="border-signal-border bg-signal-elevated">
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <flux:avatar :name="auth()->user()->name" :initials="auth()->user()->initials()" />

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                        {{ __('Settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer" data-test="logout-button">
                        {{ __('Log Out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>

    {{ $slot }}

    <div x-cloak x-show="commandOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-start justify-center bg-signal-canvas/80 px-4 pt-[12vh] backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="command-title">
        <button type="button" class="absolute inset-0 cursor-default" aria-label="{{ __('Cerrar búsqueda') }}" @click="closeCommand()"></button>
        <div class="relative w-full max-w-xl overflow-hidden rounded-xl border border-signal-border bg-signal-elevated shadow-2xl" @click.stop>
            <div class="border-b border-signal-border p-4">
                <div class="flex items-center gap-3">
                    <flux:icon name="magnifying-glass" size="sm" class="text-signal-accent" />
                    <input x-ref="commandInput" x-model="commandQuery" type="search" id="command-title" autocomplete="off"
                        placeholder="{{ __('Buscar una acción o pantalla...') }}"
                        class="min-w-0 flex-1 border-0 bg-transparent text-sm text-signal-ink outline-hidden placeholder:text-signal-muted"
                        aria-label="{{ __('Buscar una acción o pantalla') }}" />
                    <kbd class="rounded border border-signal-border px-2 py-1 font-mono text-[10px] text-signal-muted">ESC</kbd>
                </div>
            </div>
            <nav class="max-h-[min(28rem,60vh)] overflow-y-auto p-2" aria-label="{{ __('Acciones rápidas') }}">
                @foreach ($quickLinks as $item)
                    <a x-show="@js($item[0]).toLocaleLowerCase().includes(commandQuery.trim().toLocaleLowerCase())"
                        href="{{ $item[2] }}" wire:navigate @click="closeCommand()"
                        class="signal-focus flex items-center gap-3 rounded-lg px-3 py-3 text-sm text-signal-ink hover:bg-signal-canvas">
                        <flux:icon :name="$item[1]" size="sm" class="text-signal-accent" /> {{ $item[0] }}
                    </a>
                @endforeach
            </nav>
            <div class="border-t border-signal-border px-4 py-3 text-xs text-signal-muted">{{ __('Usa ⌘K o Ctrl+K para abrir esta búsqueda desde cualquier pantalla.') }}</div>
        </div>
    </div>

    @fluxScripts
</body>

</html>
