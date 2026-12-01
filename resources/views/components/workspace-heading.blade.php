@props(['title', 'description' => null])

<header {{ $attributes->class('workspace-heading') }}>
    <div class="min-w-0">
        <flux:heading level="1" size="xl" class="workspace-title text-[1.75rem]! sm:text-4xl!">{{ $title }}</flux:heading>
        @if (filled($description))
            <flux:subheading class="mt-2 max-w-2xl text-signal-muted">{{ $description }}</flux:subheading>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="workspace-heading-actions">{{ $slot }}</div>
    @endif
</header>
