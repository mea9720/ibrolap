@extends('layouts.admin')
@php
    $specValues = old('specifications', $specifications->all());
    $initialCategory = old('category_id', $product->category_id);
    $statusCondition = old('condition_status', $product->condition_status?->value ?? 'new');
    $statusAvailability = old('availability_status', $product->availability_status?->value ?? 'available');
@endphp
@section('title', $isCreate ? __('admin.new_product') : __('admin.edit_product'))
@section('heading', $isCreate ? __('admin.new_product') : __('admin.edit_product').' · '.$product->name)
@section('actions')<a href="{{ route('admin.products.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a>@endsection
@section('content')
<div x-data="catalogSpecifications(@js($categorySpecifications), @js($initialCategory), @js($specValues))" class="space-y-6">
    <form method="POST" action="{{ $isCreate ? route('admin.products.store') : route('admin.products.update', $product) }}" @if ($isCreate) enctype="multipart/form-data" @endif class="admin-card space-y-6 p-6">
        @csrf @if (!$isCreate) @method('PUT') @endif
        <section>
            <h2 class="mb-5 border-b border-slate-100 pb-3 text-lg font-extrabold text-slate-950">{{ __('admin.product_details') }}</h2>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.name') }}<input name="name" value="{{ old('name', $product->name) }}" required maxlength="255" class="mt-2 w-full"></label>
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.name_tr') }}<input name="name_tr" value="{{ old('name_tr', $product->name_tr) }}" maxlength="255" dir="ltr" class="mt-2 w-full"></label>
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.slug') }}<input name="slug" value="{{ old('slug', $product->slug) }}" maxlength="255" dir="ltr" class="mt-2 w-full text-left"></label>
                <div>
                    <label class="block text-sm font-semibold text-slate-700">{{ __('admin.sku') }}<input value="{{ $isCreate ? '' : $product->sku }}" placeholder="{{ $isCreate ? __('admin.sku_generated_on_save') : '' }}" readonly dir="ltr" class="mt-2 w-full bg-slate-50 text-left text-slate-600"></label>
                    <p class="mt-1.5 text-xs text-slate-500">{{ __('admin.sku_auto_note') }}</p>
                </div>
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.model') }}<input name="model" value="{{ old('model', $product->model) }}" maxlength="255" class="mt-2 w-full"></label>
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.category') }}
                    <select name="category_id" x-model="categoryId" @change="changeCategory($event.target.value)" required class="mt-2 w-full">
                        <option value="">{{ __('admin.category_required') }}</option>
                        @foreach ($categories as $category)<option value="{{ $category->id }}" @selected($initialCategory == $category->id)>{{ $category->name }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.brand') }}
                    <select name="brand_id" required class="mt-2 w-full">
                        <option value="">{{ __('admin.category_required') }}</option>
                        @foreach ($brands as $brand)<option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id) == $brand->id)>{{ $brand->name }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.condition') }}
                    <select name="condition_status" class="mt-2 w-full">@foreach (['new', 'used', 'refurbished'] as $value)<option value="{{ $value }}" @selected($statusCondition === $value)>{{ __('products.conditions.'.$value) }}</option>@endforeach</select>
                </label>
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.availability') }}
                    <select name="availability_status" class="mt-2 w-full">@foreach (['available', 'unavailable', 'coming_soon'] as $value)<option value="{{ $value }}" @selected($statusAvailability === $value)>{{ __('products.availability.'.$value) }}</option>@endforeach</select>
                </label>
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.warranty') }}<input name="warranty" value="{{ old('warranty', $product->warranty) }}" maxlength="255" class="mt-2 w-full"></label>
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.warranty_tr') }}<input name="warranty_tr" value="{{ old('warranty_tr', $product->warranty_tr) }}" maxlength="255" dir="ltr" class="mt-2 w-full"></label>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2 lg:col-span-3">{{ __('admin.short_description') }}<input name="short_description" value="{{ old('short_description', $product->short_description) }}" maxlength="1000" class="mt-2 w-full"></label>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2 lg:col-span-3">{{ __('admin.short_description_tr') }}<input name="short_description_tr" value="{{ old('short_description_tr', $product->short_description_tr) }}" maxlength="1000" dir="ltr" class="mt-2 w-full"></label>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2 lg:col-span-3">{{ __('admin.description_long') }}<textarea name="description" rows="4" class="mt-2 w-full">{{ old('description', $product->description) }}</textarea></label>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2 lg:col-span-3">{{ __('admin.description_long_tr') }}<textarea name="description_tr" rows="4" dir="ltr" class="mt-2 w-full">{{ old('description_tr', $product->description_tr) }}</textarea></label>
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.seo_title') }}<input name="meta_title" value="{{ old('meta_title', $product->meta_title) }}" maxlength="255" class="mt-2 w-full"></label>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">{{ __('admin.seo_description') }}<textarea name="meta_description" rows="2" maxlength="500" class="mt-2 w-full">{{ old('meta_description', $product->meta_description) }}</textarea></label>
                <div class="flex min-h-11 items-center gap-2.5">
                    <input type="hidden" name="is_featured" value="0">
                    <input id="is_featured" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured ?? false)) class="h-4 w-4 rounded border-slate-300 text-cyan-700">
                    <label for="is_featured" class="text-sm font-semibold text-slate-800">{{ __('admin.featured') }}</label>
                </div>
            </div>
        </section>

        @if ($isCreate)
            <section class="rounded-2xl border border-cyan-200 bg-cyan-50/50 p-5">
                <h2 class="text-base font-extrabold text-slate-950">{{ __('admin.initial_price') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('admin.initial_price_note') }}</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-700">{{ __('admin.initial_price') }}<input type="number" step="0.01" min="0" name="price" value="{{ old('price') }}" required dir="ltr" class="mt-2 w-full bg-white" /></label>
                    <label class="block text-sm font-semibold text-slate-700">{{ __('admin.price_reason') }}<input name="reason" value="{{ old('reason', 'Initial product price') }}" maxlength="255" class="mt-2 w-full bg-white" /></label>
                </div>
            </section>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-slate-50/50 p-5">
            <h2 class="mb-4 text-lg font-extrabold text-slate-950">{{ __('admin.specifications') }}</h2>
            <template x-if="attributes.length === 0"><p class="text-sm text-slate-500">{{ __('admin.no_attributes_for_category') }}</p></template>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="attribute in attributes" :key="attribute.id">
                    <label class="block text-sm font-semibold text-slate-700">
                        <span x-text="attribute.name"></span>
                        <span x-show="attribute.unit" class="text-slate-500" x-text="' (' + attribute.unit + ')' "></span>
                        <template x-if="attribute.type === 'select'">
                            <select :name="'specifications[' + attribute.id + ']'" x-model="values[attribute.id]" :required="attribute.required" class="mt-2 w-full bg-white">
                                <option value="">—</option>
                                <template x-for="option in attribute.options" :key="option"><option :value="option" x-text="option"></option></template>
                            </select>
                        </template>
                        <template x-if="attribute.type === 'boolean'">
                            <select :name="'specifications[' + attribute.id + ']'" x-model="values[attribute.id]" :required="attribute.required" class="mt-2 w-full bg-white">
                                <option value="">—</option>
                                <option value="1">{{ __('Yes') }}</option>
                                <option value="0">{{ __('No') }}</option>
                            </select>
                        </template>
                        <template x-if="attribute.type === 'text' && attribute.options.length > 0">
                            <div>
                                <input type="text" :name="'specifications[' + attribute.id + ']'" :list="'specification-options-' + attribute.id" x-model="values[attribute.id]" :required="attribute.required" class="mt-2 w-full bg-white">
                                <datalist :id="'specification-options-' + attribute.id"><template x-for="option in attribute.options" :key="option"><option :value="option"></option></template></datalist>
                            </div>
                        </template>
                        <template x-if="(attribute.type === 'text' && attribute.options.length === 0) || attribute.type === 'number'">
                            <input :type="attribute.type === 'number' ? 'number' : 'text'" :step="attribute.type === 'number' ? 'any' : null" :name="'specifications[' + attribute.id + ']'" x-model="values[attribute.id]" :required="attribute.required" class="mt-2 w-full bg-white">
                        </template>
                    </label>
                </template>
            </div>
        </section>

        @php
            $linkedSuppliers = $product->exists ? $product->suppliers->keyBy('id') : collect();
            $selectedSupplierIds = collect(old('suppliers', $linkedSuppliers->keys()->all()))->map(fn ($id) => (int) $id)->all();
            $currentSellingPrice = $isCreate ? (float) old('price', 0) : (float) ($product->productPrice?->price ?? 0);
        @endphp
        <section
            x-data="{
                sellingPrice: Number(@js($currentSellingPrice)),
                init() {
                    const priceInput = document.querySelector('input[name=price]');
                    if (priceInput) {
                        priceInput.addEventListener('input', () => {
                            this.sellingPrice = Number(priceInput.value || 0);
                        });
                    }
                }
            }"
            class="rounded-2xl border border-amber-200 bg-amber-50/40 p-5"
        >
            <input type="hidden" name="suppliers_present" value="1">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-950">{{ __('admin.suppliers_for_product') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-600">{{ __('admin.suppliers_internal_note') }}</p>
                </div>
                @can('create', App\Models\Supplier::class)
                    <a href="{{ route('admin.suppliers.create') }}" target="_blank" rel="noopener" class="rounded-xl border border-amber-300 bg-white px-3 py-1.5 text-xs font-bold text-amber-900 transition hover:bg-amber-100">+ {{ __('admin.new_supplier') }}</a>
                @endcan
            </div>

            @if ($suppliers->isEmpty())
                <p class="text-sm text-slate-600">{{ __('admin.no_suppliers_yet') }}</p>
            @else
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($suppliers as $supplier)
                        @php
                            $isChecked = in_array($supplier->id, $selectedSupplierIds, true);
                            $pivot = $linkedSuppliers->get($supplier->id)?->pivot;
                            $costValue = old("supplier_details.{$supplier->id}.cost_price", $pivot?->cost_price);
                            $notesValue = old("supplier_details.{$supplier->id}.notes", $pivot?->notes);
                        @endphp
                        <div x-data="{ checked: @json($isChecked), cost: @js($costValue ?? '') }" class="rounded-xl border bg-white p-3.5 transition" :class="checked ? 'border-amber-400 ring-1 ring-amber-200' : 'border-slate-200'">
                            <label class="flex cursor-pointer items-start justify-between gap-3">
                                <span class="flex items-start gap-2.5">
                                    <input type="checkbox" name="suppliers[]" value="{{ $supplier->id }}" x-model="checked" @checked($isChecked) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-amber-600">
                                    <span>
                                        <span class="block text-sm font-bold text-slate-900">{{ $supplier->name }}</span>
                                        @if ($supplier->contact_name || $supplier->phone)
                                            <span class="mt-0.5 block text-xs text-slate-500">
                                                {{ $supplier->contact_name }}@if ($supplier->contact_name && $supplier->phone) · @endif
                                                @if ($supplier->phone)<span dir="ltr">{{ $supplier->phone }}</span>@endif
                                            </span>
                                        @endif
                                    </span>
                                </span>
                                @if (! $supplier->is_active)
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600">{{ __('admin.inactive') }}</span>
                                @endif
                            </label>
                            <div x-show="checked" x-cloak class="mt-3 grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-2">
                                <label class="block text-xs font-semibold text-slate-600">
                                    {{ __('admin.supplier_cost_price') }}
                                    <input type="number" step="0.01" min="0" name="supplier_details[{{ $supplier->id }}][cost_price]" x-model="cost" value="{{ $costValue }}" dir="ltr" placeholder="0.00" class="mt-1 w-full bg-slate-50 text-xs">
                                </label>
                                <label class="block text-xs font-semibold text-slate-600">
                                    {{ __('admin.supplier_notes') }}
                                    <input type="text" name="supplier_details[{{ $supplier->id }}][notes]" value="{{ $notesValue }}" maxlength="500" class="mt-1 w-full bg-slate-50 text-xs">
                                </label>
                                <template x-if="sellingPrice > 0 && cost !== '' && Number(cost) >= 0">
                                    @php($marginTitle = __('admin.profit_margin'))
                                    <div class="flex items-center justify-between rounded-lg px-2.5 py-1.5 text-xs font-bold sm:col-span-2"
                                        :class="(sellingPrice - Number(cost)) < 0 ? 'bg-rose-50 text-rose-800' : (((sellingPrice - Number(cost)) / sellingPrice) * 100 < 5 ? 'bg-amber-50 text-amber-900' : 'bg-emerald-50 text-emerald-800')">
                                        <span>{{ $marginTitle }}</span>
                                        <span dir="ltr" class="font-mono" x-text="((sellingPrice - Number(cost)) >= 0 ? '+$' : '-$') + Math.abs(sellingPrice - Number(cost)).toFixed(2) + ' (' + (((sellingPrice - Number(cost)) / sellingPrice) * 100).toFixed(1) + '%)'"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($isCreate)
            <section class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/50 p-5">
                <h2 class="text-lg font-extrabold text-slate-950">{{ __('admin.product_images') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('admin.create_images_note') }}</p>
                <label class="mt-4 block text-sm font-semibold text-slate-700">{{ __('admin.upload_images') }}<input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="mt-2 block w-full text-sm file:me-3 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-cyan-700"></label>
                <p class="mt-2 text-xs text-slate-500">{{ __('admin.images_webp_note') }}</p>
            </section>
        @endif

        <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5">
            <button type="submit" class="admin-btn-primary">{{ __('admin.save') }}</button>
            <a href="{{ route('admin.products.index') }}" class="admin-btn-secondary">{{ __('admin.cancel') }}</a>
        </div>
    </form>

    @if (!$isCreate)
        <section class="admin-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-950">{{ __('admin.price') }}</h2>
                    <p class="mt-2 text-2xl font-extrabold tabular-nums text-slate-950">{{ $product->productPrice ? '$'.number_format((float) $product->productPrice->price, 2) : __('admin.initial_price_missing') }}</p>
                </div>
                @can('viewPriceHistory', $product)<a href="{{ route('admin.products.price-history', $product) }}" class="admin-btn-secondary">{{ __('admin.price_history') }}</a>@endcan
            </div>
            @can('updatePrice', $product)
                <form method="POST" action="{{ route('admin.products.price.update', $product) }}" class="mt-5 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-3">
                    @csrf @method('PUT')
                    <label class="block text-sm font-semibold text-slate-700">{{ __('admin.price_usd') }}<input type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->productPrice?->price) }}" required dir="ltr" class="mt-2 w-full"></label>
                    <label class="block text-sm font-semibold text-slate-700">{{ __('admin.price_reason') }}<input name="reason" value="{{ old('reason') }}" maxlength="255" class="mt-2 w-full"></label>
                    <div class="flex items-end"><button type="submit" class="admin-btn-primary w-full sm:w-auto">{{ __('admin.update_price') }}</button></div>
                </form>
            @endcan
        </section>

        <section class="admin-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-950">{{ __('admin.product_images') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('admin.images_webp_note') }}</p>
                </div>
                @can('publish', $product)
                    <form method="POST" action="{{ route('admin.products.publication', $product) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="is_published" value="{{ $product->is_published ? 0 : 1 }}">
                        <button type="submit" class="min-h-11 rounded-xl px-5 py-2.5 text-sm font-bold transition {{ $product->is_published ? 'bg-amber-100 text-amber-900 hover:bg-amber-200' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">{{ $product->is_published ? __('admin.unpublish') : __('admin.publish') }}</button>
                    </form>
                @endcan
            </div>

            @if ($images->isEmpty())<p class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-medium text-amber-900">{{ __('admin.no_images') }}</p>@endif

            <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($images as $image)
                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                        <img src="{{ Storage::url($image->image_path) }}" alt="{{ $image->alt_text ?? $product->name }}" loading="lazy" class="h-48 w-full bg-slate-50 object-contain p-3">
                        <div class="space-y-3 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-sm font-medium text-slate-600">{{ $image->alt_text ?? $product->name }}</span>
                                @if ($image->is_primary)<span class="shrink-0 rounded-full bg-cyan-100 px-2.5 py-1 text-xs font-extrabold text-cyan-900">{{ __('admin.primary') }}</span>@endif
                            </div>
                            <form method="POST" action="{{ route('admin.products.images.replace', [$product, $image]) }}" enctype="multipart/form-data" class="space-y-2.5">
                                @csrf @method('PUT')
                                <input type="file" name="image" required accept="image/jpeg,image/png,image/webp" class="block w-full text-xs file:me-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:font-bold file:text-slate-700">
                                <input name="alt_text" value="{{ $image->alt_text }}" maxlength="255" placeholder="{{ __('admin.alt_text') }}" class="w-full text-sm">
                                <button type="submit" class="rounded-lg bg-cyan-50 px-3 py-1.5 text-xs font-bold text-cyan-800 hover:bg-cyan-100">{{ __('admin.replace') }}</button>
                            </form>
                            <div class="flex flex-wrap gap-2.5 border-t border-slate-100 pt-3">
                                @unless ($image->is_primary)
                                    <form method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200">{{ __('admin.set_primary') }}</button>
                                    </form>
                                @endunless
                                <form method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100">{{ __('admin.delete') }}</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($images->isNotEmpty())
                <div x-data="imageOrdering(@js($images->map(fn ($image) => ['id' => $image->id, 'label' => $image->alt_text ?: $product->name, 'url' => Storage::url($image->image_path), 'primary' => $image->is_primary])->values()))" class="mt-6 rounded-2xl border border-slate-200 p-4">
                    <h3 class="font-extrabold text-slate-900">{{ __('admin.reorder_images') }}</h3>
                    <form method="POST" action="{{ route('admin.products.images.reorder', $product) }}" class="mt-3">
                        @csrf @method('PATCH')
                        <template x-for="image in images" :key="image.id"><input type="hidden" name="image_ids[]" :value="image.id"></template>
                        <ol class="space-y-2">
                            <template x-for="(image, index) in images" :key="image.id">
                                <li class="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50 p-2.5">
                                    <span class="w-6 text-center text-xs font-bold text-slate-500" x-text="index + 1"></span>
                                    <img :src="image.url" :alt="image.label" class="h-10 w-10 rounded-lg bg-white object-contain">
                                    <span class="min-w-0 flex-1 truncate text-sm font-medium" x-text="image.label"></span>
                                    <button type="button" @click="move(index, -1)" :disabled="index === 0" aria-label="{{ __('admin.move_up') }}" class="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 bg-white font-bold disabled:opacity-30">↑</button>
                                    <button type="button" @click="move(index, 1)" :disabled="index === images.length - 1" aria-label="{{ __('admin.move_down') }}" class="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 bg-white font-bold disabled:opacity-30">↓</button>
                                </li>
                            </template>
                        </ol>
                        <button type="submit" class="admin-btn-secondary mt-3">{{ __('admin.save_order') }}</button>
                    </form>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.products.images.store', $product) }}" enctype="multipart/form-data" class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-slate-50/50 p-5">
                @csrf
                <label class="block text-sm font-semibold text-slate-700">{{ __('admin.upload_images') }}<input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required class="mt-2 block w-full text-sm file:me-3 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-cyan-700"></label>
                <label class="mt-4 block text-sm font-semibold text-slate-700">{{ __('admin.alt_text') }}<input name="alt_text" maxlength="255" class="mt-2 w-full bg-white"></label>
                <button type="submit" class="admin-btn-primary mt-4">{{ __('admin.upload_images') }}</button>
            </form>
        </section>
    @endif
</div>
<script>
    window.catalogSpecifications = (map, initialCategory, initialValues) => ({
        map, categoryId: String(initialCategory ?? ''), values: initialValues ?? {},
        get attributes() { return this.map[this.categoryId] ?? []; },
        changeCategory(id) { this.categoryId = String(id); this.values = {}; },
    });
    window.imageOrdering = (images) => ({
        images,
        move(index, direction) { const target = index + direction; if (target < 0 || target >= this.images.length) return; [this.images[index], this.images[target]] = [this.images[target], this.images[index]]; },
    });
</script>
@endsection
