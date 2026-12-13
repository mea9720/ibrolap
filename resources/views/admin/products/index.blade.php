@extends('layouts.admin')
@section('title', __('admin.products_title'))
@section('heading', __('admin.products_title'))
@section('actions')@can('create', App\Models\Product::class)<a href="{{ route('admin.products.create') }}" class="admin-btn-primary">+ {{ __('admin.new_product') }}</a>@endcan @endsection
@section('content')
<search>
    <form method="GET" class="admin-card mb-5 flex flex-wrap items-center gap-3 p-4">
        <label for="admin-product-search" class="visually-hidden">{{ __('admin.search') }}</label>
        <input id="admin-product-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('admin.search') }}" class="min-w-60 flex-1 text-sm">
        <label for="admin-product-status" class="visually-hidden">{{ __('admin.status') }}</label>
        <select id="admin-product-status" name="status" class="min-w-44 text-sm">
            <option value="">{{ __('admin.all_products') }}</option>
            <option value="published" @selected(request('status') === 'published')>{{ __('admin.published') }}</option>
            <option value="draft" @selected(request('status') === 'draft')>{{ __('admin.draft') }}</option>
            <option value="trashed" @selected(request('status') === 'trashed')>{{ __('admin.trashed') }}</option>
        </select>
        <label for="admin-product-supplier" class="visually-hidden">{{ __('admin.suppliers_col') }}</label>
        <select id="admin-product-supplier" name="supplier_id" class="min-w-44 text-sm">
            <option value="">{{ __('admin.all_suppliers_filter') }}</option>
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((int) request('supplier_id') === $supplier->id)>{{ $supplier->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="admin-btn-secondary">{{ __('Search') }}</button>
    </form>
</search>

<div class="admin-card overflow-hidden">
    <div tabindex="0" role="region" aria-label="{{ __('admin.products_title') }}" class="table-wrapper">
        <table class="admin-responsive-table w-full text-start text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.name') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.sku') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.category') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.brand') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.suppliers_col') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.price') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.profit_margin') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.status') }}</th>
                    <th scope="col" class="px-4 py-3.5">{{ __('admin.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($products as $product)
                    <tr>
                        <td data-label="{{ __('admin.name') }}" class="px-4 py-3.5">
                            <div class="flex items-center gap-3">
                                @if ($product->primaryImage)
                                    <img src="{{ Storage::url($product->primaryImage->image_path) }}" alt="" loading="lazy" class="h-12 w-12 shrink-0 rounded-xl border border-slate-200 bg-slate-50 object-contain p-0.5">
                                @endif
                                <span class="font-bold text-slate-900">
                                    {{ $product->name }}
                                    @if ($product->trashed())<span class="me-2 rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-bold text-rose-800">{{ __('admin.trashed') }}</span>@endif
                                </span>
                            </div>
                        </td>
                        <td data-label="{{ __('admin.sku') }}" dir="ltr" class="px-4 py-3.5 text-left font-mono text-xs text-slate-600">{{ $product->sku }}</td>
                        <td data-label="{{ __('admin.category') }}" class="px-4 py-3.5 text-slate-700">{{ $product->category->name }}</td>
                        <td data-label="{{ __('admin.brand') }}" class="px-4 py-3.5 text-slate-700">{{ $product->brand->name }}</td>
                        <td data-label="{{ __('admin.suppliers_col') }}" class="px-4 py-3.5">
                            @if ($product->suppliers->isEmpty())
                                <span class="text-xs text-slate-400">—</span>
                            @else
                                <div class="flex flex-col gap-1.5">
                                    @foreach ($product->suppliers as $supplier)
                                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                            <a href="{{ route('admin.suppliers.show', $supplier) }}" class="rounded-md bg-amber-50 px-2 py-0.5 font-bold text-amber-900 hover:bg-amber-100">{{ $supplier->name }}</a>
                                            @if ($supplier->pivot?->cost_price)
                                                <span dir="ltr" class="font-mono text-[11px] font-semibold text-slate-500">${{ number_format((float) $supplier->pivot->cost_price, 2) }}</span>
                                                @if ($product->productPrice?->price)
                                                    @include('admin.partials.margin-badge', ['sellingPrice' => $product->productPrice->price, 'costPrice' => $supplier->pivot->cost_price])
                                                @endif
                                            @endif
                                            @if ($supplier->phone)
                                                <a href="tel:{{ $supplier->phone }}" dir="ltr" class="text-[11px] font-semibold text-cyan-700 hover:underline">{{ $supplier->phone }}</a>
                                            @endif
                                            @if ($supplier->whatsappUrl())
                                                <a href="{{ $supplier->whatsappUrl() }}" target="_blank" rel="noopener" class="rounded bg-emerald-50 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100">WA</a>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td data-label="{{ __('admin.price') }}" class="px-4 py-3.5 font-extrabold tabular-nums text-slate-900">{{ $product->productPrice?->price ? '$'.number_format((float) $product->productPrice->price, 2) : '—' }}</td>
                        <td data-label="{{ __('admin.profit_margin') }}" class="px-4 py-3.5">
                            @php
                                $minCost = $product->lowestSupplierCost();
                                $maxCost = $product->highestSupplierCost();
                            @endphp
                            @if ($product->productPrice?->price && $minCost !== null)
                                <div class="flex flex-col items-start gap-1">
                                    @include('admin.partials.margin-badge', ['sellingPrice' => $product->productPrice->price, 'costPrice' => $minCost])
                                    @if ($maxCost !== null && $maxCost !== $minCost)
                                        <span class="text-[11px] text-slate-500">
                                            @include('admin.partials.margin-badge', ['sellingPrice' => $product->productPrice->price, 'costPrice' => $maxCost])
                                        </span>
                                    @endif
                                </div>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                        <td data-label="{{ __('admin.status') }}" class="px-4 py-3.5">
                            @if ($product->trashed())
                                <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-800">{{ __('admin.trashed') }}</span>
                            @elseif ($product->is_published)
                                <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">{{ __('admin.published') }}</span>
                            @else
                                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">{{ __('admin.draft') }}</span>
                            @endif
                        </td>
                        <td data-label="{{ __('admin.actions') }}" class="px-4 py-3.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                @if (!$product->trashed())
                                    @can('update', $product)<a href="{{ route('admin.products.edit', $product) }}" class="rounded-lg bg-cyan-50 px-2.5 py-1.5 text-xs font-bold text-cyan-800 transition hover:bg-cyan-100">{{ __('admin.edit') }}</a>@endcan
                                    @can('publish', $product)
                                        <form method="POST" action="{{ route('admin.products.publication', $product) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="is_published" value="{{ $product->is_published ? '0' : '1' }}">
                                            <button type="submit" class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-200">{{ $product->is_published ? __('admin.unpublish') : __('admin.publish') }}</button>
                                        </form>
                                    @endcan
                                    @can('delete', $product)
                                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100">{{ __('admin.delete') }}</button>
                                        </form>
                                    @endcan
                                @else
                                    @can('restore', $product)
                                        <form method="POST" action="{{ route('admin.products.restore', $product->id) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100">{{ __('admin.restore') }}</button>
                                        </form>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-5 py-12 text-center text-slate-500">{{ __('admin.no_products') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-5 py-4">{{ $products->links() }}</div>
</div>
@endsection
