<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-signal-canvas text-signal-ink antialiased">
        <div class="grid min-h-svh flex-col items-center justify-center px-8 sm:px-0 lg:max-w-none lg:grid-cols-2 lg:px-0">
            <div class="signal-brand-panel hidden min-h-svh flex-col justify-between border-e border-signal-border p-10 lg:flex">
                <x-app-logo href="{{ route('home') }}" wire:navigate />
                <p class="max-w-sm text-5xl font-medium leading-[1.02] tracking-[-0.055em]">
                    {{ __('Soporte técnico para tu empresa') }}
                </p>
            </div>
            <div class="w-full lg:p-8">
                <div class="mx-auto flex w-full max-w-sm flex-col justify-center gap-6">
                    <x-app-logo href="{{ route('home') }}" class="lg:hidden" wire:navigate />
                    {{ $slot }}
                </div>
            </div>
        </div>
        @fluxScripts
    </body>
</html>
