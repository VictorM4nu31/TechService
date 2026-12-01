@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-2 text-left">
    <flux:heading size="xl" level="1" class="text-3xl! font-medium tracking-[-0.045em]">{{ $title }}</flux:heading>
    <flux:subheading class="text-signal-muted">{{ $description }}</flux:subheading>
</div>
