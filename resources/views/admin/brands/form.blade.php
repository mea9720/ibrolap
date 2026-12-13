@extends('layouts.admin')
@php($editing = $brand->exists)
@section('title', __('admin.brands_title'))
@section('heading', $editing ? __('admin.edit').' · '.$brand->name : __('admin.create').' · '.__('admin.brands_title'))
@section('actions')<a href="{{ route('admin.brands.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a>@endsection
@section('content')
<form method="POST" action="{{ $editing ? route('admin.brands.update', $brand) : route('admin.brands.store') }}" enctype="multipart/form-data" class="admin-card max-w-3xl space-y-5 p-6">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="grid gap-5 sm:grid-cols-2">
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.name') }}<input name="name" value="{{ old('name', $brand->name) }}" required maxlength="255" class="mt-2 w-full" /></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.slug') }}<input name="slug" value="{{ old('slug', $brand->slug) }}" maxlength="255" dir="ltr" class="mt-2 w-full text-left" /></label>
        <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">{{ __('admin.description') }}<textarea name="description" rows="4" class="mt-2 w-full">{{ old('description', $brand->description) }}</textarea></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.logo') }}<input type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm file:me-3 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white" />@if ($brand->logo)<img src="{{ Storage::url($brand->logo) }}" alt="" class="mt-3 h-16 w-24 rounded-xl border border-slate-200 bg-slate-50 object-contain p-1">@endif</label>
        <div class="flex min-h-11 items-center gap-2.5 pt-4"><input type="hidden" name="is_active" value="0"><input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-cyan-700"><label for="is_active" class="text-sm font-semibold text-slate-800">{{ __('admin.active') }}</label></div>
    </div>
    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5"><button type="submit" class="admin-btn-primary">{{ __('admin.save') }}</button><a href="{{ route('admin.brands.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a></div>
</form>
@endsection
