@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'w-full rounded-xl border-slate-300 shadow-sm focus:border-cyan-600 focus:ring-cyan-600']) }}>
