@extends('layouts.admin')
@php($editing = $category->exists)
@section('title', $editing ? __('admin.edit').' · '.__('admin.categories_title') : __('admin.categories_title'))
@section('heading', $editing ? __('admin.edit').' · '.$category->name : __('admin.create').' · '.__('admin.categories_title'))
@section('actions')<a href="{{ route('admin.categories.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a>@endsection
@section('content')
<form method="POST" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data" class="admin-card max-w-3xl space-y-5 p-6">
    @csrf @if ($editing) @method('PUT') @endif
    <div class="grid gap-5 sm:grid-cols-2">
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.name') }}<input name="name" value="{{ old('name', $category->name) }}" required maxlength="255" class="mt-2 w-full" /></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.name_tr') }}<input name="name_tr" value="{{ old('name_tr', $category->name_tr) }}" maxlength="255" dir="ltr" class="mt-2 w-full" /></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.slug') }}<input name="slug" value="{{ old('slug', $category->slug) }}" maxlength="255" dir="ltr" class="mt-2 w-full text-left" /></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.parent_category') }}<select name="parent_id" class="mt-2 w-full"><option value="">{{ __('admin.no_parent') }}</option>@foreach ($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id) == $parent->id)>{{ $parent->name }}</option>@endforeach</select></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.sort_order') }}<input type="number" name="sort_order" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}" required dir="ltr" class="mt-2 w-full" /></label>
        <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">{{ __('admin.description') }}<textarea name="description" rows="3" class="mt-2 w-full">{{ old('description', $category->description) }}</textarea></label>
        <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">{{ __('admin.description_tr') }}<textarea name="description_tr" rows="3" dir="ltr" class="mt-2 w-full">{{ old('description_tr', $category->description_tr) }}</textarea></label>
        <label class="block text-sm font-semibold text-slate-700">{{ __('admin.image') }}<input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm file:me-3 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white" />@if ($category->image)<img src="{{ Storage::url($category->image) }}" alt="" class="mt-3 h-20 w-20 rounded-xl border border-slate-200 object-cover">@endif</label>
        <div class="flex min-h-11 items-center gap-2.5 pt-4"><input type="hidden" name="is_active" value="0"><input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-cyan-700"><label for="is_active" class="text-sm font-semibold text-slate-800">{{ __('admin.active') }}</label></div>
    </div>
    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5"><button type="submit" class="admin-btn-primary">{{ __('admin.save') }}</button><a href="{{ route('admin.categories.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a></div>
</form>
@endsection
