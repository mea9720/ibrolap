@extends('layouts.admin')
@section('title', __('admin.suppliers_title'))
@section('heading', __('admin.suppliers_title'))
@section('actions')@can('create', App\Models\Supplier::class)<a href="{{ route('admin.suppliers.create') }}" class="admin-btn-primary">+ {{ __('admin.new_supplier') }}</a>@endcan @endsection
@section('content')
<search>
    <form method="GET" class="admin-card mb-5 flex flex-wrap items-center gap-3 p-4">
        <label for="supplier-search" class="visually-hidden">{{ __('admin.supplier_search') }}</label>
        <input id="supplier-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('admin.supplier_search') }}" class="min-w-60 flex-1 text-sm">
        <label for="supplier-status" class="visually-hidden">{{ __('admin.status') }}</label>
        <select id="supplier-status" name="status" class="min-w-40 text-sm">
            <option value="">{{ __('admin.all_suppliers') }}</option>
            <option value="active" @selected(request('status') === 'active')>{{ __('admin.active') }}</option>
            <option value="inactive" @selected(request('status') === 'inactive')>{{ __('admin.inactive') }}</option>
        </select>
        <button type="submit" class="admin-btn-secondary">{{ __('Search') }}</button>
    </form>
</search>

<div class="admin-card overflow-hidden">
    <div tabindex="0" role="region" aria-label="{{ __('admin.suppliers_title') }}" class="table-wrapper">
        <table class="admin-responsive-table w-full text-start text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.name') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.contact_person') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.phone') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.product_count') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.status') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($suppliers as $supplier)
                    @php($waUrl = $supplier->whatsappUrl())
                    <tr>
                        <td data-label="{{ __('admin.name') }}" class="px-5 py-3.5">
                            <a href="{{ route('admin.suppliers.show', $supplier) }}" class="font-bold text-slate-900 hover:text-cyan-800 hover:underline">{{ $supplier->name }}</a>
                            @if ($supplier->address)<p class="mt-0.5 text-xs text-slate-500">{{ $supplier->address }}</p>@endif
                        </td>
                        <td data-label="{{ __('admin.contact_person') }}" class="px-5 py-3.5 text-slate-700">{{ $supplier->contact_name ?: '—' }}</td>
                        <td data-label="{{ __('admin.phone') }}" class="px-5 py-3.5">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($supplier->phone)
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supplier->phone) }}" dir="ltr" class="font-mono text-xs font-bold text-slate-700 hover:text-cyan-800">{{ $supplier->phone }}</a>
                                @endif
                                @if ($waUrl)
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="inline-flex rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100">WhatsApp</a>
                                @endif
                                @if (!$supplier->phone && !$waUrl)<span class="text-slate-400">—</span>@endif
                            </div>
                        </td>
                        <td data-label="{{ __('admin.product_count') }}" class="px-5 py-3.5">
                            <a href="{{ route('admin.products.index', ['supplier_id' => $supplier->id]) }}" class="inline-flex rounded-full bg-cyan-50 px-3 py-1 text-xs font-extrabold tabular-nums text-cyan-900 hover:bg-cyan-100">{{ $supplier->products_count }}</a>
                        </td>
                        <td data-label="{{ __('admin.status') }}" class="px-5 py-3.5"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $supplier->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $supplier->is_active ? __('admin.active') : __('admin.inactive') }}</span></td>
                        <td data-label="{{ __('admin.actions') }}" class="px-5 py-3.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <a class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-200" href="{{ route('admin.suppliers.show', $supplier) }}">{{ __('admin.view_products') }}</a>
                                @can('update', $supplier)<a class="rounded-lg bg-cyan-50 px-2.5 py-1.5 text-xs font-bold text-cyan-800 transition hover:bg-cyan-100" href="{{ route('admin.suppliers.edit', $supplier) }}">{{ __('admin.edit') }}</a>@endcan
                                @can('delete', $supplier)
                                    <form method="POST" action="{{ route('admin.suppliers.destroy', $supplier) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100">{{ __('admin.delete') }}</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">{{ __('admin.no_suppliers') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-5 py-4">{{ $suppliers->links() }}</div>
</div>
@endsection
