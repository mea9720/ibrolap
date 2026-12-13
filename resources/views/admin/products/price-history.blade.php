@extends('layouts.admin')
@section('title', __('admin.price_history'))
@section('heading', __('admin.price_history').' · '.$product->name)
@section('actions')<a href="{{ route('admin.products.edit', $product) }}" class="admin-btn-secondary">{{ __('admin.back_to_product') }}</a>@endsection
@section('content')
<div class="admin-card overflow-hidden">
    <div tabindex="0" role="region" aria-label="{{ __('admin.price_history') }}" class="table-wrapper">
        <table class="admin-responsive-table w-full text-start text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.changed_at') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.old_price') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.new_price') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.changed_by') }}</th>
                    <th scope="col" class="px-5 py-3.5">{{ __('admin.reason') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($histories as $history)
                    <tr>
                        <td data-label="{{ __('admin.changed_at') }}" dir="ltr" class="px-5 py-3.5 text-left font-mono text-xs text-slate-600">{{ $history->created_at->timezone('Asia/Riyadh')->format('Y-m-d H:i') }}</td>
                        <td data-label="{{ __('admin.old_price') }}" class="px-5 py-3.5 tabular-nums text-slate-500">{{ $history->old_price === null ? '—' : '$'.number_format((float) $history->old_price, 2) }}</td>
                        <td data-label="{{ __('admin.new_price') }}" class="px-5 py-3.5 font-extrabold tabular-nums text-slate-950">${{ number_format((float) $history->new_price, 2) }}</td>
                        <td data-label="{{ __('admin.changed_by') }}" class="px-5 py-3.5 text-slate-700">{{ $history->changedBy?->name ?? '—' }}</td>
                        <td data-label="{{ __('admin.reason') }}" class="px-5 py-3.5 text-slate-600">{{ $history->reason ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-12 text-center text-slate-500">{{ __('admin.no_price_history') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-5 py-4">{{ $histories->links() }}</div>
</div>
@endsection
