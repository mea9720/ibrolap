@extends('layouts.public')
@section('title', __('store.products_title').' | '.($settings['business_name'] ?? config('app.name')))
@section('meta_description', __('store.products_intro'))
@section('canonical', route('products.index'))

@section('content')
@php
    $activeFilterCount = collect(['search', 'category_id', 'brand_id', 'min_price', 'max_price', 'condition', 'availability'])
        ->filter(fn ($key) => filled($filters[$key] ?? null))
        ->count() + count($selectedSpecs ?? []);
@endphp

<section class="catalog-page-heading">
    <div class="heading-inner mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
        <p class="section-kicker">{{ __('store.nav_products') }}</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950 sm:text-4xl">{{ __('store.products_title') }}</h1>
        <p class="mt-3 max-w-2xl leading-7 text-slate-600">{{ __('store.products_intro') }}</p>
    </div>
</section>

<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8" x-data="{ filtersOpen: false }">
    @include('public.partials.flash')

    <div class="mb-4 flex items-center justify-between gap-3 lg:hidden">
        <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()" aria-controls="catalog-filter-panel" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-800 shadow-sm transition hover:border-cyan-500">
            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5 text-cyan-700" aria-hidden="true"><path d="M4 7h16M7 12h10m-7 5h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <span>{{ __('store.filters') }}</span>
            @if ($activeFilterCount > 0)
                <span class="grid h-5 min-w-5 place-items-center rounded-full bg-cyan-700 px-1.5 text-xs font-extrabold text-white">{{ $activeFilterCount }}</span>
            @endif
        </button>
        @if ($activeFilterCount > 0)
            <a href="{{ route('products.index') }}" class="text-sm font-bold text-rose-700 hover:underline">{{ __('store.clear_filters') }}</a>
        @endif
    </div>

    <div class="grid items-start gap-8 lg:grid-cols-[285px_1fr]">
        <aside id="catalog-filter-panel" :class="filtersOpen ? 'block' : 'hidden lg:block'" class="filter-panel rounded-3xl border bg-white p-5">
            <div class="mb-5 flex items-center justify-between border-b border-slate-100 pb-4">
                <h2 class="text-lg font-extrabold text-slate-950">{{ __('store.filters') }}</h2>
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-cyan-50 text-cyan-800" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5"><path d="M4 7h16M7 12h10m-7 5h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </span>
            </div>

            <search>
                <form action="{{ route('products.index') }}" method="GET" class="space-y-4">
                    <div>
                        <label for="filter-search" class="block text-sm font-bold text-slate-700">{{ __('store.search') }}</label>
                        <input id="filter-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="{{ __('store.search_placeholder') }}" class="mt-1.5 w-full text-sm">
                    </div>

                    <div>
                        <label for="filter-category" class="block text-sm font-bold text-slate-700">{{ __('store.category') }}</label>
                        <select id="filter-category" name="category_id" class="mt-1.5 w-full text-sm">
                            <option value="">{{ __('store.all_categories') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->localizedName() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-brand" class="block text-sm font-bold text-slate-700">{{ __('store.brand') }}</label>
                        <select id="filter-brand" name="brand_id" class="mt-1.5 w-full text-sm">
                            <option value="">{{ __('store.all_brands') }}</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->id }}" @selected((string) ($filters['brand_id'] ?? '') === (string) $brand->id)>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="filter-min-price" class="block text-xs font-bold text-slate-700">{{ __('store.minimum_price') }}</label>
                            <input id="filter-min-price" type="number" name="min_price" min="0" step="0.01" value="{{ $filters['min_price'] ?? '' }}" class="mt-1.5 w-full text-sm" dir="ltr">
                        </div>
                        <div>
                            <label for="filter-max-price" class="block text-xs font-bold text-slate-700">{{ __('store.maximum_price') }}</label>
                            <input id="filter-max-price" type="number" name="max_price" min="0" step="0.01" value="{{ $filters['max_price'] ?? '' }}" class="mt-1.5 w-full text-sm" dir="ltr">
                        </div>
                    </div>

                    <div>
                        <label for="filter-condition" class="block text-sm font-bold text-slate-700">{{ __('store.condition') }}</label>
                        <select id="filter-condition" name="condition" class="mt-1.5 w-full text-sm">
                            <option value="">{{ __('store.all_conditions') }}</option>
                            @foreach (['new', 'used', 'refurbished'] as $condition)
                                <option value="{{ $condition }}" @selected(($filters['condition'] ?? '') === $condition)>{{ __('store.condition_'.$condition) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-availability" class="block text-sm font-bold text-slate-700">{{ __('store.availability') }}</label>
                        <select id="filter-availability" name="availability" class="mt-1.5 w-full text-sm">
                            <option value="">{{ __('store.all_availability') }}</option>
                            @foreach (['available', 'unavailable', 'coming_soon'] as $availability)
                                <option value="{{ $availability }}" @selected(($filters['availability'] ?? '') === $availability)>{{ __('store.availability_'.$availability) }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($filterableAttributes->isNotEmpty())
                        <div class="space-y-3 border-t border-slate-100 pt-4">
                            <p class="text-xs font-extrabold uppercase tracking-wide text-cyan-800">{{ __('store.specifications') }}</p>
                            @foreach ($filterableAttributes as $item)
                                @php
                                    $attr = $item['attribute'];
                                    $unit = $attr->localizedUnit();
                                    $selectedValue = (string) ($selectedSpecs[$attr->id] ?? '');
                                @endphp
                                <div>
                                    <label for="filter-spec-{{ $attr->id }}" class="block text-xs font-bold text-slate-700">{{ $attr->localizedName() }}@if ($unit) <span class="font-normal text-slate-500">({{ $unit }})</span>@endif</label>
                                    <select id="filter-spec-{{ $attr->id }}" name="specs[{{ $attr->id }}]" class="mt-1.5 w-full text-sm">
                                        <option value="">{{ __('store.all_options') }}</option>
                                        @foreach ($item['values'] as $optionValue)
                                            @php
                                                $optionLabel = $attr->input_type === \App\Enums\AttributeInputType::Boolean
                                                    ? ($optionValue === '1' ? __('Yes') : __('No'))
                                                    : ($optionValue.($unit ? ' '.$unit : ''));
                                            @endphp
                                            <option value="{{ $optionValue }}" @selected($selectedValue === $optionValue)>{{ $optionLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div>
                        <label for="filter-sort" class="block text-sm font-bold text-slate-700">{{ __('store.sort') }}</label>
                        <select id="filter-sort" name="sort" class="mt-1.5 w-full text-sm">
                            <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('store.newest') }}</option>
                            <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>{{ __('store.price_low_high') }}</option>
                            <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>{{ __('store.price_high_low') }}</option>
                        </select>
                    </div>

                    <div class="space-y-2 pt-2">
                        <button type="submit" class="min-h-11 w-full rounded-xl bg-slate-900 px-4 py-3 text-sm font-extrabold text-white shadow-sm transition hover:bg-cyan-700">{{ __('store.apply_filters') }}</button>
                        <a href="{{ route('products.index') }}" class="flex min-h-10 items-center justify-center rounded-xl text-sm font-bold text-slate-600 transition hover:bg-slate-100 hover:text-slate-950">{{ __('store.clear_filters') }}</a>
                    </div>
                </form>
            </search>
        </aside>

        <section class="catalog-products min-w-0">
            <div class="results-toolbar mb-6 flex flex-wrap items-center justify-between gap-3 pb-4">
                <p class="rounded-full bg-white px-4 py-2 text-sm font-bold text-slate-700 shadow-sm ring-1 ring-slate-200">{{ __('store.results_count', ['count' => $products->total()]) }}</p>
                <span class="text-xs font-semibold text-slate-500">{{ __('store.sort') }}: <strong class="text-slate-800">{{ __('store.'.match($filters['sort'] ?? 'newest') { 'price_asc' => 'price_low_high', 'price_desc' => 'price_high_low', default => 'newest' }) }}</strong></span>
            </div>

            @if ($products->isNotEmpty())
                @include('public.partials.product-grid', ['products' => $products, 'activeOffers' => $offers])
            @else
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                    <p class="text-base font-bold text-slate-700">{{ __('store.no_products') }}</p>
                    @if ($activeFilterCount > 0)
                        <a href="{{ route('products.index') }}" class="mt-4 inline-flex min-h-11 items-center rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-cyan-700">{{ __('store.clear_filters') }}</a>
                    @endif
                </div>
            @endif

            <div class="mt-8">{{ $products->links() }}</div>
        </section>
    </div>
</div>
@endsection
