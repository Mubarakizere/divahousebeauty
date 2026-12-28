@extends('layouts.dashboard')

@section('title', 'Edit Product — ' . $product->name)

@section('content')
@php
    $rawImages = is_array($product->images) ? array_values(array_filter($product->images)) : [];
    $selectedBrandId = (int) old('brand_id', $product->brand_id);
@endphp

<div class="max-w-6xl mx-auto space-y-6 pb-10">

    {{-- Top Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.products.index') }}"
                   class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-stone-200 text-stone-500 hover:text-[#111315] hover:bg-stone-50 shrink-0">
                    <i class="fas fa-arrow-left text-xs"></i>
                </a>
                <h1 class="text-lg font-display font-bold text-[#111315] truncate">{{ $product->name }}</h1>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono bg-stone-100 text-stone-600">#{{ $product->id }}</span>
            </div>
            <div class="text-xs text-stone-500 mt-1 pl-10 flex flex-wrap items-center gap-3 tabular-nums">
                <span>Sold: <strong class="text-[#111315]">{{ number_format((int) ($product->units_sold ?? 0)) }}</strong></span>
                <span>·</span>
                <span>Reviews: <strong class="text-[#111315]">{{ number_format((int) ($product->reviews_count ?? 0)) }}</strong></span>
                <span>·</span>
                <span>Display Price: <strong class="text-[#111315]">{{ number_format($product->display_price, 0) }} RWF</strong></span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 pl-10 lg:pl-0 shrink-0">
            <a href="{{ route('product', $product->slug) }}" target="_blank"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700">
                <i class="fas fa-arrow-up-right-from-square text-[10px] text-stone-400"></i> Storefront
            </a>
            <form action="{{ route('admin.products.duplicate', $product) }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700">
                    <i class="fas fa-copy text-[11px] text-stone-400"></i> Duplicate
                </button>
            </form>
        </div>
    </div>

    {{-- Flash & Validation Alerts --}}
    @if(session('success'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">
            <div class="flex items-center gap-2"><i class="fas fa-circle-check text-emerald-600"></i><span>{{ session('success') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-900">
            <div class="flex items-center gap-2"><i class="fas fa-circle-exclamation text-rose-600"></i><span>{{ session('error') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-800"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Current Gallery Card (kept outside main form to avoid nested forms) --}}
    @if(count($rawImages) > 0)
        <div class="bg-white border border-stone-200/90 rounded-xl p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-display font-semibold text-[#111315]">Current Gallery ({{ count($rawImages) }})</h2>
                <span class="text-[11px] text-stone-400">Image #1 is used as the main storefront cover</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3">
                @foreach($rawImages as $index => $img)
                    <div class="rounded-xl border {{ $index === 0 ? 'border-[#C5A059] ring-1 ring-[#C5A059]/30' : 'border-stone-200' }} overflow-hidden bg-stone-50">
                        <div class="relative aspect-square">
                            <img src="{{ asset('storage/' . $img) }}" alt="Image {{ $index + 1 }}" class="w-full h-full object-cover">
                            @if($index === 0)
                                <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded bg-[#111315] text-[#E5C687] text-[9px] font-bold uppercase">Main</span>
                            @endif
                        </div>
                        <div class="px-2 py-1.5 bg-white border-t border-stone-100 flex items-center justify-between gap-1 text-[10px]">
                            @if($index > 0)
                                <form action="{{ route('admin.products.setMainImage', [$product, $index]) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="font-semibold text-[#A98643] hover:underline">Set Main</button>
                                </form>
                            @else
                                <span class="text-stone-400">#1 Cover</span>
                            @endif

                            <form action="{{ route('admin.products.deleteImage', [$product, $index]) }}" method="POST"
                                  onsubmit="return confirm('Remove this image permanently?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-semibold text-rose-600 hover:text-rose-800">Remove</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Main Edit Form --}}
    <form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Left Column --}}
            <div class="lg:col-span-8 space-y-6">
                <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Basic Information</h2>

                    <div>
                        <label for="name" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                            Product Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" id="name" value="{{ old('name', $product->name) }}" required
                               class="w-full h-10 px-3 text-xs border {{ $errors->has('name') ? 'border-rose-400' : 'border-stone-200' }} rounded-lg focus:outline-none focus:border-[#C5A059]">
                        @error('name')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="description" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                            Description <span class="text-stone-400 font-normal">(Optional)</span>
                        </label>
                        <textarea name="description" id="description" rows="6"
                                  class="w-full px-3 py-2.5 text-xs border {{ $errors->has('description') ? 'border-rose-400' : 'border-stone-200' }} rounded-lg focus:outline-none focus:border-[#C5A059]">{{ old('description', $product->description) }}</textarea>
                        @error('description')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Add More Images</h2>

                    <label for="images"
                           class="flex flex-col items-center justify-center px-6 py-6 border border-dashed border-stone-300 rounded-xl cursor-pointer bg-stone-50/60 hover:bg-stone-50 hover:border-[#C5A059] transition-colors text-center">
                        <i class="fas fa-images text-xl text-stone-400 mb-1.5"></i>
                        <span class="text-xs font-medium text-[#111315]">Choose new images to append</span>
                        <span class="text-[11px] text-stone-400 mt-0.5" id="upload-label">PNG, JPG, WebP up to 30 MB each</span>
                        <input type="file" id="images" name="images[]" multiple accept="image/*" class="sr-only">
                    </label>

                    <div id="new-previews" class="hidden space-y-2">
                        <div id="preview-grid" class="grid grid-cols-4 sm:grid-cols-6 gap-2"></div>
                        <button type="button" onclick="clearImages()" class="text-[11px] text-rose-600 hover:underline">Clear selected files</button>
                    </div>
                    @error('images.*')<p class="text-[11px] text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Right Column --}}
            <div class="lg:col-span-4 space-y-6">
                <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4"
                     x-data="{
                        shippingType: '{{ old('shipping_type', $product->shipping_type ?? 'express_only') }}',
                        stdPrice: '{{ old('standard_price', $product->standard_price) }}',
                        expPrice: '{{ old('express_price', $product->express_price) }}',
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
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Shipping Option</label>
                        <select name="shipping_type" x-model="shippingType" required
                                class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                            <option value="express_only">Express Only</option>
                            <option value="standard_only">Standard Only (7+ Days)</option>
                            <option value="both">Both (Customer Chooses)</option>
                        </select>
                    </div>

                    <div x-show="shippingType === 'standard_only' || shippingType === 'both'">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Standard Price (RWF) <span class="text-rose-500">*</span></label>
                        <input type="number" name="standard_price" id="standard_price" x-model="stdPrice"
                               min="0" step="1"
                               :disabled="shippingType === 'express_only'"
                               :required="shippingType === 'standard_only' || shippingType === 'both'"
                               class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059] tabular-nums">
                        @error('standard_price')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="shippingType === 'express_only' || shippingType === 'both'">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Express Price (RWF) <span class="text-stone-400 font-normal">(Optional)</span></label>
                        <input type="number" name="express_price" id="express_price" x-model="expPrice"
                               min="0" step="1"
                               class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059] tabular-nums">
                        @error('express_price')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="rounded-lg bg-stone-50 border border-stone-200/70 p-3 flex items-center justify-between text-xs">
                        <span class="text-stone-500">Catalog Display Price</span>
                        <span class="font-bold text-[#111315] tabular-nums" x-text="fmt(displayPrice) + ' RWF'"></span>
                    </div>
                </div>

                <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Inventory &amp; Classification</h2>

                    <div>
                        <label for="stock" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Stock Quantity</label>
                        <input type="number" name="stock" id="stock" value="{{ old('stock', $product->stock) }}" min="0" required
                               class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059] tabular-nums">
                        @error('stock')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="category_id" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Category</label>
                        <select name="category_id" id="category_id" required
                                class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                            <option value="">Select category...</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === (int) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="brand_id" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">Brand</label>
                        <select name="brand_id" id="brand_id" data-selected="{{ $selectedBrandId }}"
                                class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                            <option value="">No brand</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" data-category-id="{{ $brand->category_id ?? '' }}" @selected($selectedBrandId === (int) $brand->id)>
                                    {{ $brand->parent_id ? '— ' : '' }}{{ $brand->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('brand_id')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="bg-white border border-stone-200/90 rounded-xl p-5 flex flex-col gap-2.5">
                    <button type="submit" class="w-full h-10 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-semibold transition-colors">
                        Save Changes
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
    const imgInput = document.getElementById('images');
    const previewBox = document.getElementById('new-previews');
    const previewGrid = document.getElementById('preview-grid');
    const uploadLabel = document.getElementById('upload-label');

    function showPreviews(files) {
        previewGrid.innerHTML = '';
        if (!files || !files.length) {
            previewBox.classList.add('hidden');
            uploadLabel.textContent = 'PNG, JPG, WebP up to 30 MB each';
            return;
        }
        uploadLabel.textContent = `${files.length} image(s) selected`;
        previewBox.classList.remove('hidden');
        Array.from(files).forEach(f => {
            const r = new FileReader();
            r.onload = e => {
                const div = document.createElement('div');
                div.className = 'aspect-square rounded-lg overflow-hidden border border-stone-200 bg-stone-50';
                div.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover" alt="">`;
                previewGrid.appendChild(div);
            };
            r.readAsDataURL(f);
        });
    }

    imgInput?.addEventListener('change', function() { showPreviews(this.files); });
    function clearImages() { imgInput.value = ''; showPreviews(null); }

    const catSel = document.getElementById('category_id');
    const brandSel = document.getElementById('brand_id');
    if (catSel && brandSel) {
        const allOpts = Array.from(brandSel.options);
        const savedBrand = brandSel.dataset.selected || '';

        function rebuildBrands() {
            const catId = catSel.value;
            brandSel.innerHTML = '';
            const placeholder = allOpts.find(o => !o.value);
            if (placeholder) brandSel.appendChild(placeholder.cloneNode(true));
            allOpts.forEach(o => {
                if (!o.value) return;
                if (!catId || (o.dataset.categoryId || '') === catId) {
                    brandSel.appendChild(o.cloneNode(true));
                }
            });
            if (savedBrand) {
                Array.from(brandSel.options).forEach(o => { if (o.value === savedBrand) o.selected = true; });
            }
        }
        rebuildBrands();
        catSel.addEventListener('change', () => { brandSel.dataset.selected = ''; rebuildBrands(); });
    }
</script>
@endsection
