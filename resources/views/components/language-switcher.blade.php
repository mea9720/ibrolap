@props(['variant' => 'light'])

@php
    $current = app()->getLocale();
    $isDark = $variant === 'dark';
@endphp

<form method="POST" action="{{ route('locale.switch') }}" class="inline-flex items-center rounded-xl border p-0.5 {{ $isDark ? 'border-white/15 bg-white/5' : 'border-slate-200 bg-slate-100/80' }}" aria-label="{{ __('store.language') }}">
    @csrf
    <button
        type="submit"
        name="locale"
        value="ar"
        aria-label="{{ __('store.switch_to_ar') }}"
        aria-pressed="{{ $current === 'ar' ? 'true' : 'false' }}"
        class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-xs font-extrabold transition {{ $current === 'ar' ? ($isDark ? 'bg-white text-slate-950 shadow-sm' : 'bg-white text-slate-950 shadow-sm') : ($isDark ? 'text-slate-300 hover:text-white' : 'text-slate-600 hover:text-slate-950') }}"
    >
        AR
    </button>
    <button
        type="submit"
        name="locale"
        value="tr"
        aria-label="{{ __('store.switch_to_tr') }}"
        aria-pressed="{{ $current === 'tr' ? 'true' : 'false' }}"
        class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-xs font-extrabold transition {{ $current === 'tr' ? ($isDark ? 'bg-white text-slate-950 shadow-sm' : 'bg-white text-slate-950 shadow-sm') : ($isDark ? 'text-slate-300 hover:text-white' : 'text-slate-600 hover:text-slate-950') }}"
    >
        TR
    </button>
</form>
