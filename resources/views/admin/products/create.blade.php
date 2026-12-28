@extends('layouts.dashboard')

@section('title', 'Add Product')

@section('content')
@php
    $brandsByCategory = $brands->groupBy('category_id')->map(function ($group) {
        return $group->map(fn ($b) => [
            'id' => $b->id,
            'name' => $b->name,
            'parent_id' => $b->parent_id,
        ])->values();
    });
@endphp

<div class="max-w-6xl mx-auto space-y-6 pb-10">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <h1 class="text-lg font-display font-bold text-[#111315]">Add New Product</h1>
            <p class="text-xs text-stone-500 mt-0.5">Configure product details, dual shipping pricing, inventory, and gallery images.</p>
        </div>
        <a href="{{ route('admin.products.index') }}"
           class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50 self-start sm:self-auto">
            <i class="fas fa-arrow-left text-[11px]"></i> Back to Products
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <div class="font-semibold mb-1">Please fix the following:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Left Column (8 cols) --}}
            <div class="lg:col-span-8 space-y-6">
                <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Product Information</h2>

                    <div>
                        <label for="name" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                            Product Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" required
                               placeholder="e.g., CeraVe Hydrating Cleanser 473ml"
                               class="w-full h-10 px-3 text-xs border {{ $errors->has('name') ? 'border-rose-400' : 'border-stone-200' }} rounded-lg focus:outline-none focus:border-[#C5A059]">
                        @error('name')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="description" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                            Description <span class="text-stone-400 font-normal">(Optional)</span>
                        </label>
                        <textarea name="description" id="description" rows="6"
                                  placeholder="Key ingredients, usage instructions, skin/hair type benefits..."
                                  class="w-full px-3 py-2.5 text-xs border {{ $errors->has('description') ? 'border-rose-400' : 'border-stone-200' }} rounded-lg focus:outline-none focus:border-[#C5A059]">{{ old('description') }}</textarea>
                        @error('description')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Product Images --}}
                <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4">
                    <div>
                        <h2 class="text-sm font-display font-semibold text-[#111315]">Product Gallery</h2>
                        <p class="text-[11px] text-stone-400 mt-0.5">First uploaded image becomes the main cover thumbnail. Max 30 MB per image (JPG, PNG, WebP).</p>
                    </div>

                    <label for="images"
                           class="flex flex-col items-center justify-center px-6 py-8 border border-dashed border-stone-300 rounded-xl cursor-pointer bg-stone-50/60 hover:bg-stone-50 hover:border-[#C5A059] transition-colors text-center">
                        <i class="fas fa-cloud-arrow-up text-2xl text-stone-400 mb-2"></i>
                        <span class="text-xs font-medium text-[#111315]">Click to choose images or drag &amp; drop</span>
                        <span class="text-[11px] text-stone-400 mt-1" id="upload-summary">Multiple files supported</span>
                        <input id="images" name="images[]" type="file" class="sr-only" multiple accept="image/*">
                    </label>

                    <div id="image-preview" class="hidden grid grid-cols-3 sm:grid-cols-4 gap-3"></div>
                    @error('images.*')<p class="text-[11px] text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Right Column (4 cols) --}}
            <div class="lg:col-span-4 space-y-6">
                {{-- Dual Pricing & Shipping --}}
                <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4"
                     x-data="{
                        shippingType: '{{ old('shipping_type', 'standard_only') }}',
                        stdPrice: '{{ old('standard_price', '') }}',
                        expPrice: '{{ old('express_price', '') }}',
                        get displayPrice() {
                            const s = parseFloat(this.stdPrice) || 0;
                            const e = parseFloat(this.expPrice) || 0;
                            if ((this.shippingType === 'standard_only' || this.shippingType === 'both') && s > 0) return s;
                            return e;
                        },
                        fmt(n) { return new Intl.NumberFormat('en-US').format(Math.round(n || 0)); }
                     }">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Pricing &amp; Shipping Tier</h2>

                    <div>
                        <label for="shipping_type" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                            Shipping Option <span class="text-rose-500">*</span>
                        </label>
                        <select name="shipping_type" id="shipping_type" x-model="shippingType" required
                                class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                            <option value="standard_only">Standard Only (7+ Days)</option>
                            <option value="express_only">Express Only (Fast Delivery)</option>
                            <option value="both">Both Options (Customer Chooses)</option>
                        </select>
                    </div>

                    <div x-show="shippingType === 'standard_only' || shippingType === 'both'">
                        <label for="standard_price" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                            Standard Price (RWF) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" name="standard_price" id="standard_price" x-model="stdPrice"
                               min="0" step="1" placeholder="0"
                               :disabled="shippingType === 'express_only'"
                               :required="shippingType === 'standard_only' || shippingType === 'both'"
                               class="w-full h-9 px-3 text-xs border {{ $errors->has('standard_price') ? 'border-rose-400' : 'border-stone-200' }} rounded-lg focus:outline-none focus:border-[#C5A059] tabular-nums">
                        @error('standard_price')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="shippingType === 'express_only' || shippingType === 'both'">
                        <label for="express_price" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                            Express Price (RWF) <span class="text-stone-400 font-normal">(Optional)</span>
                        </label>
                        <input type="number" name="express_price" id="express_price" x-model="expPrice"
                               min="0" step="1" placeholder="0"
                               class="w-full h-9 px-3 text-xs border {{ $errors->has('express_price') ? 'border-rose-400' : 'border-stone-200' }} rounded-lg focus:outline-none focus:border-[#C5A059] tabular-nums">
                        @error('express_price')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="rounded-lg bg-stone-50 border border-stone-200/70 p-3 flex items-center justify-between text-xs">
                        <span class="text-stone-500">Catalog Display Price</span>
                        <span class="font-bold text-[#111315] tabular-nums" x-text="fmt(displayPrice) + ' RWF'"></span>
                    </div>
                </div>

                {{-- Stock & Organization --}}
                <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Inventory &amp; Classification</h2>

                    <div>
                        <label for="stock" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                            Stock Quantity <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" name="stock" id="stock" value="{{ old('stock', 10) }}" min="0" required
                               class="w-full h-9 px-3 text-xs border {{ $errors->has('stock') ? 'border-rose-400' : 'border-stone-200' }} rounded-lg focus:outline-none focus:border-[#C5A059] tabular-nums">
                        @error('stock')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="category_id" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                            Category <span class="text-rose-500">*</span>
                        </label>
                        <select name="category_id" id="category_id" required
                                class="w-full h-9 px-3 text-xs border {{ $errors->has('category_id') ? 'border-rose-400' : 'border-stone-200' }} rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                            <option value="">Select category...</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('category_id') === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="brand_id" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                            Brand / Sub-brand <span class="text-stone-400 font-normal">(Optional)</span>
                        </label>
                        <select name="brand_id" id="brand_id" data-old-brand="{{ old('brand_id') }}" disabled
                                class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059] disabled:bg-stone-50 disabled:text-stone-400">
                            <option value="">Select a category first</option>
                        </select>
                        @error('brand_id')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Save CTA --}}
                <div class="bg-white border border-stone-200/90 rounded-xl p-5 flex flex-col gap-2.5">
                    <button type="submit" class="w-full h-10 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-semibold transition-colors">
                        <i class="fas fa-check mr-1.5 text-[#C5A059]"></i> Publish Product
                    </button>
                    <a href="{{ route('admin.products.index') }}" class="w-full h-9 inline-flex items-center justify-center rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">
                        Cancel
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const brandsByCategory = @json($brandsByCategory);
    const categorySelect = document.getElementById('category_id');
    const brandSelect = document.getElementById('brand_id');
    const oldBrandId = brandSelect.dataset.oldBrand ? parseInt(brandSelect.dataset.oldBrand, 10) : null;

    function populateBrands(categoryId) {
        brandSelect.innerHTML = '';
        const list = categoryId && brandsByCategory[categoryId] ? brandsByCategory[categoryId] : [];

        if (!categoryId || list.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = categoryId ? 'No brands in this category' : 'Select a category first';
            brandSelect.appendChild(opt);
            brandSelect.disabled = !categoryId;
            return;
        }

        const noneOpt = document.createElement('option');
        noneOpt.value = '';
        noneOpt.textContent = 'No brand';
        brandSelect.appendChild(noneOpt);

        const topLevel = list.filter(b => !b.parent_id);
        const childrenByParent = {};
        list.forEach(b => {
            if (b.parent_id) {
                if (!childrenByParent[b.parent_id]) childrenByParent[b.parent_id] = [];
                childrenByParent[b.parent_id].push(b);
            }
        });

        function addOption(brand, depth) {
            const opt = document.createElement('option');
            opt.value = brand.id;
            opt.textContent = (depth > 0 ? '— '.repeat(depth) : '') + brand.name;
            if (oldBrandId && brand.id === oldBrandId) opt.selected = true;
            brandSelect.appendChild(opt);
            (childrenByParent[brand.id] || []).forEach(c => addOption(c, depth + 1));
        }

        topLevel.forEach(b => addOption(b, 0));
        brandSelect.disabled = false;
    }

    categorySelect?.addEventListener('change', function () {
        populateBrands(this.value || null);
    });
    if (categorySelect?.value) populateBrands(categorySelect.value);

    const imagesInput = document.getElementById('images');
    const previewGrid = document.getElementById('image-preview');
    const uploadSummary = document.getElementById('upload-summary');

    imagesInput?.addEventListener('change', function (e) {
        const files = Array.from(e.target.files || []);
        previewGrid.innerHTML = '';
        if (!files.length) {
            previewGrid.classList.add('hidden');
            uploadSummary.textContent = 'Multiple files supported';
            return;
        }
        uploadSummary.textContent = `${files.length} file(s) selected`;
        files.forEach(file => {
            if (!file.type.startsWith('image/')) return;
            const reader = new FileReader();
            reader.onload = ev => {
                const div = document.createElement('div');
                div.className = 'rounded-lg overflow-hidden border border-stone-200 bg-stone-50 aspect-square';
                div.innerHTML = `<img src="${ev.target.result}" class="w-full h-full object-cover" alt="">`;
                previewGrid.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
        previewGrid.classList.remove('hidden');
    });
});
</script>
@endsection
