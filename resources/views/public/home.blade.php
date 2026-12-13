@extends('layouts.public')

@php
    $isTurkish = app()->getLocale() === 'tr';
    $homeTitle = ($isTurkish ? ($settings['homepage_title_tr'] ?? null) : ($settings['homepage_title'] ?? null)) ?: __('store.hero_title');
    $homeDescription = ($isTurkish ? ($settings['homepage_description_tr'] ?? null) : ($settings['homepage_description'] ?? null)) ?: __('store.hero_description');
    $homeFooterText = ($isTurkish ? ($settings['footer_content_tr'] ?? null) : ($settings['footer_content'] ?? null)) ?: __('store.about_text');
@endphp
@section('title', $homeTitle.' | '.($settings['business_name'] ?? config('app.name')))
@section('meta_description', $homeDescription)
@section('canonical', route('home'))

@section('content')
@php
    $heroProduct = $offers->first()?->product ?? $featured->first() ?? $latest->first();
    $heroOffer = $heroProduct ? ($offers->firstWhere('product_id', $heroProduct->id) ?? $activeOffers->get($heroProduct->id)) : null;
    $heroExtras = $offers->pluck('product')->filter()
        ->concat($featured)
        ->concat($latest)
        ->unique('id')
        ->reject(fn ($product) => $heroProduct && $product->id === $heroProduct->id)
        ->take(2)
        ->values();
    $otherFeatured = $featured->reject(fn ($product) => $laptops->contains('id', $product->id) || $smartphones->contains('id', $product->id));
@endphp

@if (session('success') || $errors->any())
    <div class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 lg:px-8">@include('public.partials.flash')</div>
@endif

