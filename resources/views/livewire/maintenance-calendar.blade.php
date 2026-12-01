<div class="workspace-page">
    <x-workspace-heading :title="$monthName.' '.$year" :description="__('Calendario de Órdenes de Trabajo y Mantenimientos')">
        <div class="flex items-center gap-2">
            <flux:button icon="chevron-left" variant="ghost" wire:click="previousMonth" aria-label="{{ __('Mes anterior') }}" />
            <flux:button variant="outline" wire:click="goToToday">{{ __('Hoy') }}</flux:button>
            <flux:button icon="chevron-right" variant="ghost" wire:click="nextMonth" aria-label="{{ __('Mes siguiente') }}" />
        </div>
    </x-workspace-heading>

    <div class="signal-panel hidden overflow-hidden md:block">
        {{-- Days of week header --}}
        <div class="grid grid-cols-7 border-b border-signal-border bg-signal-elevated/30">
            @foreach(['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'] as $dayName)
                <div class="py-2 text-center text-xs font-bold text-signal-muted uppercase">
                    {{ $dayName }}
                </div>
            @endforeach
        </div>

        {{-- Calendar Grid --}}
        <div class="grid grid-cols-7 auto-rows-[120px]">
            @foreach($daysInMonth as $day)
                <div class="border-r border-b border-signal-border p-2 {{ $day ? '' : 'bg-signal-canvas/20' }}">
                    @if($day)
                        <div class="flex items-center justify-between mb-1">
                            <span
                                class="text-sm font-medium {{ $day == now()->day && $month == now()->month && $year == now()->year ? 'bg-signal-accent text-accent-foreground w-6 h-6 rounded-full flex items-center justify-center' : 'text-signal-muted' }}">
                                {{ $day }}
                            </span>
                        </div>

                        <div class="space-y-1 overflow-y-auto max-h-[85px] no-scrollbar">
                            @if(isset($events[$day]))
                                @foreach($events[$day] as $event)
                                        <a href="{{ $event['kind'] === 'schedule' ? route('maintenance-schedules.edit', $event['id']) : route('tickets.show', $event['id']) }}" wire:navigate class="block truncate rounded border px-1.5 py-0.5 text-[10px] transition-colors hover:bg-signal-elevated
                                                                  {{ match ($event['category'] ?? '') {
                                         'Preventivo' => 'bg-signal-success/10 text-signal-success border-signal-success/20',
                                         'Emergencia' => 'bg-signal-error/10 text-signal-error border-signal-error/20',
                                         default => 'bg-signal-info/10 text-signal-info border-signal-info/20'
                                     } }}">
                                            {{ $event['kind'] === 'schedule' ? '[P] ' : '' }}{{ $event['title'] }}
                                        </a>
                                @endforeach
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <section class="signal-panel divide-y divide-signal-border md:hidden" aria-label="{{ __('Agenda del mes') }}">
        @forelse (collect($events)->sortKeys() as $day => $dayEvents)
            <div class="grid grid-cols-[3rem_minmax(0,1fr)] gap-3 px-4 py-3">
                <time datetime="{{ sprintf('%04d-%02d-%02d', $year, $month, $day) }}" class="mt-2 font-mono text-sm font-semibold">{{ $day }}</time>
                <ul class="min-w-0">
                    @foreach ($dayEvents as $event)
                        <li>
                            <a href="{{ $event['kind'] === 'schedule' ? route('maintenance-schedules.edit', $event['id']) : route('tickets.show', $event['id']) }}"
                                wire:navigate class="workspace-row flex min-h-11 items-center justify-between gap-2 rounded-md px-2 py-2">
                                <span class="min-w-0 wrap-anywhere text-sm font-medium">
                                    {{ $event['title'] }}
                                    <span class="block text-xs font-normal text-signal-muted">{{ $event['category'] ?? __('Mantenimiento') }}</span>
                                </span>
                                <flux:icon.chevron-right variant="micro" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="p-5 text-sm text-signal-muted">{{ __('No hay tickets ni mantenimientos programados para este mes.') }}</p>
        @endforelse
    </section>

    <div class="hidden flex-wrap gap-4 text-xs md:flex">
        <div class="flex items-center gap-1.5 text-signal-muted">
            <span class="w-2.5 h-2.5 rounded bg-signal-success/20 border border-signal-success/30"></span>
            {{ __('Preventivo') }}
        </div>
        <div class="flex items-center gap-1.5 text-signal-muted">
            <span class="w-2.5 h-2.5 rounded bg-signal-error/20 border border-signal-error/30"></span>
            {{ __('Emergencia') }}
        </div>
        <div class="flex items-center gap-1.5 text-signal-muted">
            <span class="w-2.5 h-2.5 rounded bg-signal-info/20 border border-signal-info/30"></span>
            {{ __('Otros') }}
        </div>
    </div>
</div>
