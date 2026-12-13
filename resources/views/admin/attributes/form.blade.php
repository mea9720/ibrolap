@extends('layouts.admin')
@php
    $editing = $attribute->exists;
    $selectedCategories = old('categories', $editing ? $attribute->categories->pluck('id')->all() : []);
    $requiredCategories = old('required_categories', $editing ? $attribute->categories->filter(fn ($category) => $category->pivot->is_required)->pluck('id')->all() : []);
    $inputType = old('input_type', $attribute->input_type?->value ?? 'text');
@endphp
@section('title', __('admin.attributes_title'))
@section('heading', $editing ? __('admin.edit').' · '.$attribute->name : __('admin.create').' · '.__('admin.attributes_title'))
@section('actions')<a href="{{ route('admin.attributes.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a>@endsection
@section('content')
<form method="POST" action="{{ $editing ? route('admin.attributes.update', $attribute) : route('admin.attributes.store') }}" class="admin-card max-w-4xl space-y-5 p-6">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="grid gap-5 sm:grid-cols-2">
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.name') }}<input name="name" value="{{ old('name', $attribute->name) }}" required maxlength="255" class="mt-2 w-full"></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.name_tr') }}<input name="name_tr" value="{{ old('name_tr', $attribute->name_tr) }}" maxlength="255" dir="ltr" class="mt-2 w-full"></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.slug') }}<input name="slug" value="{{ old('slug', $attribute->slug) }}" maxlength="255" dir="ltr" class="mt-2 w-full text-left"></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.input_type') }}<select name="input_type" class="mt-2 w-full">@foreach (['text', 'number', 'select', 'boolean'] as $type)<option value="{{ $type }}" @selected($inputType === $type)>{{ __('admin.input_types.'.$type) }}</option>@endforeach</select></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.unit') }}<input name="unit" value="{{ old('unit', $attribute->unit) }}" maxlength="40" class="mt-2 w-full"></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.options_hint') }}<input name="options" value="{{ old('options', implode(', ', $attribute->options ?? [])) }}" class="mt-2 w-full"><span class="mt-1.5 block text-xs font-normal text-slate-500">{{ __('admin.options_hint') }}</span></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.sort_order') }}<input type="number" name="sort_order" min="0" value="{{ old('sort_order', $attribute->sort_order ?? 0) }}" required dir="ltr" class="mt-2 w-full"></label>

        <fieldset class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4 sm:col-span-2">
            <legend class="px-2 text-sm font-extrabold text-slate-900">{{ __('admin.select_categories') }}</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories as $category)
                    <label class="flex min-h-10 items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked(in_array($category->id, $selectedCategories)) class="h-4 w-4 rounded border-slate-300 text-cyan-700">
                        <span>{{ $category->name }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4 sm:col-span-2">
            <legend class="px-2 text-sm font-extrabold text-slate-900">{{ __('admin.required_categories') }}</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories as $category)
                    <label class="flex min-h-10 items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="required_categories[]" value="{{ $category->id }}" @checked(in_array($category->id, $requiredCategories)) class="h-4 w-4 rounded border-slate-300 text-cyan-700">
                        <span>{{ $category->name }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="flex min-h-11 items-center gap-2.5">
            <input type="hidden" name="is_filterable" value="0">
            <input id="is_filterable" type="checkbox" name="is_filterable" value="1" @checked(old('is_filterable', $attribute->is_filterable ?? false)) class="h-4 w-4 rounded border-slate-300 text-cyan-700">
            <label for="is_filterable" class="text-sm font-semibold text-slate-800">{{ __('admin.filterable') }}</label>
        </div>
    </div>
    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5"><button type="submit" class="admin-btn-primary">{{ __('admin.save') }}</button><a href="{{ route('admin.attributes.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a></div>
</form>
@endsection
