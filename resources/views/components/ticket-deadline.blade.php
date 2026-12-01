@props(['ticket'])

@php
    $deadline = $ticket->sla_due_at ?? $ticket->due_date;
    $overdue = $ticket->status !== \App\Enums\TicketStatus::Cerrado && $deadline?->isPast();
@endphp

@if ($deadline)
    <time datetime="{{ $deadline->toIso8601String() }}" title="{{ $deadline->diffForHumans() }}"
        {{ $attributes->class(['font-medium text-signal-error' => $overdue, 'text-signal-muted' => ! $overdue]) }}>
        {{ $overdue ? __('Vencido') : __('Vencimiento') }} · {{ $deadline->format('d/m/Y H:i') }}
    </time>
@else
    <span {{ $attributes->class('text-signal-muted') }}>{{ __('Sin vencimiento') }}</span>
@endif
