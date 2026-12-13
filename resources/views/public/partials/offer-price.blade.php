<div class="product-price-panel">
    @if ($offer)
        <div x-show="secondsLeft > 0" x-cloak>
            <div class="product-price-heading">
                <span class="product-price-label">{{ __('store.offer_price') }}</span>
                <del class="product-price-old">{{ number_format((float) $offer->regular_price_snapshot, 2) }} {{ __('store.currency') }}</del>
            </div>
            <strong class="product-price-current">{{ number_format((float) $offer->offer_price, 2) }} <span>{{ __('store.currency') }}</span></strong>
            @include('public.partials.try-price', ['usdAmount' => $offer->offer_price, 'settings' => $settings ?? [], 'class' => 'mt-0.5 text-xs font-bold tabular-nums text-rose-800'])
            <p class="product-price-saving">{{ __('store.discount', ['amount' => number_format((float) $discountAmount, 2).' '.__('store.currency'), 'percentage' => $discountPercentage]) }}</p>
            <p class="product-offer-countdown" x-show="secondsLeft > 0"><span>{{ __('store.offer_expires') }}</span><span dir="ltr" class="tabular-nums" x-text="formatted"></span></p>
        </div>
        <div x-show="secondsLeft <= 0" x-cloak>
            <span class="product-price-label">{{ __('store.price') }}</span>
            <strong class="product-price-current product-price-current-regular">{{ number_format((float) $product->productPrice->price, 2) }} <span>{{ __('store.currency') }}</span></strong>
            @include('public.partials.try-price', ['usdAmount' => $product->productPrice->price, 'settings' => $settings ?? []])
        </div>
    @else
        <span class="product-price-label">{{ __('store.price') }}</span>
        <strong class="product-price-current product-price-current-regular">{{ number_format((float) $product->productPrice->price, 2) }} <span>{{ __('store.currency') }}</span></strong>
        @include('public.partials.try-price', ['usdAmount' => $product->productPrice->price, 'settings' => $settings ?? []])
    @endif
</div>
