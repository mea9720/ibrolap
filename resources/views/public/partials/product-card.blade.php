@php
    $condition = $product->condition_status->value;
    $availability = $product->availability_status->value;
    $discountAmount = $offer ? max(0, (float) $offer->regular_price_snapshot - (float) $offer->offer_price) : 0;
    $discountPercentage = $offer && (float) $offer->regular_price_snapshot > 0
        ? round(($discountAmount / (float) $offer->regular_price_snapshot) * 100)
        : 0;
@endphp

<article @if ($offer) x-data="offerCountdown({{ max(0, \Carbon\CarbonImmutable::now('UTC')->diffInSeconds($offer->expires_at, false)) }})" @endif class="catalog-card product-card reveal-on-scroll group">
    <div class="product-card-media relative">
        <a href="{{ route('products.show', $product->slug) }}" class="product-card-image relative block aspect-[4/3] overflow-hidden rounded-2xl" aria-label="{{ $product->name }}">
            @if ($product->primaryImage)
                <img src="{{ asset('storage/'.$product->primaryImage->image_path) }}" alt="{{ $product->primaryImage->alt_text ?: $product->localizedName() }}" loading="lazy" class="h-full w-full object-contain">
            @else
                <div class="grid h-full place-items-center text-sm font-semibold text-slate-400">
                    <span class="grid justify-items-center gap-2">
                        <svg viewBox="0 0 48 48" fill="none" class="h-10 w-10 text-slate-300" aria-hidden="true"><rect x="6" y="8" width="36" height="27" rx="4" stroke="currentColor" stroke-width="2.5"/><path d="M3 40h42M18 35l-2 5m14-5 2 5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                        {{ __('store.no_image') }}
                    </span>
                </div>
            @endif
        </a>

        <div class="product-card-badges pointer-events-none absolute inset-x-2.5 top-2.5 flex items-start justify-between gap-2">
            <span class="product-condition-badge product-condition-{{ $condition }}">{{ __('products.conditions.'.$condition) }}</span>
            @if ($offer)
                <span x-show="secondsLeft > 0" x-cloak class="product-discount-badge">{{ app()->getLocale() === 'ar' ? '-'.$discountPercentage.'٪' : '-%'.$discountPercentage }}</span>
            @endif
        </div>
    </div>

    <div class="product-card-content">
        <div class="product-card-meta">
            <span class="product-card-brand">{{ $product->brand->name }}</span>
            <span class="product-availability product-availability-{{ $availability }}">
                <span class="product-availability-dot" aria-hidden="true"></span>
                <span>{{ __('store.availability_'.$availability) }}</span>
            </span>
        </div>
        <p class="product-card-category">{{ $product->category->localizedName() }}</p>

        <h3 class="mt-0.5 text-base font-extrabold leading-6 text-slate-950">
            <a href="{{ route('products.show', $product->slug) }}" class="product-card-title transition hover:text-cyan-800">{{ $product->localizedName() }}</a>
        </h3>

        @if ($product->model)
            <p class="product-card-model text-xs font-medium text-slate-500">{{ __('store.model') }}: {{ $product->model }}</p>
        @endif
    </div>

    @include('public.partials.offer-price', ['product' => $product, 'offer' => $offer, 'discountAmount' => $discountAmount, 'discountPercentage' => $discountPercentage])

    <div class="product-card-actions">
        <a href="{{ route('products.show', $product->slug) }}" class="product-card-details inline-flex items-center justify-center gap-2 rounded-xl px-3 text-xs font-extrabold">
            <span>{{ __('store.view_details') }}</span>
            <svg viewBox="0 0 20 20" fill="none" class="h-4 w-4 ltr:rotate-180" aria-hidden="true"><path d="M16 10H4m0 0 5-5m-5 5 5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <form method="POST" action="{{ route('compare.add') }}">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <button type="submit" class="product-card-compare grid h-full w-full place-items-center rounded-xl" aria-label="{{ __('store.compare_add') }}" title="{{ __('store.compare_add') }}">
                <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5" aria-hidden="true"><path d="M8 5v14M16 5v14M4 8h8M12 16h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m4 8 2-3 2 3m8 8 2 3 2-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </form>
    </div>
</article>
