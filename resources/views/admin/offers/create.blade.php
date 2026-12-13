@extends('layouts.admin')
@section('title', __('admin.create_offer'))
@section('heading', __('admin.create_offer'))
@section('actions')<a href="{{ route('admin.offers.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a>@endsection
@section('content')
<form method="POST" action="{{ route('admin.offers.store') }}" class="admin-card max-w-4xl space-y-6 p-6" x-data="offerPricePreview()" x-init="selectProduct($el.querySelector('[name=product_id]').selectedOptions[0])">
    @csrf
    <div class="grid gap-5 sm:grid-cols-2">
        <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">{{ __('admin.product') }}
            <select name="product_id" required x-on:change="selectProduct($event.target.selectedOptions[0])" class="mt-2 w-full">
                <option value="">{{ __('admin.choose_product') }}</option>
                @foreach ($products as $product)
                    @php
                        $supplierCosts = $product->supplierCosts();
                        $minCost = $product->lowestSupplierCost();
                        $maxCost = $product->highestSupplierCost();
                    @endphp
                    <option
                        value="{{ $product->id }}"
                        data-regular-price="{{ $product->productPrice->price }}"
                        data-min-cost="{{ $minCost !== null ? number_format($minCost, 2, '.', '') : '' }}"
                        data-max-cost="{{ $maxCost !== null ? number_format($maxCost, 2, '.', '') : '' }}"
                        data-supplier-costs='@json($supplierCosts)'
                        @selected(old('product_id') == $product->id)
                    >{{ $product->name }} · {{ $product->sku }} · ${{ number_format((float) $product->productPrice->price, 2) }}@if ($minCost !== null) · {{ __('admin.supplier_cost_short') }}: ${{ number_format($minCost, 2) }}@endif</option>
                @endforeach
            </select>
        </label>
        @if ($products->isEmpty())<p class="sm:col-span-2 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-medium text-amber-900">{{ __('admin.no_priced_products') }}</p>@endif
        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="text-xs font-bold text-slate-500">{{ __('admin.regular_reference') }}</span>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums text-slate-950" x-text="regularPrice > 0 ? '$' + regularPrice.toFixed(2) : '—'"></p>
                </div>
                <template x-if="hasCost">
                    <div>
                        <span class="text-xs font-bold text-slate-500">{{ __('admin.supplier_cost_summary') }}</span>
                        <p class="mt-1 text-lg font-extrabold tabular-nums text-slate-800" x-text="costRangeText"></p>
                    </div>
                </template>
            </div>
            <template x-if="supplierCosts.length > 0">
                <div class="mt-3 flex flex-wrap gap-2 border-t border-slate-200/80 pt-3">
                    <template x-for="sc in supplierCosts" :key="sc.supplier_id">
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-900">
                            <span x-text="sc.supplier_name"></span>
                            <span dir="ltr" class="font-mono text-amber-700" x-text="'$' + Number(sc.cost_price).toFixed(2)"></span>
                        </span>
                    </template>
                </div>
            </template>
        </div>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.offer_price') }} (USD)<input type="number" name="offer_price" x-model.number="offerPrice" min="0.01" step="0.01" max="9999999999.99" required dir="ltr" class="mt-2 w-full"></label>
        <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4">
            <p class="text-xs font-bold text-rose-800">{{ __('admin.discount_preview') }}</p>
            <p class="mt-2 text-lg font-extrabold tabular-nums text-rose-900"><span x-text="discountAmount"></span> · <span x-text="discountPercent"></span></p>
        </div>

        <template x-if="hasCost">
            <div class="rounded-2xl border p-4 sm:col-span-2" :class="marginPanelClass" role="status">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wide">{{ __('admin.offer_profit_preview') }}</p>
                        <p class="mt-1 text-xl font-extrabold tabular-nums" dir="ltr">
                            <span x-text="formattedMarginProfit"></span>
                            <span class="text-sm font-bold" x-text="formattedMarginPercent"></span>
                        </p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-extrabold" :class="marginBadgeClass" x-text="marginStatusLabel"></span>
                </div>
                <p x-show="marginWarningMessage !== ''" class="mt-2.5 text-sm font-bold" x-text="marginWarningMessage"></p>
            </div>
        </template>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.starts_at') }}<input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" dir="ltr" class="mt-2 w-full"><span class="mt-1.5 block text-xs font-normal text-slate-500">{{ __('admin.starts_at_hint') }}</span></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.duration_hours') }}<input type="number" name="duration_hours" min="1" max="87600" step="1" value="{{ old('duration_hours', 72) }}" required dir="ltr" class="mt-2 w-full"><span class="mt-1.5 block text-xs font-normal text-slate-500">{{ __('admin.duration_hint') }}</span></label>
    </div>
    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5">
        <button type="submit" @disabled($products->isEmpty()) class="admin-btn-primary disabled:cursor-not-allowed disabled:opacity-50">{{ __('admin.create_offer') }}</button>
        <a href="{{ route('admin.offers.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a>
    </div>