<section class="hero-banner relative isolate overflow-hidden pb-16 text-white sm:pb-20">
    <div class="hero-grid absolute inset-0 -z-10" aria-hidden="true"></div>
    <div class="hero-glow hero-glow-one" aria-hidden="true"></div>
    <div class="hero-glow hero-glow-two" aria-hidden="true"></div>

    <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 pt-12 sm:px-6 sm:pt-16 lg:grid-cols-[1.06fr_.94fr] lg:gap-12 lg:px-8 lg:pt-20">
        <div class="hero-copy max-w-2xl" data-reveal>
            <p class="mb-5 inline-flex items-center gap-2.5 rounded-full border border-cyan-400/25 bg-cyan-400/10 px-4 py-2 text-xs font-bold text-cyan-200">
                <span class="status-dot" aria-hidden="true"></span>
                <span>{{ __('store.hero_eyebrow') }}</span>
            </p>

            <h1 class="hero-title max-w-2xl font-extrabold text-white">{{ $homeTitle }}</h1>
            <p class="mt-5 max-w-xl text-base leading-8 text-slate-300 sm:text-lg">{{ $homeDescription }}</p>

            <search class="mt-7 block w-full max-w-xl">
                <form action="{{ route('products.index') }}" method="GET" class="flex w-full items-center gap-1.5 rounded-2xl bg-white p-1.5 shadow-2xl shadow-slate-950/40">
                    <label for="home-search" class="visually-hidden">{{ __('store.search_placeholder') }}</label>
                    <input id="home-search" name="search" type="search" placeholder="{{ __('store.search_placeholder') }}" class="min-w-0 flex-1 rounded-xl border-0 bg-transparent px-4 py-3 text-sm text-slate-900 placeholder:text-slate-500 focus:ring-0">
                    <button type="submit" class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-xl bg-cyan-700 px-5 py-2.5 text-sm font-extrabold text-white transition hover:bg-cyan-600">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" class="h-4 w-4"><circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="2"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        <span>{{ __('store.search') }}</span>
                    </button>
                </form>
            </search>

            @if ($categories->isNotEmpty())
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @foreach ($categories->take(4) as $category)
                        <a href="{{ route('products.index', ['category_id' => $category->id]) }}" class="inline-flex min-h-9 items-center rounded-full border border-white/15 bg-white/5 px-3.5 py-1 text-xs font-semibold text-slate-200 transition hover:border-cyan-300/50 hover:bg-white/15 hover:text-white">{{ $category->localizedName() }}</a>
                    @endforeach
                </div>
            @endif

            <div class="mt-7 flex flex-wrap items-center gap-3">
                <a href="{{ route('products.index') }}" class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-white px-6 py-3 text-sm font-extrabold text-slate-950 shadow-xl transition hover:bg-cyan-50">
                    <span>{{ __('store.browse_products') }}</span>
                    <span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span>
                </a>
                <a href="{{ route('offers.index') }}" class="inline-flex min-h-12 items-center gap-2.5 rounded-xl border border-white/25 bg-white/5 px-6 py-3 text-sm font-bold text-white transition hover:border-rose-300/60 hover:bg-rose-500/15">
                    <span class="h-2 w-2 rounded-full bg-rose-400" aria-hidden="true"></span>
                    <span>{{ __('store.view_offers') }}</span>
                    @if ($offers->isNotEmpty())
                        <span class="rounded-full bg-rose-500/90 px-2 py-0.5 text-[11px] font-extrabold text-white tabular-nums">{{ $offers->count() }}</span>
                    @endif
                </a>
            </div>
        </div>

        <div class="hero-visual mx-auto w-full max-w-[33rem]" data-reveal>
            <div class="hero-bento-stage">
                @if ($heroProduct)
                    @php
                        $heroDiscount = $heroOffer && (float) $heroOffer->regular_price_snapshot > 0
                            ? round((((float) $heroOffer->regular_price_snapshot - (float) $heroOffer->offer_price) / (float) $heroOffer->regular_price_snapshot) * 100)
                            : 0;
                    @endphp
                    <article @if ($heroOffer) x-data="offerCountdown({{ max(0, \Carbon\CarbonImmutable::now('UTC')->diffInSeconds($heroOffer->expires_at, false)) }})" @endif class="hero-product-card overflow-hidden rounded-[1.5rem] bg-white p-3.5 text-slate-950 shadow-xl">
                        <div class="grid items-center gap-4 sm:grid-cols-[1.05fr_.95fr]">
                            <a href="{{ route('products.show', $heroProduct->slug) }}" class="relative block aspect-[4/3] overflow-hidden rounded-2xl bg-slate-50">
                                @if ($heroProduct->primaryImage)
                                    <img src="{{ asset('storage/'.$heroProduct->primaryImage->image_path) }}" alt="{{ $heroProduct->primaryImage->alt_text ?: $heroProduct->localizedName() }}" fetchpriority="high" class="h-full w-full object-contain transition duration-500 hover:scale-[1.03]">
                                @else
                                    <div class="grid h-full place-items-center text-sm text-slate-400">{{ __('store.no_image') }}</div>
                                @endif
                                @if ($heroOffer)
                                    <span x-show="secondsLeft > 0" class="absolute start-2.5 top-2.5 rounded-full bg-rose-600 px-3 py-1 text-[11px] font-extrabold text-white shadow">{{ app()->getLocale() === 'ar' ? '-'.$heroDiscount.'٪' : '-%'.$heroDiscount }}</span>
                                @endif
                            </a>

                            <div class="flex min-w-0 flex-col justify-between gap-2.5 px-1">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-extrabold text-cyan-800">{{ $heroProduct->brand->name }}</span>
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-600">{{ __('store.hero_spotlight') }}</span>
                                    </div>
                                    <a href="{{ route('products.show', $heroProduct->slug) }}" class="mt-1.5 block line-clamp-2 text-base font-extrabold leading-snug text-slate-950 hover:text-cyan-800">{{ $heroProduct->localizedName() }}</a>
                                    @if ($heroProduct->model)<p class="mt-0.5 truncate text-xs text-slate-500">{{ $heroProduct->model }}</p>@endif
                                </div>

                                @if ($heroOffer)
                                    <div x-show="secondsLeft > 0" class="rounded-xl border border-rose-100 bg-rose-50/70 p-2.5">
                                        <div class="flex items-baseline justify-between gap-2">
                                            <strong class="text-xl font-extrabold text-rose-700">{{ number_format((float) $heroOffer->offer_price, 2) }} <span class="text-xs font-bold text-slate-500">{{ __('store.currency') }}</span></strong>
                                            <del class="text-xs text-slate-500">{{ number_format((float) $heroOffer->regular_price_snapshot, 2) }}</del>
                                        </div>
                                        @include('public.partials.try-price', ['usdAmount' => $heroOffer->offer_price, 'settings' => $settings, 'class' => 'mt-0.5 text-xs font-bold tabular-nums text-rose-800'])
                                        <div class="mt-1.5 flex items-center justify-between text-[11px] font-bold text-rose-800">
                                            <span>{{ __('store.offer_expires') }}</span>
                                            <span dir="ltr" class="font-mono tabular-nums" x-text="formatted"></span>
                                        </div>
                                    </div>
                                    <div x-show="secondsLeft <= 0" x-cloak class="rounded-xl border border-slate-200 bg-slate-50 p-2.5">
                                        <strong class="text-xl font-extrabold text-slate-950">{{ number_format((float) $heroProduct->productPrice->price, 2) }} <span class="text-xs font-bold text-slate-500">{{ __('store.currency') }}</span></strong>
                                        @include('public.partials.try-price', ['usdAmount' => $heroProduct->productPrice->price, 'settings' => $settings])
                                    </div>
                                @else
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-2.5">
                                        <span class="block text-[11px] font-bold text-slate-500">{{ __('store.price') }}</span>
                                        <strong class="text-xl font-extrabold text-slate-950">{{ number_format((float) $heroProduct->productPrice->price, 2) }} <span class="text-xs font-bold text-slate-500">{{ __('store.currency') }}</span></strong>
                                        @include('public.partials.try-price', ['usdAmount' => $heroProduct->productPrice->price, 'settings' => $settings])
                                    </div>
                                @endif

                                <a href="{{ route('products.show', $heroProduct->slug) }}" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-extrabold text-white transition hover:bg-cyan-700">
                                    <span>{{ __('store.view_details') }}</span>
                                    <span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span>
                                </a>
                            </div>
                        </div>
                    </article>

                    @if ($heroExtras->isNotEmpty())
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach ($heroExtras as $extra)
                                @php $extraOffer = $activeOffers->get($extra->id); @endphp
                                <a href="{{ route('products.show', $extra->slug) }}" class="hero-mini-card flex items-center gap-3 text-white">
                                    <div class="h-14 w-16 shrink-0 overflow-hidden rounded-xl bg-white/95">
                                        @if ($extra->primaryImage)
                                            <img src="{{ asset('storage/'.$extra->primaryImage->image_path) }}" alt="" class="h-full w-full object-contain">
                                        @else
                                            <div class="grid h-full place-items-center text-[10px] text-slate-400">{{ __('store.no_image') }}</div>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-[11px] font-bold text-cyan-300">{{ $extra->brand->name }}</p>
                                        <p class="truncate text-xs font-extrabold text-white">{{ $extra->localizedName() }}</p>
                                        <p class="mt-0.5 text-xs font-extrabold tabular-nums {{ $extraOffer ? 'text-rose-300' : 'text-slate-200' }}">{{ number_format((float) ($extraOffer?->offer_price ?? $extra->productPrice->price), 2) }} {{ __('store.currency') }}</p>
                                        @include('public.partials.try-price', ['usdAmount' => $extraOffer?->offer_price ?? $extra->productPrice->price, 'settings' => $settings, 'class' => 'text-[11px] font-semibold tabular-nums text-cyan-200'])
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="rounded-[1.5rem] border border-white/10 bg-white/[.05] p-8 sm:p-10">
                        <span class="text-sm font-bold text-cyan-300">{{ __('store.trusted_brands') }}</span>
                        <p class="mt-4 text-3xl font-extrabold leading-relaxed sm:text-4xl">{{ __('store.hero_motto') }}<br><span class="text-cyan-300">{{ __('store.hero_motto_end') }}</span></p>
                        <div class="mt-7 flex flex-wrap gap-3">
                            <span class="rounded-xl bg-white/10 px-4 py-2.5 text-sm font-bold">{{ __('store.nav_products') }}</span>
                            <span class="rounded-xl bg-white/10 px-4 py-2.5 text-sm font-bold">{{ __('store.nav_compare') }}</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="relative z-10 mx-auto -mt-8 max-w-7xl px-4 sm:px-6 lg:px-8" data-reveal>
    <div class="pillars-strip grid divide-y divide-slate-100 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x lg:divide-x-reverse">
        @foreach ([
            [__('store.pillar_pricing_title'), __('store.pillar_pricing_desc'), 'bg-cyan-50 text-cyan-800', 'M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6'],
            [__('store.pillar_offers_title'), __('store.pillar_offers_desc'), 'bg-rose-50 text-rose-700', 'M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
            [__('store.pillar_compare_title'), __('store.pillar_compare_desc'), 'bg-blue-50 text-blue-700', 'M8 5v14M16 5v14M4 8h8M12 16h8'],
            [__('store.pillar_whatsapp_title'), __('store.pillar_whatsapp_desc'), 'bg-emerald-50 text-emerald-700', 'M8 10h8M8 14h5m-9 6 1.6-3.7A8.5 8.5 0 1 1 12 20.5a8.4 8.4 0 0 1-3.8-.9L4 20Z'],
        ] as [$title, $desc, $tone, $iconPath])
            <div class="flex items-center gap-3.5 p-4 sm:p-5">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl {{ $tone }}" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5"><path d="{{ $iconPath }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-extrabold text-slate-900">{{ $title }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $desc }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

@if ($categories->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8" data-reveal>
        <div class="section-heading mb-6">
            <div>
                <p class="section-kicker">{{ __('store.browse_products') }}</p>
                <h2>{{ __('store.categories') }}</h2>
            </div>
            <a class="section-link" href="{{ route('products.index') }}">{{ __('store.browse_all') }}<span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span></a>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($categories as $category)
                @php
                    $catKey = strtolower($category->slug.' '.$category->name);
                    $catIcon = match (true) {
                        str_contains($catKey, 'phone') || str_contains($catKey, 'هاتف') || str_contains($catKey, 'جوال') => 'M8 3h8a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm4 14h.01',
                        str_contains($catKey, 'accessor') || str_contains($catKey, 'ملحق') => 'M7 7h10v6a5 5 0 0 1-10 0V7Zm3-4v4m4-4v4m-2 12v3',
                        default => 'M4 5.75A1.75 1.75 0 0 1 5.75 4h12.5A1.75 1.75 0 0 1 20 5.75v9.5A1.75 1.75 0 0 1 18.25 17H5.75A1.75 1.75 0 0 1 4 15.25zM2 20h20',
                    };
                @endphp
                <a href="{{ route('products.index', ['category_id' => $category->id]) }}" class="category-tile group">
                    <span class="category-icon" aria-hidden="true">
                        @if ($category->image)
                            <img src="{{ asset('storage/'.$category->image) }}" alt="" class="h-8 w-8 rounded-lg object-cover">
                        @else
                            <svg viewBox="0 0 24 24" fill="none" class="h-6 w-6"><path d="{{ $catIcon }}" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        @endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <strong class="block truncate">{{ $category->localizedName() }}</strong>
                        <small class="mt-0.5 block text-xs font-medium text-slate-500">{{ $category->localizedDescription() ?: __('store.browse_all') }}</small>
                    </span>
                    <span class="category-arrow" aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span>
                </a>
            @endforeach
        </div>
    </section>
@endif

@if ($offers->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8" data-reveal>
        <div class="offers-showcase">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-rose-400/35 bg-rose-500/15 px-3.5 py-1 text-xs font-extrabold text-rose-200">
                        <span class="h-2 w-2 rounded-full bg-rose-400" aria-hidden="true"></span>
                        <span>{{ __('store.offers_72h_badge') }}</span>
                    </span>
                    <h2 class="mt-3 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ __('store.active_offers') }}</h2>
                    <p class="mt-1.5 text-sm text-slate-300">{{ __('store.offers_spotlight_note') }}</p>
                </div>
                <a href="{{ route('offers.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-extrabold text-slate-950 shadow-lg transition hover:bg-rose-50">
                    <span>{{ __('store.browse_all') }}</span>
                    <span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span>
                </a>
            </div>

            <div class="product-grid">
                @foreach ($offers as $offer)
                    @php $product = $offer->product; @endphp
                    @if ($product)
                        @include('public.partials.product-card', ['product' => $product, 'offer' => $offer])
                    @endif
                @endforeach
            </div>
        </div>
    </section>
@endif

@if ($laptops->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8" data-reveal>
        <div class="section-heading mb-6">
            <div>
                <p class="section-kicker">{{ __('store.featured_products') }}</p>
                <h2>{{ __('store.featured_laptops') }}</h2>
            </div>
            <a href="{{ route('products.index') }}" class="section-link">{{ __('store.browse_all') }}<span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span></a>
        </div>
        @include('public.partials.product-grid', ['products' => $laptops, 'activeOffers' => $activeOffers])
    </section>
@endif

@if ($smartphones->isNotEmpty())
    <section class="mt-16 border-y border-slate-200/80 bg-slate-100/75 py-16" data-reveal>
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="section-heading mb-6">
                <div>
                    <p class="section-kicker">{{ __('store.featured_products') }}</p>
                    <h2>{{ __('store.featured_phones') }}</h2>
                </div>
                <a href="{{ route('products.index') }}" class="section-link">{{ __('store.browse_all') }}<span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span></a>
            </div>
            @include('public.partials.product-grid', ['products' => $smartphones, 'activeOffers' => $activeOffers])
        </div>
    </section>
@endif

@if ($otherFeatured->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8" data-reveal>
        <div class="section-heading mb-6">
            <div>
                <p class="section-kicker">{{ __('store.featured_products') }}</p>
                <h2>{{ __('store.featured_products') }}</h2>
            </div>
        </div>
        @include('public.partials.product-grid', ['products' => $otherFeatured, 'activeOffers' => $activeOffers])
    </section>
@endif

@if ($latest->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8" data-reveal>
        <div class="section-heading mb-6">
            <div>
                <p class="section-kicker">{{ __('store.nav_products') }}</p>
                <h2>{{ __('store.latest_products') }}</h2>
            </div>
            <a href="{{ route('products.index') }}" class="section-link">{{ __('store.browse_all') }}<span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span></a>
        </div>
        @include('public.partials.product-grid', ['products' => $latest, 'activeOffers' => $activeOffers])
    </section>
@endif

<section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8" data-reveal>
    <div class="compare-callout flex flex-col items-start justify-between gap-6 p-6 sm:p-9 lg:flex-row lg:items-center">
        <div class="max-w-2xl">
            <span class="section-kicker">{{ __('store.compare_banner_kicker') }}</span>
            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">{{ __('store.compare_banner_title') }}</h2>
            <p class="mt-2.5 text-sm leading-7 text-slate-600 sm:text-base">{{ __('store.compare_banner_text') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('compare.index') }}" class="inline-flex min-h-12 items-center gap-2.5 rounded-xl bg-slate-900 px-6 py-3 text-sm font-extrabold text-white shadow-md transition hover:bg-cyan-700">
                <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5" aria-hidden="true"><path d="M8 5v14M16 5v14M4 8h8M12 16h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m4 8 2-3 2 3m8 8 2 3 2-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span>{{ __('store.compare_open') }}</span>
            </a>
        </div>
    </div>
</section>

@if ($brands->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8" data-reveal>
        <div class="section-heading mb-6 justify-center text-center">
            <div>
                <p class="section-kicker">{{ __('store.trusted_brands') }}</p>
                <h2>{{ __('store.trusted_brands') }}</h2>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($brands as $brand)
                <a href="{{ route('products.index', ['brand_id' => $brand->id]) }}" class="brand-tile">
                    @if ($brand->logo)
                        <img src="{{ asset('storage/'.$brand->logo) }}" alt="{{ $brand->name }}" loading="lazy" class="max-h-10 max-w-28 object-contain">
                    @else
                        <span>{{ $brand->name }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </section>
@endif

<section class="mx-auto mt-16 max-w-7xl px-4 sm:px-6 lg:px-8" data-reveal>
    <div class="grid overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-xl shadow-slate-950/5 lg:grid-cols-2">
        <div class="info-panel info-panel-soft !rounded-none !border-0">
            <span class="section-kicker">{{ __('store.about') }}</span>
            <h2>{{ __('store.about_title') }}</h2>
            <p>{{ $homeFooterText }}</p>
            <a href="{{ route('products.index') }}" class="section-link mt-6">{{ __('store.browse_products') }}<span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span></a>
        </div>
        <div id="contact" class="info-panel info-panel-dark !rounded-none">
            <span class="section-kicker text-cyan-200">{{ __('store.contact') }}</span>
            <h2>{{ __('store.contact_title') }}</h2>
            <p>{{ __('store.contact_text') }}</p>
            <div class="mt-6 space-y-2 text-sm text-slate-300">
                @if (!empty($settings['contact_phone']))<a class="block font-medium transition hover:text-white" dir="ltr" href="tel:{{ preg_replace('/[^0-9+]/', '', $settings['contact_phone']) }}">{{ $settings['contact_phone'] }}</a>@endif
                @if (!empty($settings['business_email']))<a class="block font-medium transition hover:text-white" href="mailto:{{ $settings['business_email'] }}">{{ $settings['business_email'] }}</a>@endif
                @if (!empty($settings['address']))<p class="!mt-2 !text-slate-300">{{ $settings['address'] }}</p>@endif
            </div>
            @if ($whatsappContactUrl)
                <a href="{{ $whatsappContactUrl }}" target="_blank" rel="noopener" class="mt-7 inline-flex min-h-12 items-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 text-sm font-extrabold text-white shadow-lg transition hover:bg-emerald-500">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.95L2 22l5.2-1.36A9.94 9.94 0 1 0 12.04 2Zm5.8 14.07c-.25.7-1.44 1.34-2 1.42-.52.08-1.18.11-1.9-.12a17.4 17.4 0 0 1-1.72-.63c-3.03-1.31-5-4.37-5.15-4.57-.15-.2-1.23-1.64-1.23-3.13s.78-2.22 1.06-2.52c.28-.3.6-.38.8-.38h.58c.18 0 .44-.07.68.52.25.6.86 2.1.94 2.25.08.15.13.33.02.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.3.32-.13.62.18.3.78 1.28 1.67 2.08 1.15 1.02 2.12 1.34 2.42 1.49.3.15.48.13.66-.08.18-.2.75-.88.95-1.18.2-.3.4-.25.68-.15.28.1 1.77.84 2.07.99.3.15.5.22.58.35.08.12.08.72-.17 1.42Z"/></svg>
                    <span>{{ __('store.contact_whatsapp') }}</span>
                </a>
            @endif
        </div>
    </div>
</section>
<div class="h-12"></div>
@endsection
