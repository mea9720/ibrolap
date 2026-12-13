@extends('layouts.admin')
@section('title', $supplier->name.' · '.__('admin.suppliers_title'))
@section('heading', $supplier->name)
@section('actions')
    @can('update', $supplier)<a href="{{ route('admin.suppliers.edit', $supplier) }}" class="admin-btn-primary">{{ __('admin.edit') }}</a>@endcan
    <a href="{{ route('admin.suppliers.index') }}" class="admin-btn-secondary">{{ __('admin.suppliers_title') }}</a>
@endsection
@section('content')
@php($waUrl = $supplier->whatsappUrl())
<div class="space-y-6">
    <section class="admin-card grid gap-4 p-6 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <p class="text-xs font-bold text-slate-500">{{ __('admin.contact_person') }}</p>
            <p class="mt-1 font-bold text-slate-950">{{ $supplier->contact_name ?: '—' }}</p>
        </div>
        <div>
            <p class="text-xs font-bold text-slate-500">{{ __('admin.phone') }}</p>
            <div class="mt-1 flex flex-wrap items-center gap-2">
                @if ($supplier->phone)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supplier->phone) }}" dir="ltr" class="font-mono text-sm font-bold text-cyan-800 hover:underline">{{ $supplier->phone }}</a>
                @else
                    <span class="text-slate-400">—</span>
                @endif
                @if ($waUrl)
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="inline-flex rounded-lg bg-emerald-600 px-3 py-1 text-xs font-bold text-white hover:bg-emerald-700">WhatsApp</a>
                @endif
            </div>
        </div>
        <div>
            <p class="text-xs font-bold text-slate-500">{{ __('Email') }}</p>
            <p class="mt-1 text-sm font-medium text-slate-800">{{ $supplier->email ?: '—' }}</p>
        </div>
        <div>
            <p class="text-xs font-bold text-slate-500">{{ __('settings.address') }}</p>
            <p class="mt-1 text-sm text-slate-700">{{ $supplier->address ?: '—' }}</p>
        </div>
        @if ($supplier->notes)
            <div class="border-t border-slate-100 pt-4 sm:col-span-2 lg:col-span-4">
                <p class="text-xs font-bold text-slate-500">{{ __('admin.notes') }}</p>
                <p class="mt-1 text-sm text-slate-700">{{ $supplier->notes }}</p>
            </div>
        @endif
    </section>

    <section class="admin-card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-base font-extrabold text-slate-950">{{ __('admin.supplier_products') }} ({{ $products->total() }})</h2>
        </div>
        <div tabindex="0" role="region" aria-label="{{ __('admin.supplier_products') }}" class="table-wrapper">
            <table class="admin-responsive-table w-full text-start text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3.5">{{ __('admin.name') }}</th>
                        <th scope="col" class="px-4 py-3.5">{{ __('admin.sku') }}</th>
                        <th scope="col" class="px-4 py-3.5">{{ __('admin.brand') }}</th>
                        <th scope="col" class="px-4 py-3.5">{{ __('admin.price') }}</th>
                        <th scope="col" class="px-4 py-3.5">{{ __('admin.supplier_cost_price') }}</th>
                        <th scope="col" class="px-4 py-3.5">{{ __('admin.profit_margin') }}</th>
                        <th scope="col" class="px-4 py-3.5">{{ __('admin.notes') }}</th>
                        <th scope="col" class="px-4 py-3.5">{{ __('admin.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <tr>
                            <td data-label="{{ __('admin.name') }}" class="px-4 py-3.5 font-bold text-slate-900">{{ $product->name }}</td>
                            <td data-label="{{ __('admin.sku') }}" dir="ltr" class="px-4 py-3.5 text-left font-mono text-xs text-slate-600">{{ $product->sku }}</td>
                            <td data-label="{{ __('admin.brand') }}" class="px-4 py-3.5 text-slate-700">{{ $product->brand->name }}</td>
                            <td data-label="{{ __('admin.price') }}" class="px-4 py-3.5 font-bold tabular-nums text-slate-900">{{ $product->productPrice?->price ? '$'.number_format((float) $product->productPrice->price, 2) : '—' }}</td>
                            <td data-label="{{ __('admin.supplier_cost_price') }}" class="px-4 py-3.5 font-bold tabular-nums text-cyan-800">{{ $product->pivot->cost_price !== null ? '$'.number_format((float) $product->pivot->cost_price, 2) : '—' }}</td>
                            <td data-label="{{ __('admin.profit_margin') }}" class="px-4 py-3.5">
                                @if ($product->productPrice?->price && $product->pivot->cost_price !== null)
                                    @include('admin.partials.margin-badge', ['sellingPrice' => $product->productPrice->price, 'costPrice' => $product->pivot->cost_price])
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td data-label="{{ __('admin.notes') }}" class="px-4 py-3.5 text-slate-600">{{ $product->pivot->notes ?: '—' }}</td>
                            <td data-label="{{ __('admin.actions') }}" class="px-4 py-3.5">
                                @can('update', $product)<a href="{{ route('admin.products.edit', $product) }}" class="rounded-lg bg-cyan-50 px-2.5 py-1.5 text-xs font-bold text-cyan-800 hover:bg-cyan-100">{{ __('admin.edit') }}</a>@endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center text-slate-500">{{ __('admin.no_products') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $products->links() }}</div>
    </section>
</div>
@endsection
