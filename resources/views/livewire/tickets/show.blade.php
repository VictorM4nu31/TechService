<?php

use App\Enums\TicketStatus;
use App\Models\User;
use App\Models\Ticket;
use App\Services\TicketService;
use function Livewire\Volt\{state, on, computed};

state(['ticket', 'newComment' => '', 'attachments' => []]);

$addComment = function (TicketService $ticketService) {
    $this->authorize('view', $this->ticket);

    $this->validate([
        'newComment' => ['required', 'string', 'min:3', 'max:5000'],
        'attachments' => ['nullable', 'array', 'max:5'],
        'attachments.*' => ['file', 'mimes:png,jpg,jpeg,pdf', 'max:10240'],
    ], [
        'newComment.required' => 'Escribe un comentario antes de publicar.',
        'newComment.min' => 'El comentario debe tener al menos :min caracteres.',
        'newComment.max' => 'El comentario no puede superar los :max caracteres.',
        'attachments.max' => 'Puedes adjuntar hasta :max archivos.',
        'attachments.*.mimes' => 'Los archivos adjuntos deben ser PNG, JPG o PDF.',
        'attachments.*.max' => 'Cada archivo adjunto no debe superar los 10MB.',
    ]);

    $ticketService->addComment($this->ticket, $this->newComment, $this->attachments);
    $this->newComment = '';
    $this->attachments = [];
    $this->ticket->refresh();
};

$removeAttachment = function (int $index) {
    unset($this->attachments[$index]);
    $this->attachments = array_values($this->attachments);
};

$updateStatus = function (string $statusValue, TicketService $ticketService) {
    abort_unless(auth()->user()->hasAnyRole(['Admin', 'Agente']), 403);

    $status = TicketStatus::tryFrom($statusValue);
    abort_unless($status !== null, 422);

    $ticketService->updateStatus($this->ticket, $status);
    $this->ticket->refresh();
};

$assignTo = function ($userId, TicketService $ticketService) {
    abort_unless(auth()->user()->hasAnyRole(['Admin', 'Agente']), 403);

    abort_unless(is_numeric($userId), 422);

    $ticketService->assignTicket($this->ticket, (int) $userId);
    $this->ticket->refresh();
};

$statuses = computed(fn () => TicketStatus::cases());
$agents = computed(fn () => User::role('Agente')->get());
$recentActivities = computed(fn () => $this->ticket->activities()->latest()->take(5)->get());

