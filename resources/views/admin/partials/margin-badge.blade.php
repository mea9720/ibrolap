@php
    $margin = \App\Support\Money::calculateMargin($sellingPrice, $costPrice);
    $profit = $margin['profit'];
    $badgeColor = match ($margin['status']) {
        'loss' => 'bg-rose-100 text-rose-800 ring-rose-200',
        'break_even', 'low' => 'bg-amber-100 text-amber-900 ring-amber-200',
        default => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
    };
    $formattedProfit = ($profit >= 0 ? '+$' : '-$').number_format(abs($profit), 2);
@endphp
<span dir="ltr" class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 font-mono text-[11px] font-extrabold ring-1 {{ $badgeColor }}">
    <span>{{ $formattedProfit }}</span>
    <span class="opacity-80">({{ number_format($margin['margin_percent'], 1) }}%)</span>
</span>
