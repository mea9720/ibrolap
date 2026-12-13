<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#091322">
    @php
        $isTurkish = app()->getLocale() === 'tr';
        $localizedHomepageTitle = $isTurkish ? ($settings['homepage_title_tr'] ?? null) : ($settings['homepage_title'] ?? null);
        $localizedHomepageDescription = $isTurkish ? ($settings['homepage_description_tr'] ?? null) : ($settings['homepage_description'] ?? null);
        $localizedFooterContent = $isTurkish ? ($settings['footer_content_tr'] ?? null) : ($settings['footer_content'] ?? null);
        $businessName = $settings['business_name'] ?? config('app.name', __('store.nav_home'));
        $whatsappContactUrl = app(\App\Services\WhatsAppUrlService::class)->businessContactUrl();
        $compareCount = count(session('comparison_product_ids', []));
    @endphp
    <meta name="description" content="@yield('meta_description', $localizedHomepageDescription ?: __('store.hero_description'))">
    @if (!empty($settings['favicon']))<link rel="icon" href="{{ asset('storage/'.$settings['favicon']) }}">@endif
    <title>@yield('title', $localizedHomepageTitle ?: ($businessName))</title>
    @hasSection('canonical')<link rel="canonical" href="@yield('canonical')">@endif
    @yield('social_meta')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="storefront flex min-h-screen flex-col bg-slate-50 font-sans text-slate-900 antialiased">

    <div id="scroll-progress" aria-hidden="true"></div>
    <a href="#main-content" class="visually-hidden focus:fixed focus:start-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-3 focus:text-sm focus:font-bold focus:text-slate-950 focus:shadow-xl">{{ __('store.skip_to_content') }}</a>

    @if (!empty($settings['contact_phone']) || !empty($settings['business_email']) || !empty($settings['address']))
        <div class="store-topbar text-xs">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 sm:px-6 lg:px-8">
                <p class="truncate font-medium text-slate-300">{{ $localizedFooterContent ?: __('store.footer_note') }}</p>
                <div class="hidden items-center gap-5 text-slate-300 sm:flex">
                    @if (!empty($settings['contact_phone']))
                        <a class="inline-flex items-center gap-1.5 transition hover:text-white" href="tel:{{ preg_replace('/[^0-9+]/', '', $settings['contact_phone']) }}">
                            <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5 text-cyan-400" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span dir="ltr">{{ $settings['contact_phone'] }}</span>
                        </a>
                    @endif
                    @if (!empty($settings['business_email']))
                        <a class="inline-flex items-center gap-1.5 transition hover:text-white" href="mailto:{{ $settings['business_email'] }}">
                            <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5 text-cyan-400" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="m3 7 9 6 9-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span>{{ $settings['business_email'] }}</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <header x-data="{ menuOpen: false }" @keydown.escape.window="menuOpen = false" class="store-header sticky top-0 z-40 border-b border-slate-200/80">
        <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3 sm:gap-5 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="brand-mark flex shrink-0 items-center gap-3" aria-label="{{ $businessName }}">
                @if (!empty($settings['logo']))
                    <img src="{{ asset('storage/'.$settings['logo']) }}" alt="{{ $businessName }}" class="h-11 max-w-36 object-contain">
                @else
                    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-br from-cyan-500 to-blue-700 text-lg font-extrabold text-white shadow-lg shadow-blue-900/15">{{ app()->getLocale() === 'tr' ? 'I' : 'إ' }}</span>
                    <span class="hidden text-lg font-extrabold tracking-tight text-slate-950 sm:inline">{{ $businessName }}</span>
                @endif
            </a>

            <nav class="hidden items-center gap-1 text-sm lg:flex" aria-label="{{ __('store.nav_home') }}">
                <a href="{{ route('home') }}" @class(['store-nav-link']) @if(request()->routeIs('home')) aria-current="page" @endif>{{ __('store.nav_home') }}</a>
                <a href="{{ route('products.index') }}" @class(['store-nav-link']) @if(request()->routeIs('products.*')) aria-current="page" @endif>{{ __('store.nav_products') }}</a>
                <a href="{{ route('offers.index') }}" @class(['store-nav-link']) @if(request()->routeIs('offers.*')) aria-current="page" @endif>
                    <span class="h-2 w-2 rounded-full bg-rose-500" aria-hidden="true"></span>
                    <span>{{ __('store.nav_offers') }}</span>
                </a>
            </nav>

            <search class="hidden min-w-0 flex-1 md:block">
                <form action="{{ route('products.index') }}" method="GET" class="header-search">
                    <label for="header-search" class="visually-hidden">{{ __('store.search_placeholder') }}</label>
                    <input id="header-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('store.search_placeholder') }}" class="min-w-0 flex-1 rounded-s-xl border-0 bg-transparent px-4 py-2 text-sm focus:ring-0">
                    <button type="submit" aria-label="{{ __('store.search') }}" class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-900 text-white transition hover:bg-cyan-700">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" class="h-4 w-4"><circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="2"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </button>
                </form>
            </search>

            <a href="{{ route('compare.index') }}" @if(request()->routeIs('compare.*')) aria-current="page" @endif class="compare-link ms-auto flex min-h-11 shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-bold text-slate-700 shadow-sm transition hover:border-cyan-400 hover:bg-cyan-50/70 hover:text-slate-950 lg:ms-0">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" class="h-[18px] w-[18px] text-cyan-700"><path d="M8 5v14M16 5v14M4 8h8M12 16h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m4 8 2-3 2 3m8 8 2 3 2-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span class="hidden sm:inline">{{ __('store.nav_compare') }}</span>
                <span class="grid h-5 min-w-5 place-items-center rounded-full bg-cyan-700 px-1.5 text-[11px] font-extrabold text-white tabular-nums">{{ $compareCount }}</span>
            </a>

            <div class="hidden sm:block">
                <x-language-switcher variant="light" />
            </div>

            <button type="button" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen.toString()" aria-controls="mobile-store-nav" aria-label="{{ __('store.nav_home') }}" class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-slate-200 bg-white text-slate-700 transition hover:bg-slate-100 lg:hidden">
                <svg x-show="!menuOpen" viewBox="0 0 24 24" fill="none" aria-hidden="true" class="h-5 w-5"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <svg x-show="menuOpen" x-cloak viewBox="0 0 24 24" fill="none" aria-hidden="true" class="h-5 w-5"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            </button>
        </div>

        <div id="mobile-store-nav" x-show="menuOpen" x-cloak x-transition.opacity.duration.200ms class="border-t border-slate-200/80 bg-white lg:hidden">
            <nav class="mx-auto grid max-w-7xl gap-1 px-4 py-3 sm:px-6" aria-label="{{ __('store.nav_home') }}">
                <a href="{{ route('home') }}" class="mobile-nav-link" @if(request()->routeIs('home')) aria-current="page" @endif>{{ __('store.nav_home') }}</a>
                <a href="{{ route('products.index') }}" class="mobile-nav-link" @if(request()->routeIs('products.*')) aria-current="page" @endif>{{ __('store.nav_products') }}</a>
                <a href="{{ route('offers.index') }}" class="mobile-nav-link" @if(request()->routeIs('offers.*')) aria-current="page" @endif>
                    <span>{{ __('store.nav_offers') }}</span>
                    <span class="h-2 w-2 rounded-full bg-rose-500" aria-hidden="true"></span>
                </a>
                <a href="{{ route('compare.index') }}" class="mobile-nav-link" @if(request()->routeIs('compare.*')) aria-current="page" @endif>
                    <span>{{ __('store.nav_compare') }}</span>
                    <span class="rounded-full bg-cyan-100 px-2 py-0.5 text-xs font-bold text-cyan-800">{{ $compareCount }}</span>
                </a>
                <search class="mt-2 md:hidden">
                    <form action="{{ route('products.index') }}" method="GET" class="flex gap-2 rounded-xl border border-slate-200 bg-slate-50 p-1.5">
                        <label for="mobile-search" class="visually-hidden">{{ __('store.search_placeholder') }}</label>
                        <input id="mobile-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('store.search_placeholder') }}" class="min-w-0 flex-1 border-0 bg-transparent px-3 py-2 text-sm focus:ring-0">
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 text-xs font-bold text-white">{{ __('store.search') }}</button>
                    </form>
                </search>
                <div class="mt-2 flex items-center justify-between px-2 sm:hidden">
                    <span class="text-xs font-bold text-slate-500">{{ __('store.language') }}</span>
                    <x-language-switcher variant="light" />
                </div>
            </nav>
        </div>
    </header>

    <main id="main-content" tabindex="-1" class="page-enter flex-1 focus:outline-none">@yield('content')</main>

    <footer class="site-footer mt-20 bg-[#091322] text-slate-300">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-3 lg:px-8">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-xl font-extrabold text-white">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-cyan-500 to-blue-700 text-base text-white">{{ app()->getLocale() === 'tr' ? 'I' : 'إ' }}</span>
                    <span>{{ $businessName }}</span>
                </a>
                <p class="mt-4 max-w-sm text-sm leading-7 text-slate-400">{{ $localizedFooterContent ?: __('store.footer_note') }}</p>
            </div>
            <div>
                <h2 class="text-sm font-extrabold uppercase tracking-wide text-white">{{ __('store.contact') }}</h2>
                <div class="mt-4 space-y-3 text-sm text-slate-400">
                    @if (!empty($settings['contact_phone']))
                        <p>{{ __('settings.contact_phone') }}: <a class="font-medium text-slate-200 transition hover:text-white" dir="ltr" href="tel:{{ preg_replace('/[^0-9+]/', '', $settings['contact_phone']) }}">{{ $settings['contact_phone'] }}</a></p>
                    @endif
                    @if (!empty($settings['business_email']))
                        <p><a class="font-medium text-slate-200 transition hover:text-white" href="mailto:{{ $settings['business_email'] }}">{{ $settings['business_email'] }}</a></p>
                    @endif
                    @if (!empty($settings['address']))
                        <p>{{ $settings['address'] }}</p>
                    @endif
                    @if ($whatsappContactUrl)
                        <a class="mt-2 inline-flex min-h-11 items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 font-bold text-white transition hover:bg-emerald-500" href="{{ $whatsappContactUrl }}" target="_blank" rel="noopener">
                            <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.95L2 22l5.2-1.36A9.94 9.94 0 1 0 12.04 2Zm5.8 14.07c-.25.7-1.44 1.34-2 1.42-.52.08-1.18.11-1.9-.12a17.4 17.4 0 0 1-1.72-.63c-3.03-1.31-5-4.37-5.15-4.57-.15-.2-1.23-1.64-1.23-3.13s.78-2.22 1.06-2.52c.28-.3.6-.38.8-.38h.58c.18 0 .44-.07.68.52.25.6.86 2.1.94 2.25.08.15.13.33.02.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.3.32-.13.62.18.3.78 1.28 1.67 2.08 1.15 1.02 2.12 1.34 2.42 1.49.3.15.48.13.66-.08.18-.2.75-.88.95-1.18.2-.3.4-.25.68-.15.28.1 1.77.84 2.07.99.3.15.5.22.58.35.08.12.08.72-.17 1.42Z"/></svg>
                            <span>{{ __('store.contact_whatsapp') }}</span>
                        </a>
                    @endif
                </div>
            </div>
            <div>
                <h2 class="text-sm font-extrabold uppercase tracking-wide text-white">{{ __('store.nav_products') }}</h2>
                <div class="mt-4 flex flex-col items-start gap-2.5 text-sm text-slate-400">
                    <a class="transition hover:text-white" href="{{ route('products.index') }}">{{ __('store.browse_all') }}</a>
                    <a class="transition hover:text-white" href="{{ route('offers.index') }}">{{ __('store.nav_offers') }}</a>
                    <a class="transition hover:text-white" href="{{ route('compare.index') }}">{{ __('store.nav_compare') }}</a>
                    <div class="flex flex-wrap gap-3 pt-2">
                        @foreach (['facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'youtube_url' => 'YouTube'] as $key => $label)
                            @if (!empty($settings[$key]))
                                <a class="rounded-lg border border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-300 transition hover:border-white/30 hover:text-white" href="{{ $settings[$key] }}" target="_blank" rel="noopener">{{ $label }}</a>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="border-t border-white/10 py-5 text-center text-xs text-slate-400">© {{ now()->year }} {{ $businessName }}. {{ __('store.footer_note') }}</div>
    </footer>

    @if ($whatsappContactUrl)
        <a href="{{ $whatsappContactUrl }}" target="_blank" rel="noopener" aria-label="{{ __('store.contact_whatsapp') }}" title="{{ __('store.contact_whatsapp') }}" class="whatsapp-float fixed bottom-5 start-5 z-30 grid h-14 w-14 place-items-center rounded-2xl bg-emerald-600 text-white shadow-xl shadow-emerald-950/30 ring-4 ring-white transition hover:-translate-y-1 hover:bg-emerald-500">
            <svg viewBox="0 0 24 24" fill="currentColor" class="h-7 w-7" aria-hidden="true"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.95L2 22l5.2-1.36A9.94 9.94 0 1 0 12.04 2Zm5.8 14.07c-.25.7-1.44 1.34-2 1.42-.52.08-1.18.11-1.9-.12a17.4 17.4 0 0 1-1.72-.63c-3.03-1.31-5-4.37-5.15-4.57-.15-.2-1.23-1.64-1.23-3.13s.78-2.22 1.06-2.52c.28-.3.6-.38.8-.38h.58c.18 0 .44-.07.68.52.25.6.86 2.1.94 2.25.08.15.13.33.02.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.3.32-.13.62.18.3.78 1.28 1.67 2.08 1.15 1.02 2.12 1.34 2.42 1.49.3.15.48.13.66-.08.18-.2.75-.88.95-1.18.2-.3.4-.25.68-.15.28.1 1.77.84 2.07.99.3.15.5.22.58.35.08.12.08.72-.17 1.42Z"/></svg>
        </a>
    @endif
</body>
</html>
