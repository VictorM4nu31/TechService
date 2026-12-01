@props([
    'status',
])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm text-signal-success']) }}>
        {{ $status }}
    </div>
@endif
