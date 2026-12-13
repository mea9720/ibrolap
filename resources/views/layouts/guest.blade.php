<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#091322">
    <title>{{ config('app.name', 'Ibrolap') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="guest-shell min-h-screen font-sans antialiased">
    <main class="mx-auto flex min-h-screen max-w-7xl items-center justify-center px-4 py-10 sm:px-6">
        <div class="guest-panel w-full max-w-md" data-reveal>
            <a href="{{ route('home') }}" class="guest-brand mx-auto mb-7 flex w-fit items-center gap-3" aria-label="{{ __('store.nav_home') }}">
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br from-cyan-500 to-blue-700 text-lg font-extrabold text-white shadow-lg">{{ app()->getLocale() === 'tr' ? 'I' : 'إ' }}</span>
                <span class="text-lg font-extrabold text-white">{{ config('app.name', 'إبرولاب') }}</span>
            </a>
            <div class="guest-card rounded-3xl border border-white/50 bg-white p-6 shadow-2xl shadow-slate-950/20 sm:p-8">{{ $slot }}</div>
            <div class="mt-5 flex justify-center">
                <x-language-switcher variant="dark" />
            </div>
            <p class="mt-4 text-center text-xs font-medium text-slate-300">© {{ now()->year }} {{ config('app.name', 'Ibrolap') }}</p>
        </div>
    </main>
</body>
</html>
