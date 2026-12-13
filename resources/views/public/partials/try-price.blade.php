@php
    $estimatedTry = \App\Support\Money::estimateTry($usdAmount, ($settings ?? [])['usd_to_try_rate'] ?? null);
@endphp
@if ($estimatedTry !== null)
    <p class="{{ $class ?? 'mt-0.5 text-xs font-bold tabular-nums text-slate-600' }}">{{ __('store.approx_try', ['amount' => $estimatedTry]) }}</p>
@endif
