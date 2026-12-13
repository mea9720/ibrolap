@extends('layouts.admin')
@section('title', __('admin.brands_title'))
@section('heading', __('admin.brands_title'))
@section('actions')@can('create', App\Models\Brand::class)<a href="{{ route('admin.brands.create') }}" class="admin-btn-primary">+ {{ __('admin.create') }}</a>@endcan @endsection
@section('content')
<div class="admin-card overflow-hidden">
    <div tabindex="0" role="region" aria-label="{{ __('admin.brands_title') }}" class="table-wrapper">
        <table class="admin-responsive-table w-full text-start text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.name') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.slug') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.product_count') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.status') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($brands as $brand)
                    <tr>
                        <td data-label="{{ __('admin.name') }}" class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                @if ($brand->logo)<img src="{{ Storage::url($brand->logo) }}" alt="" class="h-10 w-10 rounded-xl border border-slate-200 bg-slate-50 object-contain p-1">@endif
                                <span class="font-bold text-slate-900">{{ $brand->name }}</span>
                            </div>
                        </td>
                        <td data-label="{{ __('admin.slug') }}" dir="ltr" class="px-5 py-3.5 text-left font-mono text-xs text-slate-600">{{ $brand->slug }}</td>
                        <td data-label="{{ __('admin.product_count') }}" class="px-5 py-3.5 font-bold tabular-nums text-slate-900">{{ $brand->products_count }}</td>
                        <td data-label="{{ __('admin.status') }}" class="px-5 py-3.5"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $brand->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $brand->is_active ? __('admin.active') : __('admin.inactive') }}</span></td>
                        <td data-label="{{ __('admin.actions') }}" class="px-5 py-3.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                @can('update', $brand)<a class="rounded-lg bg-cyan-50 px-2.5 py-1.5 text-xs font-bold text-cyan-800 transition hover:bg-cyan-100" href="{{ route('admin.brands.edit', $brand) }}">{{ __('admin.edit') }}</a>@endcan
                                @can('delete', $brand)
                                    <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100">{{ __('admin.delete') }}</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-12 text-center text-slate-500">{{ __('No results found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-5 py-4">{{ $brands->links() }}</div>
</div>
@endsection
