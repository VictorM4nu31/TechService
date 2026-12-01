<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-svh bg-signal-canvas text-signal-ink antialiased">
        <main class="mx-auto grid min-h-svh grid-cols-1 w-full max-w-6xl content-center gap-6 px-4 py-10 sm:px-8 lg:grid-cols-[0.9fr_1fr] lg:items-stretch">
            <div class="flex flex-col justify-between gap-12 rounded-2xl border border-signal-border bg-signal-surface p-5 sm:p-8 lg:signal-brand-panel lg:p-10">
                <x-app-logo href="{{ route('home') }}" wire:navigate />
                <p class="hidden max-w-xs text-4xl font-medium leading-[1.02] tracking-[-0.055em] xl:text-5xl text-signal-ink lg:block">
                    {{ __('Soporte técnico para tu empresa') }}
                </p>
            </div>
            <div class="signal-panel flex min-w-0 items-center justify-center p-5 sm:p-10">
                <div class="w-full max-w-sm">
                    {{ $slot }}
                </div>
            </div>
        </main>
        @fluxScripts
    </body>
</html>
