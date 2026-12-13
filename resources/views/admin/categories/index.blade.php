@extends('layouts.admin')
@section('title', __('admin.categories_title'))
@section('heading', __('admin.categories_title'))
@section('actions')@can('create', App\Models\Category::class)<a href="{{ route('admin.categories.create') }}" class="admin-btn-primary">+ {{ __('admin.create') }}</a>@endcan @endsection
@section('content')
<div class="admin-card overflow-hidden">
    <div tabindex="0" role="region" aria-label="{{ __('admin.categories_title') }}" class="table-wrapper">
        <table class="admin-responsive-table w-full text-start text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.name') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.parent_category') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.sort_order') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.product_count') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.status') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($categories as $category)
                    <tr>
                        <td data-label="{{ __('admin.name') }}" class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                @if ($category->image)<img src="{{ Storage::url($category->image) }}" alt="" class="h-10 w-10 rounded-xl border border-slate-200 object-cover">@endif
                                <span class="font-bold text-slate-900">{{ $category->name }}</span>
                            </div>
                        </td>
                        <td data-label="{{ __('admin.parent_category') }}" class="px-5 py-3.5 text-slate-600">{{ $category->parent?->name ?? '—' }}</td>
                        <td data-label="{{ __('admin.sort_order') }}" class="px-5 py-3.5 tabular-nums text-slate-700">{{ $category->sort_order }}</td>
                        <td data-label="{{ __('admin.product_count') }}" class="px-5 py-3.5 font-bold tabular-nums text-slate-900">{{ $category->products_count }}</td>
                        <td data-label="{{ __('admin.status') }}" class="px-5 py-3.5"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $category->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $category->is_active ? __('admin.active') : __('admin.inactive') }}</span></td>
                        <td data-label="{{ __('admin.actions') }}" class="px-5 py-3.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                @can('update', $category)<a class="rounded-lg bg-cyan-50 px-2.5 py-1.5 text-xs font-bold text-cyan-800 transition hover:bg-cyan-100" href="{{ route('admin.categories.edit', $category) }}">{{ __('admin.edit') }}</a>@endcan
                                @can('delete', $category)
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100">{{ __('admin.delete') }}</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">{{ __('No results found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-5 py-4">{{ $categories->links() }}</div>
</div>
@endsection
