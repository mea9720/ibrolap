@extends('layouts.admin')
@section('title', __('admin.offers_title'))
@section('heading', __('admin.offers_title'))
@section('actions')@can('create', App\Models\Offer::class)<a href="{{ route('admin.offers.create') }}" class="admin-btn-primary">+ {{ __('admin.create_offer') }}</a>@endcan @endsection
@section('content')
<nav class="mb-5 flex flex-wrap gap-2" aria-label="{{ __('admin.filter_offers') }}">
    @foreach ([null => 'all_offers', 'active' => 'offer_status.active', 'scheduled' => 'offer_status.scheduled', 'expired' => 'offer_status.expired', 'cancelled' => 'offer_status.cancelled'] as $filter => $label)
        <a href="{{ route('admin.offers.index', $filter ? ['status' => $filter] : []) }}" @if($status === $filter) aria-current="page" @endif class="inline-flex min-h-10 items-center rounded-full border px-4 py-2 text-sm font-bold transition {{ $status === $filter ? 'border-slate-900 bg-slate-900 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-cyan-400 hover:bg-cyan-50' }}">{{ $label === 'all_offers' ? __('admin.all_offers') : __('admin.'.$label) }}</a>
    @endforeach
</nav>

<div class="admin-card overflow-hidden">
    <div tabindex="0" role="region" aria-label="{{ __('admin.offers_title') }}" class="table-wrapper">
        <table class="admin-responsive-table w-full text-start text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.product') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.regular_reference') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.offer_price') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.starts_at') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.expires_at') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.status') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($offers as $offer)
                    @php
                        $effectiveStatus = $offer->effectiveStatus();
                        $canCancelOffer = auth()->user()->can('cancel', $offer);
                        $badgeClasses = match ($effectiveStatus->value) {
                            'active' => 'bg-emerald-100 text-emerald-800',
                            'scheduled' => 'bg-indigo-100 text-indigo-800',
                            'cancelled' => 'bg-rose-100 text-rose-800',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <tr>
                        <td data-label="{{ __('admin.product') }}" class="px-4 py-3.5">
                            <a href="{{ route('admin.products.edit', $offer->product) }}" class="font-bold text-cyan-800 hover:underline">{{ $offer->product->name }}</a>
                            <span dir="ltr" class="mt-1 block font-mono text-xs text-slate-500">{{ $offer->product->sku }}</span>
                        </td>
                        <td data-label="{{ __('admin.regular_reference') }}" class="px-4 py-3.5 tabular-nums text-slate-500">${{ number_format((float) $offer->regular_price_snapshot, 2) }}</td>
                        <td data-label="{{ __('admin.offer_price') }}" class="px-4 py-3.5">
                            <span class="font-extrabold tabular-nums text-rose-700">${{ number_format((float) $offer->offer_price, 2) }}</span>
                            @php($minCost = $offer->product->lowestSupplierCost())
                            @if ($minCost !== null)
                                <div class="mt-1">
                                    @include('admin.partials.margin-badge', ['sellingPrice' => $offer->offer_price, 'costPrice' => $minCost])
                                </div>
                            @endif
                        </td>
                        <td data-label="{{ __('admin.starts_at') }}" dir="ltr" class="px-4 py-3.5 text-left font-mono text-xs text-slate-600">{{ $offer->starts_at->timezone('Asia/Riyadh')->format('Y-m-d H:i') }}</td>
                        <td data-label="{{ __('admin.expires_at') }}" dir="ltr" class="px-4 py-3.5 text-left font-mono text-xs text-slate-600">{{ $offer->expires_at->timezone('Asia/Riyadh')->format('Y-m-d H:i') }}</td>
                        <td data-label="{{ __('admin.status') }}" class="px-4 py-3.5"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $badgeClasses }}">{{ __('admin.offer_status.'.$effectiveStatus->value) }}</span></td>
                        <td data-label="{{ __('admin.actions') }}" class="px-4 py-3.5">
                            @if ($canCancelOffer)
                                <form method="POST" action="{{ route('admin.offers.cancel', $offer) }}" data-confirm="{{ __('admin.confirm_cancel_offer') }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100">{{ __('admin.cancel_offer') }}</button>
                                </form>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-12 text-center text-slate-500">{{ __('admin.no_offers') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-5 py-4">{{ $offers->links() }}</div>
</div>
@endsection
