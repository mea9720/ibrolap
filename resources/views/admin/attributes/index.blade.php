@extends('layouts.admin')
@section('title', __('admin.attributes_title'))
@section('heading', __('admin.attributes_title'))
@section('actions')@can('create', App\Models\Attribute::class)<a href="{{ route('admin.attributes.create') }}" class="admin-btn-primary">+ {{ __('admin.create') }}</a>@endcan @endsection
@section('content')
<div class="admin-card overflow-hidden">
    <div tabindex="0" role="region" aria-label="{{ __('admin.attributes_title') }}" class="table-wrapper">
        <table class="admin-responsive-table w-full text-start text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.name') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.slug') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.input_type') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.category') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.product_count') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($attributes as $attribute)
                    <tr>
                        <td data-label="{{ __('admin.name') }}" class="px-5 py-3.5 font-bold text-slate-900">{{ $attribute->name }}@if ($attribute->unit)<span class="me-1 font-normal text-slate-500">({{ $attribute->unit }})</span>@endif</td>
                        <td data-label="{{ __('admin.slug') }}" dir="ltr" class="px-5 py-3.5 text-left font-mono text-xs text-slate-600">{{ $attribute->slug }}</td>
                        <td data-label="{{ __('admin.input_type') }}" class="px-5 py-3.5"><span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">{{ __('admin.input_types.'.$attribute->input_type->value) }}</span></td>
                        <td data-label="{{ __('admin.category') }}" class="px-5 py-3.5 text-slate-600">{{ $attribute->categories->pluck('name')->join('، ') ?: '—' }}</td>
                        <td data-label="{{ __('admin.product_count') }}" class="px-5 py-3.5 font-bold tabular-nums text-slate-900">{{ $attribute->product_attribute_values_count }}</td>
                        <td data-label="{{ __('admin.actions') }}" class="px-5 py-3.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                @can('update', $attribute)<a class="rounded-lg bg-cyan-50 px-2.5 py-1.5 text-xs font-bold text-cyan-800 transition hover:bg-cyan-100" href="{{ route('admin.attributes.edit', $attribute) }}">{{ __('admin.edit') }}</a>@endcan
                                @can('delete', $attribute)
                                    <form method="POST" action="{{ route('admin.attributes.destroy', $attribute) }}" data-confirm="{{ __('admin.confirm_delete') }}">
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
    <div class="border-t border-slate-100 px-5 py-4">{{ $attributes->links() }}</div>
</div>
@endsection
