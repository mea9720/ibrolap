@extends('layouts.public')
@section('title', __('store.offers_title').' | '.($settings['business_name'] ?? config('app.name')))
@section('meta_description', __('store.offers_intro'))
@section('canonical', route('offers.index'))

@section('content')
<section class="offer-banner text-white">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8" data-reveal>
        <p class="section-kicker text-rose-300">{{ __('store.nav_offers') }}</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ __('store.offers_title') }}</h1>
        <p class="mt-3 max-w-2xl leading-7 text-slate-300">{{ __('store.offers_intro') }}</p>
    </div>
</section>

<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    @if ($offers->isNotEmpty())
        <div class="offer-grid">
            @foreach ($offers as $offer)
                @php
                    $product = $offer->product;
                    $discountAmount = max(0, (float) $offer->regular_price_snapshot - (float) $offer->offer_price);
                    $discountPercentage = (float) $offer->regular_price_snapshot > 0 ? round(($discountAmount / (float) $offer->regular_price_snapshot) * 100) : 0;
                @endphp
                <article x-data="offerCountdown({{ $offer->countdown_seconds }})" class="offer-card reveal-on-scroll flex h-full flex-col overflow-hidden rounded-3xl border bg-white">
                    <a href="{{ route('products.show', $product->slug) }}" class="offer-image relative block aspect-[4/3] overflow-hidden" aria-label="{{ $product->name }}">
                        @if ($product->primaryImage)
                            <img src="{{ asset('storage/'.$product->primaryImage->image_path) }}" alt="{{ $product->primaryImage->alt_text ?: $product->name }}" loading="lazy" class="h-full w-full object-contain">
                        @else
                            <div class="grid h-full place-items-center text-sm font-semibold text-slate-400">{{ __('store.no_image') }}</div>
                        @endif
                        <span x-show="secondsLeft > 0" x-cloak class="product-discount-badge absolute start-3.5 top-3.5">{{ app()->getLocale() === 'ar' ? '-'.$discountPercentage.'٪' : '-%'.$discountPercentage }}</span>
                        <span class="product-condition-badge absolute end-3.5 top-3.5">{{ __('products.conditions.'.$product->condition_status->value) }}</span>
                    </a>

                    <div class="offer-card-body flex flex-1 flex-col">
                        <div class="offer-card-meta flex flex-wrap items-center justify-between gap-2">
                            <span class="offer-card-brand">{{ $product->brand->name }}</span>
                            <span class="offer-card-category">{{ $product->category->localizedName() }}</span>
                            <span class="product-availability product-availability-{{ $product->availability_status->value }}">
                                <span class="product-availability-dot" aria-hidden="true"></span>
                                <span>{{ __('store.availability_'.$product->availability_status->value) }}</span>
                            </span>
                        </div>

                        <h2 class="mt-3 text-slate-950">
                            <a href="{{ route('products.show', $product->slug) }}" class="offer-card-title transition hover:text-cyan-800">{{ $product->localizedName() }}</a>
                        </h2>
                        @if ($product->model)<p class="offer-card-model mt-1">{{ __('store.model') }}: {{ $product->model }}</p>@endif

                        <div x-show="secondsLeft > 0" x-cloak class="offer-card-pricing">
                            <div class="offer-card-pricing-row">
                                <span class="offer-card-price-label">{{ __('store.offer_price') }}</span>
                                <del class="text-xs font-semibold text-slate-500">{{ number_format((float) $offer->regular_price_snapshot, 2) }} {{ __('store.currency') }}</del>
                            </div>
                            <strong class="offer-card-price">{{ number_format((float) $offer->offer_price, 2) }} <span>{{ __('store.currency') }}</span></strong>
                            @include('public.partials.try-price', ['usdAmount' => $offer->offer_price, 'settings' => $settings, 'class' => 'mt-0.5 text-xs font-bold tabular-nums text-rose-800'])
                            <p class="offer-card-saving">{{ __('store.discount', ['amount' => number_format((float) $discountAmount, 2).' '.__('store.currency'), 'percentage' => $discountPercentage]) }}</p>
                        </div>

                        <div x-show="secondsLeft <= 0" x-cloak class="offer-card-pricing">
                            <span class="offer-card-price-label">{{ __('store.price') }}</span>
                            <strong class="offer-card-price text-slate-900">{{ number_format((float) $product->productPrice->price, 2) }} <span>{{ __('store.currency') }}</span></strong>
                            @include('public.partials.try-price', ['usdAmount' => $product->productPrice->price, 'settings' => $settings])
                        </div>

                        <div x-show="secondsLeft > 0" x-cloak class="offer-card-countdown">
                            <span class="offer-card-countdown-label">{{ __('store.offer_expires') }}</span>
                            <span class="offer-card-countdown-time font-mono tabular-nums" dir="ltr" x-text="formatted"></span>
                        </div>
                        <p x-show="secondsLeft > 0" class="offer-card-expiry">{{ __('store.expires_at') }}: {{ $offer->expires_at->timezone('Asia/Riyadh')->format('Y-m-d H:i') }}</p>

                        @if ($product->productAttributeValues->isNotEmpty())
                            <div class="offer-card-specs mt-4">
                                @foreach ($product->productAttributeValues->take(3) as $spec)
                                    @if ($spec->attribute)<span class="offer-card-spec">{{ $spec->attribute->localizedName() }}: {{ $spec->value }}{{ $spec->attribute->localizedUnit() ? ' '.$spec->attribute->localizedUnit() : '' }}</span>@endif
                                @endforeach
                            </div>
                        @endif

                        <div class="offer-card-actions mt-auto grid grid-cols-2 gap-2.5 pt-5">
                            <a href="{{ route('products.show', $product->slug) }}" class="bg-slate-100 text-slate-800 hover:bg-slate-200">{{ __('store.view_details') }}</a>
                            @if ($whatsappUrls->get($offer->id))
                                <a href="{{ $whatsappUrls->get($offer->id) }}" target="_blank" rel="noopener" class="bg-emerald-600 text-white hover:bg-emerald-700">
                                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.95L2 22l5.2-1.36A9.94 9.94 0 1 0 12.04 2Zm5.8 14.07c-.25.7-1.44 1.34-2 1.42-.52.08-1.18.11-1.9-.12a17.4 17.4 0 0 1-1.72-.63c-3.03-1.31-5-4.37-5.15-4.57-.15-.2-1.23-1.64-1.23-3.13s.78-2.22 1.06-2.52c.28-.3.6-.38.8-.38h.58c.18 0 .44-.07.68.52.25.6.86 2.1.94 2.25.08.15.13.33.02.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.3.32-.13.62.18.3.78 1.28 1.67 2.08 1.15 1.02 2.12 1.34 2.42 1.49.3.15.48.13.66-.08.18-.2.75-.88.95-1.18.2-.3.4-.25.68-.15.28.1 1.77.84 2.07.99.3.15.5.22.58.35.08.12.08.72-.17 1.42Z"/></svg>
                                    <span>{{ __('store.whatsapp') }}</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-8">{{ $offers->links() }}</div>
    @else
        <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <p class="font-semibold text-slate-600">{{ __('store.no_offers') }}</p>
        </div>
    @endif
</div>
@endsection
