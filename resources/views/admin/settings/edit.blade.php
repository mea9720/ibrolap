@extends('layouts.admin')
@section('title', __('admin.settings_title'))
@section('heading', __('admin.settings_title'))
@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf @method('PUT')
    @foreach (['currency', 'general', 'social', 'homepage', 'appearance'] as $group)
        <section @if ($group === 'currency') id="currency-settings" @endif class="admin-card p-6">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <h2 class="text-lg font-extrabold text-slate-950">{{ __('admin.'.$group) }}</h2>
                @if ($group === 'currency')
                    <button
                        type="submit"
                        form="sync-exchange-rate-form"
                        onclick="document.getElementById('sync-margin-hidden').value = document.getElementById('setting-usd-to-try-safety-margin')?.value ?? '0';"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-cyan-700 px-4 text-xs font-extrabold text-white shadow-sm transition hover:bg-cyan-800"
                    >
                        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36M21 4v5h-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>{{ __('admin.sync_exchange_rate') }}</span>
                    </button>
                @endif
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ($fields as $key => $field)
                    @if ($field['group'] === $group)
                        <label class="block text-sm font-semibold text-slate-700 {{ in_array($key, ['address', 'homepage_description', 'homepage_description_tr', 'footer_content', 'footer_content_tr']) ? 'sm:col-span-2' : '' }}">{{ __($field['label']) }}
                            @if (in_array($key, ['address', 'homepage_description', 'homepage_description_tr', 'footer_content', 'footer_content_tr']))
                                <textarea name="settings[{{ $key }}]" rows="3" class="mt-2 w-full" @if (str_ends_with($key, '_tr')) dir="ltr" @endif>{{ old('settings.'.$key, $settings->get($key)?->value) }}</textarea>
                            @elseif (in_array($key, ['primary_color', 'accent_color']))
                                <input type="color" name="settings[{{ $key }}]" value="{{ old('settings.'.$key, $settings->get($key)?->value ?: ($key === 'primary_color' ? '#12304a' : '#1677ff')) }}" class="mt-2 h-11 w-full rounded-xl border border-slate-300 bg-white p-1">
                            @elseif ($key === 'usd_to_try_rate')
                                <input type="number" name="settings[{{ $key }}]" value="{{ old('settings.'.$key, $settings->get($key)?->value) }}" step="0.0001" min="0.0001" max="999999" placeholder="34.50" dir="ltr" class="mt-2 w-full">
                                <span class="mt-1.5 block text-xs font-normal text-slate-500">{{ __('settings.usd_to_try_rate_hint') }}</span>
                            @elseif ($key === 'usd_to_try_safety_margin')
                                <input id="setting-usd-to-try-safety-margin" type="number" name="settings[{{ $key }}]" value="{{ old('settings.'.$key, $settings->get($key)?->value ?? '0') }}" step="0.01" min="0" max="9999" placeholder="0.50" dir="ltr" class="mt-2 w-full">
                                <span class="mt-1.5 block text-xs font-normal text-slate-500">{{ __('settings.usd_to_try_safety_margin_hint') }}</span>
                            @else
                                <input name="settings[{{ $key }}]" value="{{ old('settings.'.$key, $settings->get($key)?->value) }}" maxlength="500" class="mt-2 w-full" @if (str_ends_with($key, '_url') || str_ends_with($key, '_tr') || in_array($key, ['whatsapp_number', 'contact_phone', 'business_email'])) dir="ltr" @endif>
                            @endif
                        </label>
                    @endif
                @endforeach
                @if ($group === 'general')
                    @foreach ($assets as $key => $label)
                        <label class="block text-sm font-semibold text-slate-700">{{ __($label) }}
                            <input type="file" name="assets[{{ $key }}]" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm file:me-3 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white">
                            @if ($settings->get($key)?->value)<img src="{{ Storage::url($settings->get($key)->value) }}" alt="" class="mt-3 h-16 max-w-40 rounded-xl border border-slate-200 bg-slate-50 object-contain p-1">@endif
                        </label>
                    @endforeach
                @endif
            </div>
        </section>
    @endforeach
    <div><button type="submit" class="admin-btn-primary px-6">{{ __('admin.save') }}</button></div>
</form>
<form id="sync-exchange-rate-form" method="POST" action="{{ route('admin.settings.exchange-rate.sync') }}" class="hidden">
    @csrf
    <input id="sync-margin-hidden" type="hidden" name="usd_to_try_safety_margin" value="{{ old('settings.usd_to_try_safety_margin', $settings->get('usd_to_try_safety_margin')?->value ?? '0') }}">
</form>
@endsection
