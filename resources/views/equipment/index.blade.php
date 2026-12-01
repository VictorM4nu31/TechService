<x-layouts::app :title="__('Mis Equipos')">
    <div class="workspace-page">
        <x-workspace-heading :title="__('Inventario de Equipos')" :description="__('Gestiona los equipos registrados para tus tickets de soporte.')">
            <flux:button icon="plus" variant="primary" :href="route('equipment.create')" wire:navigate>
                {{ __('Nuevo Equipo') }}
            </flux:button>
        </x-workspace-heading>

        @if (session('status'))
            <div
                class="flex items-center gap-3 bg-signal-success/10 border border-signal-success/30 text-signal-success px-4 py-3 rounded-lg text-sm">
                <flux:icon name="check-circle" size="sm" />
                {{ session('status') }}
            </div>
        @endif

        <flux:card class="signal-panel overflow-x-auto p-0">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Nombre') }}</flux:table.column>
                    <flux:table.column>{{ __('Tipo') }}</flux:table.column>
                    <flux:table.column>{{ __('Marca / Modelo') }}</flux:table.column>
                    <flux:table.column>{{ __('N° de Serie') }}</flux:table.column>
                    @role('Admin')
                    <flux:table.column>{{ __('Propietario') }}</flux:table.column>
                    @endrole
                    <flux:table.column>{{ __('Tickets') }}</flux:table.column>
                    <flux:table.column>{{ __('Acciones') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($equipment as $item)
                        <flux:table.row :key="$item->id">
                            <flux:table.cell class="font-medium">
                                <flux:link :href="route('equipment.show', $item)" wire:navigate>
                                    {{ $item->name }}
                                </flux:link>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge variant="outline" size="sm">{{ $item->type }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="text-signal-muted">
                                {{ $item->brand ?? '—' }} {{ $item->model ? '/ ' . $item->model : '' }}
                            </flux:table.cell>
                            <flux:table.cell class="text-signal-muted font-mono text-xs">
                                {{ $item->serial_number ?? '—' }}
                            </flux:table.cell>
                            @role('Admin')
                            <flux:table.cell class="text-signal-muted">
                                {{ $item->owner->name ?? '—' }}
                            </flux:table.cell>
                            @endrole
                            <flux:table.cell>
                                <flux:badge color="blue" size="sm">{{ $item->tickets_count }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center gap-2">
                                    @can('update', $item)
                                        <flux:button size="sm" variant="ghost" icon="pencil-square"
                                            :href="route('equipment.edit', $item)" wire:navigate x-data
                                            x-tooltip="'{{ __('Editar') }}'" />
                                    @endcan
                                    @can('delete', $item)
                                        <form method="POST" action="{{ route('equipment.destroy', $item) }}"
                                            onsubmit="return confirm('{{ __('¿Eliminar este equipo?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <flux:button size="sm" variant="ghost" icon="trash" type="submit"
                                                class="text-signal-error hover:text-signal-error/80" x-data
                                                x-tooltip="'{{ __('Eliminar') }}'" />
                                        </form>
                                    @endcan
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="text-center py-12">
                                <div class="flex flex-col items-center gap-3 text-signal-muted">
                                    <flux:icon name="cpu-chip" size="lg" />
                                    <flux:text>{{ __('No hay equipos registrados.') }}</flux:text>
                                    <flux:button size="sm" variant="primary" :href="route('equipment.create')"
                                        wire:navigate>
                                        {{ __('Registrar el primero') }}
                                    </flux:button>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>

        @if($equipment->hasPages())
            <div class="mt-2">{{ $equipment->links() }}</div>
        @endif
    </div>
</x-layouts::app>