</form>
<script>
    window.offerPricePreview = () => ({
        regularPrice: 0,
        minCost: null,
        maxCost: null,
        supplierCosts: [],
        offerPrice: Number(@js(old('offer_price', 0))),
        selectProduct(option) {
            this.regularPrice = Number(option?.dataset.regularPrice || 0);
            this.minCost = option?.dataset.minCost !== '' && option?.dataset.minCost !== undefined ? Number(option.dataset.minCost) : null;
            this.maxCost = option?.dataset.maxCost !== '' && option?.dataset.maxCost !== undefined ? Number(option.dataset.maxCost) : null;
            try {
                this.supplierCosts = option?.dataset.supplierCosts ? JSON.parse(option.dataset.supplierCosts) : [];
            } catch {
                this.supplierCosts = [];
            }
        },
        get hasCost() { return this.minCost !== null; },
        get effectiveOfferPrice() {
            const val = Number(this.offerPrice || 0);
            return val > 0 ? val : this.regularPrice;
        },
        get costRangeText() {
            if (!this.hasCost) return '—';
            if (this.maxCost !== null && this.maxCost !== this.minCost) {
                return '$' + this.minCost.toFixed(2) + ' – $' + this.maxCost.toFixed(2);
            }
            return '$' + this.minCost.toFixed(2);
        },
        get marginProfit() {
            if (!this.hasCost) return 0;
            return this.effectiveOfferPrice - this.minCost;
        },
        get worstCaseProfit() {
            if (!this.hasCost) return 0;
            const high = this.maxCost !== null ? this.maxCost : this.minCost;
            return this.effectiveOfferPrice - high;
        },
        get marginPercent() {
            const sell = this.effectiveOfferPrice;
            return sell > 0 ? (this.marginProfit / sell) * 100 : 0;
        },
        get marginStatus() {
            if (!this.hasCost) return 'none';
            if (this.marginProfit < 0) return 'loss';
            if (this.worstCaseProfit < 0) return 'partial_loss';
            if (this.marginProfit === 0) return 'break_even';
            if (this.marginPercent < 5) return 'low';
            return 'healthy';
        },
        get formattedMarginProfit() {
            const p = this.marginProfit;
            return (p >= 0 ? '+$' : '-$') + Math.abs(p).toFixed(2);
        },
        get formattedMarginPercent() {
            return '(' + this.marginPercent.toFixed(1) + '%)';
        },
        get marginPanelClass() {
            return {
                loss: 'border-rose-300 bg-rose-50 text-rose-900',
                partial_loss: 'border-rose-300 bg-rose-50 text-rose-900',
                break_even: 'border-amber-300 bg-amber-50 text-amber-900',
                low: 'border-amber-300 bg-amber-50 text-amber-900',
                healthy: 'border-emerald-200 bg-emerald-50 text-emerald-900',
            }[this.marginStatus] || 'border-slate-200 bg-slate-50 text-slate-800';
        },
        get marginBadgeClass() {
            return {
                loss: 'bg-rose-600 text-white',
                partial_loss: 'bg-rose-600 text-white',
                break_even: 'bg-amber-500 text-white',
                low: 'bg-amber-500 text-white',
                healthy: 'bg-emerald-600 text-white',
            }[this.marginStatus] || 'bg-slate-200 text-slate-700';
        },
        get marginStatusLabel() {
            return {
                loss: @js(__('admin.margin_status_loss')),
                partial_loss: @js(__('admin.margin_status_loss')),
                break_even: @js(__('admin.margin_status_break_even')),
                low: @js(__('admin.margin_status_low')),
                healthy: @js(__('admin.margin_status_healthy')),
            }[this.marginStatus] || '';
        },
        get marginWarningMessage() {
            if (this.marginStatus === 'loss') return @js(__('admin.offer_margin_loss_warning'));
            if (this.marginStatus === 'partial_loss') return @js(__('admin.offer_margin_partial_loss_warning'));
            if (this.marginStatus === 'break_even') return @js(__('admin.offer_margin_break_even_warning'));
            if (this.marginStatus === 'low') return @js(__('admin.offer_margin_low_warning'));
            return '';
        },
        get discountAmount() { const value = this.regularPrice - Number(this.offerPrice || 0); return '$' + Math.max(0, value).toFixed(2); },
        get discountPercent() { return this.regularPrice > 0 ? (Math.max(0, this.regularPrice - Number(this.offerPrice || 0)) / this.regularPrice * 100).toFixed(2) + '%' : '—'; },
    });
</script>
@endsection
