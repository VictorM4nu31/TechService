<div class="mx-auto grid max-w-5xl gap-5 md:grid-cols-[15rem_minmax(0,1fr)] md:items-start">
    <aside class="signal-panel p-2">
        <flux:navlist aria-label="{{ __('Settings') }}">
            <flux:navlist.item icon="user" :href="route('profile.edit')" :current="request()->routeIs('profile.edit')" wire:navigate>{{ __('Profile') }}</flux:navlist.item>
            <flux:navlist.item icon="key" :href="route('user-password.edit')" :current="request()->routeIs('user-password.edit')" wire:navigate>{{ __('Password') }}</flux:navlist.item>
            <flux:navlist.item icon="swatch" :href="route('appearance.edit')" :current="request()->routeIs('appearance.edit')" wire:navigate>{{ __('Appearance') }}</flux:navlist.item>
            @if (Laravel\Fortify\Features::canManageTwoFactorAuthentication())
                <flux:navlist.item icon="shield-check" :href="route('two-factor.show')" :current="request()->routeIs('two-factor.show')" wire:navigate>{{ __('Two-Factor Auth') }}</flux:navlist.item>
            @endif
        </flux:navlist>
    </aside>

    <div class="signal-panel min-w-0 p-5 sm:p-8">
        <flux:heading size="lg" level="2">{{ $heading }}</flux:heading>
        <flux:subheading class="mt-1 text-signal-muted">{{ $subheading }}</flux:subheading>

        <div class="mt-6 w-full max-w-lg">
            {{ $slot }}
        </div>
    </div>
</div>
