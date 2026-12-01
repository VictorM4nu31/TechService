<x-layouts::app :title="__('Tickets')">
    @php
        $filtersActive = collect($filters)->contains(fn (string $value) => filled($value));
        $listTitle = match (true) {
            filled($filters['search']) => __('Resultados para :search', ['search' => $filters['search']]),
            $filters['focus'] === 'overdue' => __('Tickets con SLA vencido'),
            $filters['focus'] === 'unassigned' => __('Tickets sin responsable'),
            $filtersActive => __('Tickets Filtrados'),
            default => __('Todos los Tickets'),
        };
    @endphp

    <div class="workspace-page">
        <x-workspace-heading :title="$listTitle" :description="trans_choice('{1} :count ticket encontrado|[0,*] :count tickets encontrados', $tickets->total())">
            <flux:button icon="plus" variant="primary" :href="route('tickets.create')" wire:navigate>
                {{ __('Reportar incidencia') }}
            </flux:button>
        </x-workspace-heading>

        <nav class="workspace-views" aria-label="{{ __('Vistas de tickets') }}">
            @foreach (['' => __('Todos'), 'overdue' => __('SLA vencido'), 'unassigned' => __('Sin responsable')] as $focus => $label)
                <a href="{{ route('tickets.index', array_filter([...$filters, 'focus' => $focus], fn ($value) => filled($value))) }}"
                    @if ($filters['focus'] === $focus) aria-current="page" @endif wire:navigate>{{ $label }}</a>
            @endforeach
        </nav>

        <flux:card class="signal-panel p-4 sm:p-5">
            <form method="GET" action="{{ route('tickets.index') }}"
                class="flex flex-col gap-3 md:flex-row md:items-end">
                @if ($filters['focus'])
                    <input type="hidden" name="focus" value="{{ $filters['focus'] }}">
                @endif
                <flux:input name="search" :label="__('Buscar en la cola')" icon="magnifying-glass"
                    placeholder="{{ __('Título, equipo, serie, ubicación o #ID...') }}" :value="$filters['search']" class="min-w-0 flex-1" />
                <flux:select name="status" :label="__('Estado')">
                    <option value="">{{ __('Todos') }}</option>
                    @foreach (\App\Enums\TicketStatus::cases() as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($filters['status'] === $statusOption->value)>
                            {{ $statusOption->label() }}
                        </option>
                    @endforeach
                </flux:select>
                <flux:select name="category" :label="__('Categoría')">
                    <option value="">{{ __('Todas') }}</option>
                    @foreach (\App\Enums\TicketCategory::cases() as $categoryOption)
                        <option value="{{ $categoryOption->value }}" @selected($filters['category'] === $categoryOption->value)>
                            {{ $categoryOption->label() }}
                        </option>
                    @endforeach
                </flux:select>
                <flux:button variant="outline" type="submit" icon="funnel">{{ __('Aplicar') }}</flux:button>
                @if ($filtersActive)
                    <flux:button :href="route('tickets.index')" variant="ghost" icon="x-mark"
                        wire:navigate>{{ __('Limpiar') }}</flux:button>
                @endif
            </form>
        </flux:card>

        @if ($savedViews->isNotEmpty() || $filtersActive)
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                @if ($savedViews->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-signal-muted">{{ __('Vistas guardadas') }}</span>
                    @foreach($savedViews as $savedView)
                        <a href="{{ route('tickets.index', $savedView->filters) }}" wire:navigate class="signal-focus rounded-full border border-signal-border px-3 py-1.5 text-xs text-signal-muted hover:border-signal-accent/60 hover:text-signal-ink">{{ $savedView->name }}</a>
                    @endforeach
                </div>
                @endif
                @if($filtersActive)
                    <form method="POST" action="{{ route('ticket-views.store') }}" class="flex items-center gap-2">
                        @csrf
                        <input type="hidden" name="filters[search]" value="{{ $filters['search'] }}">
                        <input type="hidden" name="filters[status]" value="{{ $filters['status'] }}">
                        <input type="hidden" name="filters[category]" value="{{ $filters['category'] }}">
                        <input type="hidden" name="filters[focus]" value="{{ $filters['focus'] }}">
                        <label for="saved-view-name" class="sr-only">{{ __('Nombre de la vista') }}</label>
                        <input id="saved-view-name" name="name" required maxlength="80" placeholder="{{ __('Nombre de la vista') }}" class="signal-focus w-44 max-w-full rounded-lg border border-signal-border bg-signal-surface px-3 py-2 text-xs text-signal-ink outline-hidden focus:border-signal-accent">
                        <flux:button type="submit" size="sm" variant="ghost" icon="bookmark">{{ __('Guardar') }}</flux:button>
                    </form>
                @endif
            </div>
        @endif

        @if (session('status'))
            <div
                class="flex items-center gap-3 rounded-lg border border-signal-success/30 bg-signal-success/10 px-4 py-3 text-sm text-signal-success">
                <flux:icon name="check-circle" size="sm" />
                {{ session('status') }}
            </div>
        @endif

        <p class="text-sm text-signal-muted">
            {{ $filters['focus'] === 'overdue' ? __('Vencimientos más antiguos primero') : __('Tickets más recientes primero') }}
        </p>

        <div class="signal-panel divide-y divide-signal-border overflow-hidden lg:hidden">
            @forelse ($tickets as $ticket)
                <a href="{{ route('tickets.show', $ticket) }}" wire:navigate class="signal-focus block p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 text-xs text-signal-muted">
                                <span class="font-mono">#{{ $ticket->id }}</span>
                                <flux:badge :color="$ticket->status->color()" size="sm">{{ $ticket->status->label() }}</flux:badge>
                            </div>
                            <flux:heading size="sm" class="mt-2 truncate text-signal-ink">{{ $ticket->title }}</flux:heading>
                        </div>
                        <flux:badge :color="$ticket->priority->color()" size="sm" variant="outline">{{ $ticket->priority->label() }}</flux:badge>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-signal-muted">
                        <span>{{ $ticket->category->label() }}</span>
                        <span>{{ __('Impacto') }}: {{ $ticket->impact?->label() ?? __('Medio') }}</span>
                        <span>{{ $ticket->equipment?->name ?? __('Sin equipo') }}</span>
                        <x-ticket-deadline :ticket="$ticket" />
                    </div>
                </a>
            @empty
                <div class="p-8 text-center text-sm text-signal-muted">{{ __('No hay tickets que coincidan con los criterios.') }}</div>
            @endforelse
        </div>

        <flux:card class="signal-panel hidden overflow-hidden p-0 lg:block">
            <div class="overflow-x-auto">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Ticket') }}</flux:table.column>
                    <flux:table.column>{{ __('Vencimiento') }}</flux:table.column>
                    <flux:table.column>{{ __('Estado') }}</flux:table.column>
                    <flux:table.column>{{ __('Prioridad') }}</flux:table.column>
                    <flux:table.column>{{ __('Responsable') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($tickets as $ticket)
                        <flux:table.row :key="$ticket->id" class="transition-colors hover:bg-signal-elevated/50">
                            <flux:table.cell class="w-[36%] whitespace-normal!">
                                <flux:link :href="route('tickets.show', $ticket)" wire:navigate class="wrap-anywhere font-semibold">
                                    {{ $ticket->title }}
                                </flux:link>
                                <span class="mt-1 block text-xs text-signal-muted">
                                    <span class="font-mono">#{{ $ticket->id }}</span> · {{ $ticket->category->label() }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <x-ticket-deadline :ticket="$ticket" class="block text-sm" />
                                <span class="mt-1 block text-xs text-signal-muted">
                                    {{ __('Creado') }} · {{ $ticket->created_at->format('d/m/Y') }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$ticket->status->color()" size="sm">{{ $ticket->status->label() }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" variant="outline">{{ $ticket->priority->label() }}</flux:badge>
                                <span class="mt-1 block text-xs text-signal-muted">{{ __('Impacto') }} · {{ $ticket->impact?->label() ?? __('Medio') }}</span>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-normal!">
                                <span class="block wrap-anywhere">{{ $ticket->assignee?->name ?? __('Sin responsable') }}</span>
                                <span class="mt-1 block wrap-anywhere text-xs text-signal-muted">
                                    {{ __('Reportó :name', ['name' => $ticket->creator->name]) }}
                                </span>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="text-center py-8 text-signal-muted">
                                {{ __('No hay tickets que coincidan con los criterios.') }}
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
            </div>
        </flux:card>

        @if($tickets->hasPages())
            <div class="mt-2">{{ $tickets->links() }}</div>
        @endif
    </div>
</x-layouts::app>
