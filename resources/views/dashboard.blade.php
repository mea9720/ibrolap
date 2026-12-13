@extends('layouts.admin')
@section('title', __('admin.dashboard_title'))
@section('heading', __('admin.dashboard_title'))
@section('actions')
    @can('create', App\Models\Product::class)<a href="{{ route('admin.products.create') }}" class="admin-btn-primary">+ {{ __('admin.new_product') }}</a>@endcan
    @can('create', App\Models\Offer::class)<a href="{{ route('admin.offers.create') }}" class="admin-btn-secondary">+ {{ __('admin.create_offer') }}</a>@endcan
@endsection
@section('content')
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            [__('admin.total_products'), $totalProducts, 'bg-cyan-50 text-cyan-800', 'M4 7h16M4 12h16M4 17h10'],
            [__('admin.published_products'), $publishedProducts, 'bg-emerald-50 text-emerald-800', 'm5 12 4.5 4.5L19 7'],
            [__('admin.draft_products'), $unpublishedProducts, 'bg-amber-50 text-amber-800', 'M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z'],
            [__('admin.total_views'), number_format($totalViews), 'bg-slate-100 text-slate-700', 'M2 12s3.8-6 10-6 10 6 10 6-3.8 6-10 6-10-6-10-6Zm10 2.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z'],
            [__('admin.active_offers'), $activeOffers, 'bg-rose-50 text-rose-800', 'M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
            [__('admin.scheduled_offers'), $scheduledOffers, 'bg-indigo-50 text-indigo-800', 'M8 3v3m8-3v3M4 9h16M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z'],
            [__('admin.expired_offers'), $expiredOffers, 'bg-slate-100 text-slate-600', 'M5 19V9m7 10V5m7 14v-7'],
        ] as [$label, $value, $color, $iconPath])
            <article class="stat-card reveal-on-scroll rounded-2xl border bg-white p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-bold text-slate-500">{{ $label }}</p>
                    <span class="grid h-10 w-10 place-items-center rounded-xl {{ $color }}" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5"><path d="{{ $iconPath }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                </div>
                <p class="mt-4 text-3xl font-extrabold tracking-tight text-slate-950 tabular-nums">{{ $value }}</p>
            </article>
        @endforeach
    </section>

    @can('update', new App\Models\Setting)
        <section class="admin-card mt-6 p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-extrabold text-slate-950">{{ __('admin.currency') }}</h2>
                    <p class="mt-1 text-sm font-medium {{ \App\Support\Money::tryExchangeRate($usdToTryRate ?? null) ? 'text-emerald-700' : 'text-amber-700' }}">
                        {{ \App\Support\Money::tryExchangeRate($usdToTryRate ?? null) ? __('admin.exchange_rate_current', ['rate' => $usdToTryRate]) : __('admin.exchange_rate_unset') }}
                    </p>
                </div>
                <a href="{{ route('admin.settings.edit') }}#currency-settings" class="text-xs font-bold text-cyan-800 hover:underline">{{ __('admin.nav.settings') }} {{ app()->getLocale() === 'ar' ? '←' : '→' }}</a>
            </div>
            <div class="mt-4 grid gap-4 border-t border-slate-100 pt-4 lg:grid-cols-2">
                <form method="POST" action="{{ route('admin.settings.exchange-rate.sync') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-cyan-200 bg-cyan-50/50 p-4">
                    @csrf
                    <div class="min-w-44 flex-1">
                        <label for="dashboard-safety-margin" class="block text-xs font-bold text-slate-700">{{ __('settings.usd_to_try_safety_margin') }}</label>
                        <input id="dashboard-safety-margin" type="number" name="usd_to_try_safety_margin" value="{{ old('usd_to_try_safety_margin', $usdToTrySafetyMargin ?? '0') }}" step="0.01" min="0" max="9999" placeholder="0.50" dir="ltr" class="mt-1.5 w-full bg-white">
                    </div>
                    <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-cyan-700 px-4 text-sm font-extrabold text-white shadow-sm transition hover:bg-cyan-800">
                        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36M21 4v5h-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>{{ __('admin.sync_exchange_rate') }}</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.settings.exchange-rate.update') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                    @csrf @method('PATCH')
                    <div class="min-w-44 flex-1">
                        <label for="dashboard-usd-to-try" class="block text-xs font-bold text-slate-700">{{ __('settings.usd_to_try_rate') }}</label>
                        <input id="dashboard-usd-to-try" type="number" name="usd_to_try_rate" value="{{ old('usd_to_try_rate', $usdToTryRate ?? '') }}" step="0.0001" min="0.0001" max="999999" placeholder="34.50" dir="ltr" class="mt-1.5 w-full bg-white">
                    </div>
                    <button type="submit" class="admin-btn-secondary">{{ __('admin.save') }}</button>
                </form>
            </div>
        </section>
    @endcan

    <section class="admin-card mt-8 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 class="text-base font-extrabold text-slate-950">{{ __('admin.most_viewed') }}</h2>
            <a href="{{ route('admin.products.index') }}" class="text-xs font-bold text-cyan-800 hover:underline">{{ __('admin.nav.products') }} {{ app()->getLocale() === 'ar' ? '←' : '→' }}</a>
        </div>
        @if ($mostViewedProducts->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-slate-500">{{ __('admin.no_products') }}</p>
        @else
            <div tabindex="0" role="region" aria-label="{{ __('admin.most_viewed') }}" class="table-wrapper">
                <table class="admin-responsive-table w-full text-start text-sm">
                    <thead class="bg-slate-50 text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">{{ __('admin.name') }}</th>
                            <th scope="col" class="px-5 py-3.5">{{ __('admin.sku') }}</th>
                            <th scope="col" class="px-5 py-3.5">{{ __('admin.brand') }}</th>
                            <th scope="col" class="px-5 py-3.5">{{ __('admin.view_count') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($mostViewedProducts as $product)
                            <tr>
                                <td data-label="{{ __('admin.name') }}" class="px-5 py-3.5 font-bold text-slate-900">{{ $product->name }}</td>
                                <td data-label="{{ __('admin.sku') }}" dir="ltr" class="px-5 py-3.5 text-left font-mono text-xs text-slate-600">{{ $product->sku }}</td>
                                <td data-label="{{ __('admin.brand') }}" class="px-5 py-3.5 text-slate-700">{{ $product->brand->name }}</td>
                                <td data-label="{{ __('admin.view_count') }}" class="px-5 py-3.5 font-bold tabular-nums text-cyan-800">{{ number_format($product->product_views_count) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
