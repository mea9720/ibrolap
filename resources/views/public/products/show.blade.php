@extends('layouts.public')
@section('title', ($product->meta_title ?: $product->localizedName()).' | '.($settings['business_name'] ?? config('app.name')))
@section('meta_description', $product->meta_description ?: ($product->localizedShortDescription() ?: __('store.hero_description')))
@section('canonical', route('products.show', $product->slug))
@section('social_meta')
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $product->meta_title ?: $product->localizedName() }}">
    <meta property="og:description" content="{{ $product->meta_description ?: ($product->localizedShortDescription() ?: __('store.hero_description')) }}">
    @if ($product->primaryImage)<meta property="og:image" content="{{ asset('storage/'.$product->primaryImage->image_path) }}">@endif
@endsection

@section('content')
<script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>

@php
    $discountAmount = $offer ? max(0, (float) $offer->regular_price_snapshot - (float) $offer->offer_price) : 0;
    $discountPercentage = $offer && (float) $offer->regular_price_snapshot > 0
        ? round(($discountAmount / (float) $offer->regular_price_snapshot) * 100)
        : 0;
@endphp

<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    @include('public.partials.flash')

    <nav aria-label="{{ __('store.nav_products') }}" class="product-breadcrumb mb-7">
        <a href="{{ route('home') }}">{{ __('store.nav_home') }}</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('products.index') }}">{{ __('store.nav_products') }}</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('products.index', ['category_id' => $product->category_id]) }}">{{ $product->category->localizedName() }}</a>
        <span aria-hidden="true">/</span>
        <span class="font-bold text-slate-900">{{ $product->localizedName() }}</span>
    </nav>

    <div class="grid items-start gap-9 lg:grid-cols-2" data-reveal>
        <div x-data="{
            selected: @js($product->primaryImage ? asset('storage/'.$product->primaryImage->image_path) : ($product->images->first() ? asset('storage/'.$product->images->first()->image_path) : null)),
            openLightbox() {
                if (!this.selected) return;
                this.$refs.lightbox.returnValue = '';
                this.$refs.lightbox.showModal();
            }
        }">
            <div class="product-gallery-main relative grid aspect-square place-items-center overflow-hidden rounded-[2rem] bg-white p-5 sm:p-8">
                <template x-if="selected">
                    <button type="button" @click="openLightbox()" class="group relative grid h-full w-full place-items-center focus-visible:rounded-2xl" aria-label="{{ $product->name }}">
                        <img :src="selected" alt="{{ $product->name }}" class="h-full w-full object-contain transition duration-300 group-hover:scale-[1.02]">
                        <span class="pointer-events-none absolute bottom-3 end-3 inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white/90 text-slate-700 shadow-sm backdrop-blur transition group-hover:border-cyan-500 group-hover:text-cyan-800" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                    </button>
                </template>
                <template x-if="!selected">
                    <span class="text-sm font-semibold text-slate-400">{{ __('store.no_image') }}</span>
                </template>
            </div>

            @if ($product->images->count() > 1)
                <div class="mt-4 flex gap-3 overflow-x-auto pb-2">
                    @foreach ($product->images as $image)
                        <button type="button" @click="selected = @js(asset('storage/'.$image->image_path))" :class="selected === @js(asset('storage/'.$image->image_path)) ? 'is-selected' : ''" :aria-pressed="selected === @js(asset('storage/'.$image->image_path))" aria-label="{{ $image->alt_text ?: $product->name }}" class="product-thumb h-20 w-20 shrink-0 overflow-hidden rounded-2xl bg-white p-1.5">
                            <img src="{{ asset('storage/'.$image->image_path) }}" alt="" loading="lazy" class="h-full w-full rounded-xl object-contain">
                        </button>
                    @endforeach
                </div>
            @endif

            <dialog x-ref="lightbox" closedby="any" aria-labelledby="lightbox-title" class="app-dialog app-dialog-lightbox">
                <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-5 py-4">
                    <h1 id="lightbox-title" class="truncate text-base font-extrabold text-slate-950">{{ $product->name }}</h1>
                    <form method="dialog">
                        <button value="close" autofocus class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 text-slate-600 transition hover:bg-slate-100 hover:text-slate-950" aria-label="{{ __('admin.cancel') }}">
                            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                        </button>
                    </form>
                </div>
                <div class="grid max-h-[75dvh] place-items-center bg-slate-50 p-6">
                    <img :src="selected" alt="{{ $product->name }}" class="max-h-[68dvh] w-auto object-contain">
                </div>
            </dialog>
        </div>

        <div class="product-details">
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                <span class="rounded-full bg-cyan-50 px-3.5 py-1.5 text-cyan-900 ring-1 ring-cyan-200/70">{{ $product->brand->name }}</span>
                <span class="rounded-full bg-slate-100 px-3.5 py-1.5 text-slate-700">{{ $product->category->localizedName() }}</span>
                <span class="rounded-full bg-slate-100 px-3.5 py-1.5 text-slate-700">{{ __('store.condition_'.$product->condition_status->value) }}</span>
            </div>

            <h1 class="mt-5 text-3xl font-extrabold leading-tight tracking-tight text-slate-950 sm:text-4xl">{{ $product->localizedName() }}</h1>
            @if ($product->model)<p class="mt-2 text-sm font-medium text-slate-500">{{ __('store.model') }}: {{ $product->model }}</p>@endif
            @if ($product->localizedShortDescription())<p class="mt-4 leading-7 text-slate-600">{{ $product->localizedShortDescription() }}</p>@endif

            <div class="product-purchase-card mt-7 rounded-3xl border bg-white p-5 sm:p-6">
                @if ($offer)
                    <div x-data="offerCountdown({{ max(0, \Carbon\CarbonImmutable::now('UTC')->diffInSeconds($offer->expires_at, false)) }})">
                        <div x-show="secondsLeft > 0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="rounded-full bg-rose-600 px-3 py-1 text-xs font-extrabold text-white">{{ __('store.offer_price') }} · {{ app()->getLocale() === 'ar' ? '-'.$discountPercentage.'٪' : '-%'.$discountPercentage }}</span>
                                <span class="text-xs font-bold text-emerald-700">{{ __('store.discount', ['amount' => number_format((float) $discountAmount, 2).' '.__('store.currency'), 'percentage' => $discountPercentage]) }}</span>
                            </div>
                            <div class="mt-3 flex flex-wrap items-baseline gap-3">
                                <strong class="text-3xl font-extrabold text-rose-700 sm:text-4xl">{{ number_format((float) $offer->offer_price, 2) }} <span class="text-sm font-bold text-slate-500">{{ __('store.currency') }}</span></strong>
                                <del class="text-sm font-semibold text-slate-500">{{ number_format((float) $product->productPrice->price, 2) }} {{ __('store.currency') }}</del>
                            </div>
                            @include('public.partials.try-price', ['usdAmount' => $offer->offer_price, 'settings' => $settings, 'class' => 'mt-1 text-sm font-bold tabular-nums text-rose-800'])
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-rose-50 px-4 py-3 text-sm font-bold text-rose-900">
                                <span>{{ __('store.offer_expires') }}</span>
                                <span dir="ltr" class="font-mono text-base font-extrabold tabular-nums" x-text="formatted"></span>
                            </div>
                        </div>
                        <div x-show="secondsLeft <= 0" x-cloak>
                            <p class="text-xs font-bold text-slate-500">{{ __('store.regular_price') }}</p>
                            <p class="mt-1 text-3xl font-extrabold text-slate-950">{{ number_format((float) $product->productPrice->price, 2) }} <span class="text-sm font-bold text-slate-500">{{ __('store.currency') }}</span></p>
                            @include('public.partials.try-price', ['usdAmount' => $product->productPrice->price, 'settings' => $settings, 'class' => 'mt-1 text-sm font-bold tabular-nums text-slate-600'])
                        </div>
                    </div>
                @else
                    <p class="text-xs font-bold text-slate-500">{{ __('store.price') }}</p>
                    <p class="mt-1 text-3xl font-extrabold text-slate-950 sm:text-4xl">{{ number_format((float) $product->productPrice->price, 2) }} <span class="text-sm font-bold text-slate-500">{{ __('store.currency') }}</span></p>
                    @include('public.partials.try-price', ['usdAmount' => $product->productPrice->price, 'settings' => $settings, 'class' => 'mt-1 text-sm font-bold tabular-nums text-slate-600'])
                @endif

                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl border border-slate-100 bg-slate-50/80 p-4">
                        <span class="block text-xs font-semibold text-slate-500">{{ __('store.availability') }}</span>
                        <strong class="mt-1.5 inline-flex items-center gap-2 text-sm font-extrabold text-slate-900">
                            <span class="product-availability-dot product-availability-{{ $product->availability_status->value }}" aria-hidden="true"></span>
                            <span>{{ __('store.availability_'.$product->availability_status->value) }}</span>
                        </strong>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50/80 p-4">
                        <span class="block text-xs font-semibold text-slate-500">{{ __('store.warranty') }}</span>
                        <strong class="mt-1.5 block text-sm font-extrabold text-slate-900">{{ $product->localizedWarranty() ?: __('store.not_specified') }}</strong>
                    </div>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    @if ($whatsappUrl)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-center text-sm font-extrabold text-white shadow-sm transition hover:bg-emerald-700">
                            <svg viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.95L2 22l5.2-1.36A9.94 9.94 0 1 0 12.04 2Zm5.8 14.07c-.25.7-1.44 1.34-2 1.42-.52.08-1.18.11-1.9-.12a17.4 17.4 0 0 1-1.72-.63c-3.03-1.31-5-4.37-5.15-4.57-.15-.2-1.23-1.64-1.23-3.13s.78-2.22 1.06-2.52c.28-.3.6-.38.8-.38h.58c.18 0 .44-.07.68.52.25.6.86 2.1.94 2.25.08.15.13.33.02.53-.1.2-.15.33-.3.5-.15.18-.32.4-.45.53-.15.15-.3.32-.13.62.18.3.78 1.28 1.67 2.08 1.15 1.02 2.12 1.34 2.42 1.49.3.15.48.13.66-.08.18-.2.75-.88.95-1.18.2-.3.4-.25.68-.15.28.1 1.77.84 2.07.99.3.15.5.22.58.35.08.12.08.72-.17 1.42Z"/></svg>
                            <span>{{ __('store.whatsapp') }}</span>
                        </a>
                    @endif
                    <form method="POST" action="{{ route('compare.add') }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-extrabold text-slate-800 transition hover:border-cyan-500 hover:bg-cyan-50 hover:text-cyan-900">
                            <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4" aria-hidden="true"><path d="M8 5v14M16 5v14M4 8h8M12 16h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m4 8 2-3 2 3m8 8 2 3 2-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span>{{ __('store.compare_add') }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-14 grid gap-10 lg:grid-cols-[1.3fr_.7fr]">
        <section>
            <h2 class="text-2xl font-extrabold text-slate-950">{{ __('store.specifications') }}</h2>
            @if ($specifications->isNotEmpty())
                <dl class="mt-5 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    @foreach ($specifications as $spec)
                        <div class="grid grid-cols-[.85fr_1.15fr] border-b border-slate-100 px-5 py-4 transition odd:bg-slate-50/40 last:border-b-0">
                            <dt class="font-bold text-slate-600">{{ $spec->attribute?->localizedName() ?? __('store.not_specified') }}</dt>
                            <dd class="font-semibold text-slate-950">{{ $spec->value }}{{ $spec->attribute?->localizedUnit() ? ' '.$spec->attribute->localizedUnit() : '' }}</dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <div class="mt-5 rounded-3xl border border-slate-200 bg-white p-6 text-sm text-slate-500">{{ __('store.not_specified') }}</div>
            @endif
        </section>

        @if ($product->localizedDescription())
            <section>
                <h2 class="text-2xl font-extrabold text-slate-950">{{ __('store.description') }}</h2>
                <div class="mt-5 rounded-3xl border border-slate-200 bg-white p-6 leading-8 text-slate-600 shadow-sm">{!! nl2br(e($product->localizedDescription())) !!}</div>
            </section>
        @endif
    </div>

    @if ($related->isNotEmpty())
        <section class="mt-16">
            <h2 class="mb-6 text-2xl font-extrabold text-slate-950">{{ __('store.related_products') }}</h2>
            @include('public.partials.product-grid', ['products' => $related, 'activeOffers' => $activeOffers])
        </section>
    @endif
</div>
@endsection
