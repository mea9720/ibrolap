@extends('layouts.public')
@section('title', __('store.compare_title').' | '.($settings['business_name'] ?? config('app.name')))
@section('social_meta')<meta name="robots" content="noindex, nofollow">@endsection

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4" data-reveal>
        <div>
            <p class="section-kicker">{{ __('store.nav_compare') }}</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('store.compare_title') }}</h1>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @if ($products->isNotEmpty())
                <form method="POST" action="{{ route('compare.clear') }}">
                    @csrf
                    <button type="submit" class="min-h-11 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-bold text-rose-700 transition hover:bg-rose-100">{{ __('store.compare_clear') }}</button>
                </form>
            @endif
            <a href="{{ route('products.index') }}" class="inline-flex min-h-11 items-center rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-cyan-700">{{ __('store.add_more') }}</a>
        </div>
    </div>

    @include('public.partials.flash')

    @if ($products->isEmpty())
        <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <h2 class="text-xl font-extrabold text-slate-900">{{ __('store.compare_empty') }}</h2>
            <p class="mt-2 text-sm text-slate-500">{{ __('store.compare_empty_hint') }}</p>
            <a href="{{ route('products.index') }}" class="mt-6 inline-flex min-h-11 items-center rounded-xl bg-slate-900 px-6 py-3 text-sm font-bold text-white transition hover:bg-cyan-700">{{ __('store.browse_products') }}</a>
        </div>
    @else
        <div tabindex="0" role="region" aria-labelledby="compare-table-caption" class="table-wrapper compare-table-wrap rounded-3xl border border-slate-200 bg-white shadow-sm" data-reveal>
            <table class="min-w-full text-start">
                <caption id="compare-table-caption" class="visually-hidden">{{ __('store.compare_title') }}</caption>
                <thead>
                    <tr>
                        <th scope="col" class="sticky start-0 z-10 min-w-40 border-b border-slate-200 bg-slate-50 p-4 text-sm font-extrabold text-slate-600">{{ __('store.product') }}</th>
                        @foreach ($products as $product)
                            <th scope="col" class="min-w-60 border-b border-s border-slate-200 p-4 align-top">
                                <div class="mx-auto max-w-56">
                                    <a href="{{ route('products.show', $product->slug) }}" class="block overflow-hidden rounded-2xl border border-slate-100 bg-slate-50 p-2">
                                        @if ($product->primaryImage)
                                            <img src="{{ asset('storage/'.$product->primaryImage->image_path) }}" alt="{{ $product->name }}" class="aspect-[4/3] w-full object-contain">
                                        @else
                                            <div class="grid aspect-[4/3] place-items-center text-xs text-slate-400">{{ __('store.no_image') }}</div>
                                        @endif
                                    </a>
                                    <a href="{{ route('products.show', $product->slug) }}" class="mt-3 block font-extrabold text-slate-900 hover:text-cyan-800">{{ $product->localizedName() }}</a>
                                    <form method="POST" action="{{ route('compare.remove') }}" class="mt-2">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <button type="submit" class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-xs font-bold text-rose-700 transition hover:bg-rose-50">{{ __('store.remove') }}</button>
                                    </form>
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ([
                        __('store.brand') => fn ($product) => $product->brand->name,
                        __('store.category') => fn ($product) => $product->category->localizedName(),
                        __('store.model') => fn ($product) => $product->model ?: __('store.not_specified'),
                        __('store.condition') => fn ($product) => __('store.condition_'.$product->condition_status->value),
                        __('store.availability') => fn ($product) => __('store.availability_'.$product->availability_status->value),
                        __('store.warranty') => fn ($product) => $product->localizedWarranty() ?: __('store.not_specified'),
                    ] as $label => $valueFor)
                        <tr>
                            <th scope="row" class="sticky start-0 border-t border-slate-100 bg-slate-50 px-4 py-4 text-sm font-bold text-slate-600">{{ $label }}</th>
                            @foreach ($products as $product)
                                <td class="border-s border-t border-slate-100 px-4 py-4 text-center text-sm font-semibold text-slate-800">{{ $valueFor($product) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <th scope="row" class="sticky start-0 border-t border-slate-100 bg-slate-50 px-4 py-4 text-sm font-bold text-slate-600">{{ __('store.price') }}</th>
                        @foreach ($products as $product)
                            @php $offer = $offers->get($product->id); @endphp
                            <td class="border-s border-t border-slate-100 px-4 py-4 text-center text-sm">
                                @if ($offer)
                                    <strong class="font-extrabold text-rose-700">{{ number_format((float) $offer->offer_price, 2) }} {{ __('store.currency') }}</strong>
                                    <del class="ms-1 text-xs text-slate-400">{{ number_format((float) $product->productPrice->price, 2) }}</del>
                                    @include('public.partials.try-price', ['usdAmount' => $offer->offer_price, 'settings' => $settings, 'class' => 'mt-1 text-xs font-bold tabular-nums text-rose-800'])
                                @else
                                    <strong class="font-extrabold text-slate-950">{{ number_format((float) $product->productPrice->price, 2) }} {{ __('store.currency') }}</strong>
                                    @include('public.partials.try-price', ['usdAmount' => $product->productPrice->price, 'settings' => $settings, 'class' => 'mt-1 text-xs font-bold tabular-nums text-slate-600'])
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    @if ($attributes->isNotEmpty())
                        <tr>
                            <th scope="colgroup" colspan="{{ $products->count() + 1 }}" class="border-t border-slate-200 bg-cyan-50/70 px-4 py-3.5 text-start text-sm font-extrabold text-cyan-950">{{ __('store.specifications') }}</th>
                        </tr>
                    @endif
                    @foreach ($attributes as $attribute)
                        <tr>
                            <th scope="row" class="sticky start-0 border-t border-slate-100 bg-slate-50 px-4 py-4 text-sm font-bold text-slate-600">{{ $attribute->localizedName() }}</th>
                            @foreach ($products as $product)
                                @php $specification = $product->productAttributeValues->firstWhere('attribute_id', $attribute->id); @endphp
                                <td class="border-s border-t border-slate-100 px-4 py-4 text-center text-sm text-slate-800">{{ $specification ? $specification->value.($attribute->localizedUnit() ? ' '.$attribute->localizedUnit() : '') : '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <th scope="row" class="sticky start-0 border-t border-slate-100 bg-slate-50 px-4 py-4 text-sm font-bold text-slate-600">{{ __('store.whatsapp') }}</th>
                        @foreach ($products as $product)
                            <td class="border-s border-t border-slate-100 px-4 py-4 text-center">
                                @if ($whatsappUrls->get($product->id))
                                    <a href="{{ $whatsappUrls->get($product->id) }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-emerald-700">{{ __('store.whatsapp') }}</a>
                                @else
                                    <span class="text-xs text-slate-400">{{ __('store.not_specified') }}</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
