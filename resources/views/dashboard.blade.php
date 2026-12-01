<x-layouts::app :title="__('Panel de Control')">
    <div class="workspace-page">
        <x-workspace-heading :title="__('Qué necesita atención')" :description="__('Revisa los vencimientos, abre un ticket o registra una incidencia.')">
            <flux:button variant="primary" icon="plus" :href="route('tickets.create')" wire:navigate>
                {{ __('Reportar incidencia') }}
            </flux:button>
        </x-workspace-heading>

        <div class="grid items-start gap-7 xl:grid-rows-[auto_1fr] xl:grid-cols-[minmax(0,1fr)_minmax(17rem,0.4fr)]">
            <section class="workspace-summary xl:col-start-2 xl:row-start-1" aria-labelledby="summary-heading">
                <h2 id="summary-heading" class="px-5 pb-3 pt-5 text-lg font-semibold">{{ __('Estado de la cola') }}</h2>
                @foreach ([
                    [__('SLA vencido'), $stats['overdue'], ['focus' => 'overdue'], 'clock', $stats['overdue'] > 0],
                    [__('Sin responsable'), $stats['unassigned'], ['focus' => 'unassigned'], 'user', false],
                    [__('Tickets abiertos'), $stats['open'], ['status' => 'Abierto'], 'inbox', false],
                    [__('En progreso'), $stats['in_progress'], ['status' => 'En Progreso'], 'arrow-path', false],
                    [__('Tickets resueltos'), $stats['resolved'], ['status' => 'Cerrado'], 'check-circle', false],
                ] as [$label, $count, $filters, $icon, $attention])
                    <a href="{{ route('tickets.index', $filters) }}" wire:navigate @class(['workspace-summary-row', 'workspace-summary-alert' => $attention])>
                        <flux:icon :name="$icon" size="sm" class="shrink-0" />
                        <span>{{ $label }}</span>
                        <strong class="font-mono tabular-nums">{{ $count }}</strong>
                        <flux:icon.arrow-up-right variant="micro" />
                    </a>
                @endforeach
            </section>

            <section class="signal-panel overflow-hidden xl:col-start-1 xl:row-start-1 xl:row-span-2" aria-labelledby="next-actions-heading">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-signal-border px-5 py-4 sm:px-6">
                    <div>
                        <flux:heading id="next-actions-heading" level="2" size="lg">{{ __('Próximas acciones') }}</flux:heading>
                        <flux:text size="sm" class="mt-1">{{ __('Vencimientos más cercanos primero') }}</flux:text>
                    </div>
                    <flux:button variant="ghost" size="sm" icon:trailing="arrow-right" :href="route('tickets.index')" wire:navigate>
                        {{ __('Ver todos los tickets') }}
                    </flux:button>
                </div>
                <ul class="divide-y divide-signal-border">
                    @forelse ($nextActions as $ticket)
                        <li>
                            <a href="{{ route('tickets.show', $ticket) }}" wire:navigate
                                class="workspace-row grid gap-x-5 gap-y-2 px-5 py-4 sm:px-6 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-signal-muted">
                                        <span class="font-mono">#{{ $ticket->id }}</span>
                                        <span>{{ $ticket->category->label() }}</span>
                                        <flux:badge :color="$ticket->status->color()" size="sm">{{ $ticket->status->label() }}</flux:badge>
                                    </div>
                                    <p class="mt-1.5 wrap-anywhere font-semibold leading-snug">{{ $ticket->title }}</p>
                                    <p class="mt-1 break-words text-sm text-signal-muted">
                                        {{ $ticket->equipment?->name ?? __('Sin equipo') }} · {{ $ticket->assignee?->name ?? __('Sin responsable') }}
                                    </p>
                                </div>
                                <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1 text-sm md:flex-col md:items-end">
                                    <x-ticket-deadline :ticket="$ticket" />
                                    <span class="text-xs text-signal-muted">{{ __('Prioridad :level', ['level' => $ticket->priority->label()]) }}</span>
                                </div>
                            </a>
                        </li>
                    @empty
                        <li class="px-6 py-10">
                            <flux:heading level="3">{{ __('No hay acciones pendientes') }}</flux:heading>
                            <flux:text class="mt-2">{{ __('Los tickets abiertos aparecerán aquí cuando se registren.') }}</flux:text>
                        </li>
                    @endforelse
                </ul>
            </section>

            <section class="xl:col-start-2 xl:row-start-2" aria-labelledby="activity-heading">
                <flux:heading id="activity-heading" level="2" size="lg" class="border-b border-signal-border pb-3">{{ __('Actividad reciente') }}</flux:heading>
                <ul class="divide-y divide-signal-border">
                    @forelse ($activities->take(5) as $activity)
                        <li class="py-3">
                            <p class="text-sm leading-snug"><strong>{{ $activity->user->name }}</strong> {{ $activity->description }}</p>
                            @if ($activity->ticket)
                                <flux:link :href="route('tickets.show', $activity->ticket)" wire:navigate class="mt-1 block wrap-anywhere text-sm">{{ $activity->ticket->title }}</flux:link>
                            @endif
                            <p class="mt-1 text-xs text-signal-muted">{{ $activity->created_at->diffForHumans() }}</p>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-signal-muted">{{ __('No hay actividad reciente.') }}</li>
                    @endforelse
                </ul>
            </section>

        </div>
    </div>
</x-layouts::app>
