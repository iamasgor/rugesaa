@props(['title' => null, 'active' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="motion-safe:scroll-smooth lg:scroll-pt-28">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ? $title.' — ' : '' }}RUGESAA</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon-32x32.png" type="image/png" sizes="32x32">
        <link rel="icon" href="/favicon-512x512.png" type="image/png" sizes="512x512">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-paper font-sans text-ink antialiased">
        <x-site.header :active="$active" />

        @if (session('status') || session('error'))
            <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-6 sm:px-8">
                @if (session('status'))
                    <p role="status" class="rounded-sm border border-forest bg-paper-dim px-5 py-4 text-[15px] font-semibold text-forest">{{ session('status') }}</p>
                @endif
                @if (session('error'))
                    <p role="alert" class="rounded-sm border border-amber-deep bg-card px-5 py-4 text-[15px] font-semibold text-amber-deep">{{ session('error') }}</p>
                @endif
            </div>
        @endif

        <main>
            {{ $slot }}
        </main>

        <x-site.footer />

        <a href="#top" aria-label="Back to top" title="Back to top" data-scroll-top class="invisible fixed right-4 bottom-4 z-40 flex size-12 translate-y-3 items-center justify-center rounded-full bg-forest text-paper no-underline opacity-0 shadow-lg transition-all duration-200 hover:bg-amber hover:text-ink data-[visible]:visible data-[visible]:translate-y-0 data-[visible]:opacity-100 sm:right-6 sm:bottom-6">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"></path></svg>
        </a>
    </body>
</html>
