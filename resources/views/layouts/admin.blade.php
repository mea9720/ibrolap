<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#091322">
    <title>@yield('title', __('admin.title')) · {{ config('app.name', 'Ibrolap') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-shell min-h-screen text-slate-800 antialiased">
    <div id="scroll-progress" aria-hidden="true"></div>
    <a href="#main-content" class="visually-hidden focus:fixed focus:start-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-3 focus:text-sm focus:font-bold focus:text-slate-950 focus:shadow-xl">{{ __('store.skip_to_content') }}</a>

    <div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false" class="flex min-h-screen flex-col lg:flex-row">
        {{-- Mobile Top Bar (< lg) --}}
        <header class="admin-header sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-white/10 px-4 py-3 text-white lg:hidden">
            <a href="{{ route('admin.dashboard') }}" class="admin-brand">
                <span class="admin-brand-icon">{{ app()->getLocale() === 'tr' ? 'I' : 'إ' }}</span>
                <span>{{ config('app.name', 'إبرولاب') }}<small class="mt-0.5 block text-[11px] font-semibold text-slate-300">{{ __('admin.title') }}</small></span>
            </a>

            <div class="flex items-center gap-2">
                <x-language-switcher variant="dark" />
                <button type="button" @click="sidebarOpen = !sidebarOpen" :aria-expanded="sidebarOpen.toString()" aria-controls="admin-sidebar" aria-label="{{ __('admin.title') }}" class="grid h-11 w-11 place-items-center rounded-xl border border-white/15 text-white transition hover:bg-white/10">
                    <svg x-show="!sidebarOpen" viewBox="0 0 24 24" fill="none" aria-hidden="true" class="h-5 w-5"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <svg x-show="sidebarOpen" x-cloak viewBox="0 0 24 24" fill="none" aria-hidden="true" class="h-5 w-5"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </button>
            </div>
        </header>

        {{-- Mobile Backdrop --}}
        <div x-show="sidebarOpen" x-cloak x-transition.opacity.duration.200ms @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>

        {{-- Sidebar: Right in Arabic (RTL), Left in Turkish (LTR) --}}
        <aside id="admin-sidebar" :class="{ 'is-open': sidebarOpen }" class="admin-sidebar flex flex-col justify-between">
            <div class="flex min-h-0 flex-1 flex-col">
                {{-- Brand Header --}}
                <div class="flex items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
                    <a href="{{ route('admin.dashboard') }}" class="admin-brand">
                        <span class="admin-brand-icon">{{ app()->getLocale() === 'tr' ? 'I' : 'إ' }}</span>
                        <span>{{ config('app.name', 'إبرولاب') }}<small class="mt-0.5 block text-[11px] font-semibold text-slate-300">{{ __('admin.title') }}</small></span>
                    </a>
                    <button type="button" @click="sidebarOpen = false" aria-label="{{ __('admin.cancel') }}" class="grid h-9 w-9 place-items-center rounded-lg border border-white/15 text-slate-300 transition hover:bg-white/10 hover:text-white lg:hidden">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" class="h-4 w-4"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </button>
                </div>

                {{-- Navigation Links --}}
                <nav class="flex-1 space-y-1 overflow-y-auto px-3.5 py-4" aria-label="{{ __('admin.title') }}">
                    <a class="admin-sidebar-link" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif href="{{ route('admin.dashboard') }}">
                        <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M3 13h8V3H3v10Zm0 8h8v-6H3v6Zm10 0h8V11h-8v10Zm0-18v6h8V3h-8Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                        <span>{{ __('admin.nav.dashboard') }}</span>
                    </a>

                    <a class="admin-sidebar-link" @if(request()->routeIs('admin.products.*')) aria-current="page" @endif href="{{ route('admin.products.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v9H4V6Zm-2 11h20v1a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-1Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                        <span>{{ __('admin.nav.products') }}</span>
                    </a>

                    @can('viewAny', App\Models\Supplier::class)
                        <a class="admin-sidebar-link" @if(request()->routeIs('admin.suppliers.*')) aria-current="page" @endif href="{{ route('admin.suppliers.index') }}">
                            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M3 7h11v10H3V7Zm11 3h4l3 3v4h-7v-7ZM7 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm10 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                            <span>{{ __('admin.nav.suppliers') }}</span>
                        </a>
                    @endcan

                    @can('viewAny', App\Models\Offer::class)
                        <a class="admin-sidebar-link" @if(request()->routeIs('admin.offers.*')) aria-current="page" @endif href="{{ route('admin.offers.index') }}">
                            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V4h9l8.6 8.6a2 2 0 0 1 0 .8ZM7.5 8.5h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span>{{ __('admin.nav.offers') }}</span>
                        </a>
                    @endcan

                    @can('create', App\Models\Category::class)
                        <div class="my-2 border-t border-white/10"></div>
                        <a class="admin-sidebar-link" @if(request()->routeIs('admin.categories.*')) aria-current="page" @endif href="{{ route('admin.categories.index') }}">
                            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M4 5a1 1 0 0 1 1-1h5l2 2h7a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                            <span>{{ __('admin.nav.categories') }}</span>
                        </a>

                        <a class="admin-sidebar-link" @if(request()->routeIs('admin.brands.*')) aria-current="page" @endif href="{{ route('admin.brands.index') }}">
                            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M12 3 4 7v5c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V7l-8-4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                            <span>{{ __('admin.nav.brands') }}</span>
                        </a>

                        <a class="admin-sidebar-link" @if(request()->routeIs('admin.attributes.*')) aria-current="page" @endif href="{{ route('admin.attributes.index') }}">
                            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M4 7h10M18 7h2M4 12h4M12 12h8M4 17h12M20 17h0M14 5v4M8 10v4M16 15v4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                            <span>{{ __('admin.nav.attributes') }}</span>
                        </a>
                    @endcan

                    @can('viewAny', App\Models\Setting::class)
                        <div class="my-2 border-t border-white/10"></div>
                        <a class="admin-sidebar-link" @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif href="{{ route('admin.settings.edit') }}">
                            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5 shrink-0 opacity-80" aria-hidden="true"><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.4-3a7.4 7.4 0 0 0-.1-1l2-1.5-2-3.4-2.3.9a7.6 7.6 0 0 0-1.7-1l-.3-2.5h-4l-.3 2.5a7.6 7.6 0 0 0-1.7 1L6.7 6.1l-2 3.4 2 1.5a7.4 7.4 0 0 0 0 2l-2 1.5 2 3.4 2.3-.9c.5.4 1.1.7 1.7 1l.3 2.5h4l.3-2.5c.6-.3 1.2-.6 1.7-1l2.3.9 2-3.4-2-1.5c.1-.3.1-.7.1-1Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                            <span>{{ __('admin.nav.settings') }}</span>
                        </a>
                    @endcan
                </nav>
            </div>

            {{-- Sidebar Footer: Language, Storefront, Profile, Logout --}}
            <div class="space-y-2.5 border-t border-white/10 bg-black/15 px-3.5 py-4">
                <div class="flex items-center justify-between gap-2 px-1">
                    <span class="text-xs font-bold text-slate-300">{{ __('store.language') }}</span>
                    <x-language-switcher variant="dark" />
                </div>

                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="flex min-h-10 items-center justify-between gap-2 rounded-xl border border-white/15 bg-white/5 px-3.5 text-xs font-bold text-cyan-200 transition hover:border-cyan-400/50 hover:bg-white/10 hover:text-white">
                    <span>{{ __('store.nav_home') }}</span>
                    <svg viewBox="0 0 20 20" fill="none" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"><path d="M11 4h5v5m0-5-7 7M9 5H5a1 1 0 0 0-1 1v9a1 1 0 0 0 1 1h9a1 1 0 0 0 1-1v-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>

                <div class="flex items-center gap-2">
                    <a href="{{ route('profile.edit') }}" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-xl border border-white/10 bg-white/5 px-3 text-xs font-semibold text-slate-200 transition hover:bg-white/10 hover:text-white" @if(request()->routeIs('profile.*')) aria-current="page" @endif>{{ __('admin.nav.profile') }}</a>
                    <form method="POST" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center rounded-xl border border-white/15 px-3 text-xs font-bold text-slate-200 transition hover:border-rose-400/50 hover:bg-rose-500/20 hover:text-white">{{ __('admin.nav.logout') }}</button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content Area --}}
        <main id="main-content" tabindex="-1" class="min-w-0 flex-1 px-4 py-7 focus:outline-none sm:px-6 sm:py-9 lg:px-8">
            <div class="admin-content mx-auto max-w-7xl">
                <div class="mb-7 flex flex-wrap items-end justify-between gap-4 border-b border-slate-200/80 pb-5">
                    <div>
                        <p class="text-xs font-extrabold text-cyan-800">{{ __('admin.welcome', ['name' => auth()->user()->name]) }}</p>
                        <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">@yield('heading', __('admin.title'))</h1>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">@yield('actions')</div>
                </div>
                @include('admin.partials.flash')
                @yield('content')
            </div>
        </main>
    </div>

    <dialog id="admin-confirm-dialog" closedby="any" aria-labelledby="admin-confirm-title" class="app-dialog">
        <div class="p-6">
            <div class="flex items-start gap-3.5">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-rose-100 text-rose-700" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" class="h-6 w-6"><path d="M12 9v4m0 4h.01M10.3 4.3 2.8 17.5A1.7 1.7 0 0 0 4.3 20h15.4a1.7 1.7 0 0 0 1.5-2.5L13.7 4.3a1.9 1.9 0 0 0-3.4 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <div>
                    <h1 id="admin-confirm-title" class="text-lg font-extrabold text-slate-950">{{ __('Confirm') }}</h1>
                    <p data-confirm-message class="mt-1.5 text-sm leading-6 text-slate-600">{{ __('admin.confirm_delete') }}</p>
                </div>
            </div>
            <form method="dialog" class="mt-6 flex flex-wrap justify-end gap-2.5 border-t border-slate-100 pt-4">
                <button value="cancel" autofocus class="admin-btn-secondary">{{ __('admin.cancel') }}</button>
                <button value="confirm" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-rose-600 px-5 text-sm font-bold text-white transition hover:bg-rose-700">{{ __('Confirm') }}</button>
            </form>
        </div>
    </dialog>
</body>
</html>
