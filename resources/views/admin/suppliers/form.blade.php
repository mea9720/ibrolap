@extends('layouts.admin')
@php($editing = $supplier->exists)
@section('title', $editing ? __('admin.edit').' · '.__('admin.suppliers_title') : __('admin.new_supplier'))
@section('heading', $editing ? __('admin.edit').' · '.$supplier->name : __('admin.new_supplier'))
@section('actions')<a href="{{ route('admin.suppliers.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a>@endsection
@section('content')
<form method="POST" action="{{ $editing ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}" class="admin-card max-w-3xl space-y-5 p-6">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="grid gap-5 sm:grid-cols-2">
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.name') }}<input name="name" value="{{ old('name', $supplier->name) }}" required maxlength="255" class="mt-2 w-full" /></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.contact_person') }}<input name="contact_name" value="{{ old('contact_name', $supplier->contact_name) }}" maxlength="255" class="mt-2 w-full" /></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.phone') }}<input name="phone" value="{{ old('phone', $supplier->phone) }}" maxlength="40" dir="ltr" class="mt-2 w-full" /></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.whatsapp_number_short') }}<input name="whatsapp" value="{{ old('whatsapp', $supplier->whatsapp) }}" maxlength="40" dir="ltr" placeholder="+905551234567" class="mt-2 w-full" /></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('Email') }}<input type="email" name="email" value="{{ old('email', $supplier->email) }}" maxlength="255" dir="ltr" class="mt-2 w-full" /></label>
        <div class="flex min-h-11 items-center gap-2.5 pt-6"><input type="hidden" name="is_active" value="0"><input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-cyan-700"><label for="is_active" class="text-sm font-semibold text-slate-800">{{ __('admin.active') }}</label></div>
        <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">{{ __('settings.address') }}<input name="address" value="{{ old('address', $supplier->address) }}" maxlength="1000" class="mt-2 w-full" /></label>
        <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">{{ __('admin.notes') }}<textarea name="notes" rows="3" maxlength="2000" class="mt-2 w-full">{{ old('notes', $supplier->notes) }}</textarea></label>
    </div>
    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5">
        <button type="submit" class="admin-btn-primary">{{ __('admin.save') }}</button>
        <a href="{{ route('admin.suppliers.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a>
    </div>
</form>
@endsection