?>
<div>
    <div class="flex flex-col gap-8">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-sm text-signal-muted">
            <a href="{{ route('dashboard') }}" wire:navigate
                class="hover:text-signal-muted transition-colors">{{ __('Panel') }}</a>
            <span>/</span>
            <a href="{{ route('tickets.index') }}" wire:navigate
                class="hover:text-signal-muted transition-colors">{{ __('Tickets') }}</a>
            <span>/</span>
            <span class="text-signal-muted truncate max-w-xs">#{{ $ticket->id }} {{ $ticket->title }}</span>
        </nav>

        {{-- Header --}}
        <div class="workspace-heading">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-3">
                    <flux:heading size="xl" level="1" class="workspace-title min-w-0 text-[1.75rem]! sm:text-4xl!">#{{ $ticket->id }} - {{ $ticket->title }}</flux:heading>
                    <flux:badge :color="$ticket->status->color()" size="sm">
                        {{ $ticket->status->label() }}
                    </flux:badge>
                </div>
                <flux:subheading>
                    {{ __('Creado el') }} {{ $ticket->created_at->format('d/m/Y H:i') }} {{ __('por') }} <span
                        class="font-medium text-signal-ink">{{ $ticket->creator->name }}</span>
                </flux:subheading>
                <x-ticket-deadline :ticket="$ticket" class="mt-2 block text-sm" />
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @role('Admin|Agente')
                <flux:dropdown>
                    <flux:button variant="filled" icon="arrow-path" wire:loading.attr="disabled"
                        wire:target="updateStatus">{{ __('Cambiar Estado') }}</flux:button>
                    <flux:menu>
                        @foreach($this->statuses as $status)
                            <flux:menu.item wire:click="updateStatus('{{ $status->value }}')">{{ $status->label() }}
                            </flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                <flux:dropdown>
                    <flux:button variant="outline" icon="user-plus">{{ __('Asignar') }}</flux:button>
                    <flux:menu>
                        @foreach($this->agents as $agent)
                            <flux:menu.item wire:click="assignTo({{ $agent->id }})">{{ $agent->name }}</flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
                @endrole

                @can('update', $ticket)
                    <flux:button :href="route('tickets.edit', $ticket)" wire:navigate variant="ghost" icon="pencil-square">
                        {{ __('Editar') }}
                    </flux:button>
                @endcan
            </div>
        </div>

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
            {{-- Contenido Principal --}}
            <div class="lg:col-span-2 space-y-8">
                {{-- Descripción --}}
                <flux:card class="bg-signal-surface border-signal-border space-y-4">
                    <flux:heading size="lg">{{ __('Descripción') }}</flux:heading>
                    <flux:text class="wrap-anywhere text-signal-muted whitespace-pre-wrap leading-relaxed">
                        {{ $ticket->description }}
                    </flux:text>

                    @if($ticket->getMedia('attachments')->count() > 0)
                        <div class="pt-4 border-t border-signal-border">
                            <flux:heading size="sm" class="mb-3">{{ __('Archivos Adjuntos') }}</flux:heading>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                @foreach($ticket->getMedia('attachments') as $media)
                                    <a href="{{ route('tickets.attachments.show', [$ticket, $media]) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $media->file_name }}"
                                        class="group relative aspect-square rounded-lg bg-signal-elevated flex items-center justify-center overflow-hidden hover:ring-2 hover:ring-signal-accent transition-all">
                                        @if(in_array($media->mime_type, ['image/jpeg', 'image/png'], true))
                                            <img src="{{ route('tickets.attachments.show', [$ticket, $media]) }}"
                                                alt="" class="object-cover size-full opacity-80 group-hover:opacity-100 transition-opacity" />
                                        @else
                                            <flux:icon name="document" size="lg" class="text-signal-muted" />
                                            <span
                                                class="absolute bottom-0 inset-x-0 bg-black/60 p-1 text-white text-[10px] text-center truncate">{{ $media->file_name }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </flux:card>

                {{-- Comentarios --}}
                <div class="space-y-6">
                    <flux:heading size="lg" class="flex items-center gap-2">
                        {{ __('Comentarios') }}
                        <span
                            class="text-xs bg-signal-elevated px-2 py-0.5 rounded-full text-signal-muted">{{ $ticket->comments->count() }}</span>
                    </flux:heading>

                    <div class="space-y-4">
                        @foreach($ticket->comments as $comment)
                            <div class="flex gap-4">
                                <div
                                    class="size-10 rounded-full bg-signal-sage flex items-center justify-center text-signal-secondary font-bold shrink-0">
                                    {{ substr($comment->user->name, 0, 1) }}
                                </div>
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <flux:text class="font-bold text-signal-ink">{{ $comment->user->name }}
                                        </flux:text>
                                        <flux:text size="xs" class="text-signal-muted">
                                            {{ $comment->created_at->diffForHumans() }}
                                        </flux:text>
                                    </div>
                                    <flux:card class="bg-signal-elevated/50 border-signal-border">
                                        <flux:text class="wrap-anywhere text-signal-muted leading-relaxed">{{ $comment->content }}
                                        </flux:text>
                                        @foreach ($comment->getMedia('attachments') as $attachment)
                                            <flux:link class="mt-2 block wrap-anywhere" :href="route('tickets.attachments.show', [$ticket, $attachment])" target="_blank" rel="noopener noreferrer">
                                                {{ $attachment->file_name }}
                                            </flux:link>
                                        @endforeach
                                    </flux:card>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Nuevo Comentario --}}
                    <flux:card class="bg-signal-surface border-signal-border space-y-4">
                        @if ($errors->any())
                            <div
                                class="flex items-center gap-3 bg-signal-error/10 border border-signal-error/30 text-signal-error px-4 py-3 rounded-lg text-sm">
                                <flux:icon name="exclamation-triangle" size="sm" />
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <flux:textarea wire:model="newComment" x-data x-autosize
                            placeholder="{{ __('Escribe un comentario o actualización...') }}" rows="3" />

                        @if ($attachments)
                            <div class="flex flex-wrap gap-2">
                                @foreach ($attachments as $index => $attachment)
                                    <span
                                        class="inline-flex items-center gap-1.5 bg-signal-elevated border border-signal-border rounded-full pl-3 pr-1.5 py-1 text-xs text-signal-muted">
                                        <flux:icon name="document" size="xs" class="text-signal-muted" />
                                        <span class="max-w-40 truncate">{{ $attachment->getFilename() }}</span>
                                        <button type="button" wire:click="removeAttachment({{ $index }})"
                                            class="p-0.5 rounded-full text-signal-muted hover:text-signal-error transition-colors">
                                            <flux:icon name="x-mark" size="xs" />
                                        </button>
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="relative">
                                <flux:button variant="ghost" icon="paper-clip" size="sm"
                                    wire:loading.attr="disabled" wire:target="addComment">
                                    {{ __('Adjuntar') }}
                                </flux:button>
                                <input type="file" wire:model="attachments" multiple accept=".png,.jpg,.jpeg,.pdf" aria-label="{{ __('Adjuntar archivos al comentario') }}"
                                    class="absolute inset-0 opacity-0 cursor-pointer" />
                            </div>
                            <flux:button wire:click="addComment" wire:loading.attr="disabled" wire:target="addComment, attachments"
                                variant="primary" color="blue" size="sm" icon="paper-airplane">
                                <span wire:loading.remove
                                    wire:target="addComment">{{ __('Publicar Comentario') }}</span>
                                <span wire:loading wire:target="addComment" class="flex items-center gap-2">
                                    <flux:icon name="arrow-path" size="xs" class="animate-spin" />
                                    {{ __('Publicando...') }}
                                </span>
                            </flux:button>
                        </div>
                    </flux:card>
                </div>
            </div>

            {{-- Detalles Lateral --}}
            <div class="space-y-6">
                <flux:card class="bg-signal-surface border-signal-border" x-data="{ expanded: true }">
                    <flux:heading size="md"
                        class="border-b border-signal-border pb-4 cursor-pointer flex justify-between items-center select-none"
                        @click="expanded = !expanded">
                        {{ __('Detalles de la Solicitud') }}
                        <flux:icon name="chevron-down" size="xs" class="transition-transform duration-200"
                            x-bind:class="expanded ? 'rotate-180' : ''" />
                    </flux:heading>

                    <div class="space-y-4 pt-6" x-show="expanded" x-collapse>
                        <div>
                            <flux:text size="xs" class="text-signal-muted uppercase font-bold">{{ __('Responsable') }}
                            </flux:text>
                            <div class="flex items-center gap-2 mt-1">
                                @if($ticket->assignee)
                                    <div
                                        class="size-6 rounded-full bg-signal-sage flex items-center justify-center text-[10px] text-signal-secondary font-bold">
                                        {{ substr($ticket->assignee->name, 0, 1) }}
                                    </div>
                                    <flux:text class="font-medium">{{ $ticket->assignee->name }}</flux:text>
                                @else
                                    <flux:text class="text-signal-muted italic">{{ __('No asignado') }}</flux:text>
                                @endif
                            </div>
                        </div>

                        <div>
                            <flux:text size="xs" class="text-signal-muted uppercase font-bold">{{ __('Prioridad') }}
                            </flux:text>
                            <div class="mt-1">
                                <flux:badge :color="$ticket->priority->color()" variant="outline">
                                    {{ $ticket->priority->label() }}
                                </flux:badge>
                            </div>
                        </div>

                        <div>
                            <flux:text size="xs" class="text-signal-muted uppercase font-bold">{{ __('Señal operativa') }}</flux:text>
                            <div class="mt-1 flex flex-wrap gap-2">
                                <flux:badge :color="$ticket->impact?->color() ?? 'yellow'" variant="outline">{{ __('Impacto') }}: {{ $ticket->impact?->label() ?? __('Medio') }}</flux:badge>
                                <flux:badge :color="$ticket->urgency?->color() ?? 'yellow'" variant="outline">{{ __('Urgencia') }}: {{ $ticket->urgency?->label() ?? __('Media') }}</flux:badge>
                            </div>
                        </div>

                        <div>
                            <flux:text size="xs" class="text-signal-muted uppercase font-bold">{{ __('SLA') }}</flux:text>
                            <flux:text class="mt-1 font-medium {{ $ticket->sla_due_at && $ticket->sla_due_at->isPast() && $ticket->status->value !== 'Cerrado' ? 'text-signal-error' : 'text-signal-ink' }}">
                                {{ $ticket->sla_due_at?->format('d/m/Y H:i') ?? __('Sin SLA definido') }}
                            </flux:text>
                        </div>

                        <div>
                            <flux:text size="xs" class="text-signal-muted uppercase font-bold">{{ __('Categoría') }}
                            </flux:text>
                            <div class="flex items-center gap-2 mt-1">
                                <flux:icon :name="$ticket->category->icon()" size="xs" class="text-signal-muted" />
                                <flux:text>{{ $ticket->category->label() }}</flux:text>
                            </div>
                        </div>

                        <div>
                            <flux:text size="xs" class="text-signal-muted uppercase font-bold">
                                {{ __('Tipo de Mantenimiento') }}
                            </flux:text>
                            <div class="flex items-center gap-2 mt-1">
                                <flux:icon
                                    :name="match($ticket->maintenance_type){'Hardware'=>'cpu-chip','Software'=>'code-bracket','Red'=>'wifi','Seguridad'=>'lock-closed',default=>'wrench'}"
                                    size="xs" class="text-signal-muted" />
                                <flux:text>{{ $ticket->maintenance_type ?? __('No especificado') }}</flux:text>
                            </div>
                        </div>

                        <div>
                            <flux:text size="xs" class="text-signal-muted uppercase font-bold">{{ __('Equipo') }}
                            </flux:text>
                            <flux:text class="block mt-1 font-medium">
                                @if($ticket->equipment)
                                    {{ $ticket->equipment->name }}
                                    ({{ $ticket->equipment->serial_number ?? 'S/N' }})
                                @else
                                    {{ __('No especificado') }}
                                @endif
                            </flux:text>
                        </div>

                        <div>
                            <flux:text size="xs" class="text-signal-muted uppercase font-bold">{{ __('Ubicación') }}
                            </flux:text>
                            <flux:text class="block mt-1 font-medium">
                                {{ $ticket->location ?? __('No especificado') }}
                            </flux:text>
                        </div>
                    </div>
                </flux:card>

                {{-- Registro de Actividad Lateral --}}
                <flux:card class="bg-signal-surface border-signal-border" x-data="{ expanded: true }">
                    <flux:heading size="md"
                        class="border-b border-signal-border pb-4 cursor-pointer flex justify-between items-center select-none"
                        @click="expanded = !expanded">
                        {{ __('Historial Reciente') }}
                        <flux:icon name="chevron-down" size="xs" class="transition-transform duration-200"
                            x-bind:class="expanded ? 'rotate-180' : ''" />
                    </flux:heading>

                    <div x-show="expanded" x-collapse class="pt-6">
                        <div
                            class="space-y-4 relative before:absolute before:inset-0 before:ml-2.5 before:-translate-x-px before:h-full before:w-0.5 before:bg-signal-elevated">
                            @foreach($this->recentActivities as $activity)
                                <div class="relative flex items-start gap-4 pl-6">
                                    <div
                                        class="absolute left-0 size-5 rounded-full bg-signal-surface border-2 border-signal-border flex items-center justify-center z-10">
                                        <div class="size-2 rounded-full bg-signal-info"></div>
                                    </div>
                                    <div>
                                        <flux:text size="xs" class="text-signal-muted">
                                            <span class="font-bold text-signal-ink">{{ $activity->user->name }}</span>
                                            {{ $activity->description }}
                                        </flux:text>
                                        <flux:text size="xs" class="text-zinc-600 block mt-0.5">
                                            {{ $activity->created_at->diffForHumans() }}
                                        </flux:text>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </flux:card>
            </div>
        </div>
    </div>
</div>
