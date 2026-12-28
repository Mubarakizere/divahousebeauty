@extends('layouts.dashboard')

@section('title', 'Products')

@section('content')
<div x-data="productsIndex({{ $products->pluck('id')->toJson() }})"
     @keydown.window.escape="closeDelete()"
     class="space-y-6 pb-8">

    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Products &amp; Catalog</h1>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                    {{ number_format($products->total()) }} matching
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">Manage dual pricing, inline inventory stock, images, and bulk catalog operations.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.products.export', request()->query()) }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-download text-[11px] text-stone-400"></i>
                <span>Export CSV</span>
            </a>
            <a href="{{ route('admin.products.import') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-file-csv text-[11px] text-emerald-600"></i>
                <span>CSV Import</span>
            </a>
            <a href="{{ route('admin.bulk-import.index') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-wand-magic-sparkles text-[11px] text-[#C5A059]"></i>
                <span>Bulk OCR</span>
            </a>
            <a href="{{ route('admin.products.create') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-plus text-[11px] text-[#C5A059]"></i>
                <span>Add Product</span>
            </a>
        </div>
    </div>

    {{-- Flash Messages --}}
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

    {{-- KPI Summary Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total SKUs</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['total_products']) }}</span>
                <span class="text-[11px] text-stone-400 tabular-nums">{{ number_format($stats['total_units']) }} units</span>
            </div>
        </div>

        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Stock Valuation</div>
            <div class="mt-1.5 flex items-baseline gap-1">
                <span class="text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['stock_valuation'], 0) }}</span>
                <span class="text-[10px] font-semibold text-stone-400">RWF</span>
            </div>
        </div>

        <a href="{{ route('admin.products.index', ['stock_status' => 'in_stock']) }}" class="bg-white border border-stone-200/90 hover:border-emerald-300 rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Healthy Stock</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-emerald-700 tabular-nums">{{ number_format($stats['in_stock']) }}</span>
                <span class="text-[11px] text-stone-400">&gt;5 units</span>
            </div>
        </a>

        <a href="{{ route('admin.products.index', ['stock_status' => 'low_stock']) }}" class="bg-white border border-stone-200/90 hover:border-amber-300 rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Low Stock</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-amber-600 tabular-nums">{{ number_format($stats['low_stock']) }}</span>
                <span class="text-[11px] text-stone-400">1–5 left →</span>
            </div>
        </a>

        <a href="{{ route('admin.products.index', ['stock_status' => 'out_of_stock']) }}" class="col-span-2 lg:col-span-1 bg-white border border-stone-200/90 hover:border-rose-300 rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Out of Stock</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-rose-600 tabular-nums">{{ number_format($stats['out_of_stock']) }}</span>
                <span class="text-[11px] text-stone-400">0 left →</span>
            </div>
        </a>
    </div>

    {{-- Tabs & Search/Filter Controls --}}
    <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
        @php
            $tabs = [
                '' => ['label' => 'All Products', 'count' => $tabCounts['all']],
                'in_stock' => ['label' => 'In Stock', 'count' => $tabCounts['in_stock']],
                'low_stock' => ['label' => 'Low Stock (≤5)', 'count' => $tabCounts['low_stock']],
                'out_of_stock' => ['label' => 'Out of Stock', 'count' => $tabCounts['out_of_stock']],
                'no_images' => ['label' => 'Missing Images', 'count' => $tabCounts['no_images']],
            ];
            $currentTab = $filters['stock_status'];
        @endphp

        <div class="border-b border-stone-100 px-4 pt-2 flex items-center gap-1 overflow-x-auto no-scrollbar">
            @foreach($tabs as $tabKey => $tabInfo)
                @php
                    $isActive = $currentTab === $tabKey;
                    $tabUrl = $tabKey === ''
                        ? route('admin.products.index', request()->except(['page', 'stock_status']))
                        : route('admin.products.index', array_merge(request()->except('page'), ['stock_status' => $tabKey]));
                @endphp
                <a href="{{ $tabUrl }}"
                   class="inline-flex items-center gap-2 px-3 py-2.5 text-xs font-medium border-b-2 whitespace-nowrap transition-colors
                          {{ $isActive ? 'border-[#C5A059] text-[#111315] font-semibold' : 'border-transparent text-stone-500 hover:text-[#111315]' }}">
                    <span>{{ $tabInfo['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] tabular-nums {{ $isActive ? 'bg-[#111315] text-white' : 'bg-stone-100 text-stone-600' }}">
                        {{ $tabInfo['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.products.index') }}" class="p-4">
            @if($currentTab !== '')
                <input type="hidden" name="stock_status" value="{{ $currentTab }}">
            @endif

            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-4">
                    <div class="relative">
                        <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-stone-400 text-xs"></i>
                        <input type="text"
                               name="search"
                               value="{{ $filters['search'] }}"
                               placeholder="Search name, ID, slug, brand, category..."
                               class="w-full h-9 pl-9 pr-3 text-xs border border-stone-200 rounded-lg bg-stone-50/60 focus:bg-white focus:outline-none focus:border-[#C5A059]">
                    </div>
                </div>

                <div class="md:col-span-2">
                    <select name="category_id" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) $filters['category_id'] === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <select name="brand_id" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="">All Brands</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((int) $filters['brand_id'] === $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <select name="shipping_type" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="">Price Tier: All</option>
                        <option value="standard_only" @selected($filters['shipping_type'] === 'standard_only')>Standard Only</option>
                        <option value="express_only" @selected($filters['shipping_type'] === 'express_only')>Express Only</option>
                        <option value="both" @selected($filters['shipping_type'] === 'both')>Dual (Both)</option>
                    </select>
                </div>

                <div class="md:col-span-2 flex items-center gap-2">
                    <select name="sort" class="flex-1 h-9 px-2 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="latest" @selected($filters['sort'] === 'latest')>Newest</option>
                        <option value="best_selling" @selected($filters['sort'] === 'best_selling')>Best Selling</option>
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Price Low→High</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Price High→Low</option>
                        <option value="stock_asc" @selected($filters['sort'] === 'stock_asc')>Stock Low→High</option>
                        <option value="stock_desc" @selected($filters['sort'] === 'stock_desc')>Stock High→Low</option>
                        <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Name A–Z</option>
                        <option value="oldest" @selected($filters['sort'] === 'oldest')>Oldest</option>
                    </select>
                    <button type="submit" class="h-9 px-3 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium shrink-0">
                        Go
                    </button>
                    @if(collect($filters)->except('sort')->filter()->isNotEmpty() || $filters['sort'] !== 'latest')
                        <a href="{{ route('admin.products.index') }}"
                           class="h-9 px-2.5 inline-flex items-center rounded-lg border border-stone-200 hover:bg-stone-50 text-stone-600 text-xs shrink-0"
                           title="Reset filters">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- Bulk Action Toolbar --}}
    <div x-show="selectedIds.length > 0"
         x-cloak
         class="flex flex-col md:flex-row md:items-center justify-between gap-3 bg-[#111315] text-white rounded-xl px-4 py-3 shadow-lg">
        <div class="flex items-center gap-3 text-xs">
            <span class="px-2 py-0.5 rounded bg-[#C5A059] text-[#111315] font-bold tabular-nums" x-text="selectedIds.length"></span>
            <span class="font-medium">product(s) selected</span>
            <button type="button" @click="selectedIds = []" class="text-zinc-400 hover:text-white underline text-[11px]">Clear</button>
        </div>

        <form action="{{ route('admin.products.bulk') }}" method="POST" class="flex flex-wrap items-center gap-2"
              onsubmit="return this.action.value !== 'delete' || confirm('Delete selected products and their images?');">
            @csrf
            <template x-for="id in selectedIds" :key="'bp-' + id">
                <input type="hidden" name="product_ids[]" :value="id">
            </template>

            <select name="action" x-model="bulkActionType" required class="h-8 px-2.5 rounded-lg bg-zinc-800 border border-zinc-700 text-xs text-white focus:outline-none focus:border-[#C5A059]">
                <option value="">Choose bulk action...</option>
                <option value="set_stock">Set Stock Quantity</option>
                <option value="move_category">Move to Category</option>
                <option value="export">Export Selected CSV</option>
                <option value="delete">Delete Selected</option>
            </select>

            <template x-if="bulkActionType === 'set_stock'">
                <input type="number" name="bulk_stock" min="0" required placeholder="Stock qty"
                       class="h-8 w-24 px-2.5 rounded-lg bg-zinc-800 border border-zinc-700 text-xs text-white focus:outline-none focus:border-[#C5A059]">
            </template>

            <template x-if="bulkActionType === 'move_category'">
                <select name="bulk_category_id" required class="h-8 px-2.5 rounded-lg bg-zinc-800 border border-zinc-700 text-xs text-white focus:outline-none focus:border-[#C5A059]">
                    <option value="">Select category...</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </template>

            <button type="submit" class="h-8 px-3.5 rounded-lg bg-[#C5A059] hover:bg-[#A98643] text-[#111315] text-xs font-semibold transition-colors">
                Apply
            </button>
        </form>
    </div>

    {{-- Products Table / Mobile Cards --}}
    @if($products->count())
        <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/80 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="py-3 pl-4 pr-2 w-10 text-center">
                                <input type="checkbox"
                                       @change="toggleAll($event.target.checked)"
                                       :checked="pageIds.length > 0 && selectedIds.length === pageIds.length"
                                       class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                            </th>
                            <th class="py-3 px-3 text-left">Product</th>
                            <th class="py-3 px-3 text-left">Category &amp; Brand</th>
                            <th class="py-3 px-3 text-left">Pricing &amp; Tier</th>
                            <th class="py-3 px-3 text-center">Stock (Inline)</th>
                            <th class="py-3 px-3 text-center">Sold</th>
                            <th class="py-3 pl-3 pr-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($products as $product)
                            @php
                                $rawImgs = is_array($product->images) ? array_filter($product->images) : [];
                                $imgCount = count($rawImgs);
                            @endphp
                            <tr class="hover:bg-stone-50/70 transition-colors">
                                <td class="py-3.5 pl-4 pr-2 text-center">
                                    <input type="checkbox" value="{{ $product->id }}" x-model.number="selectedIds"
                                           class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                                </td>

                                {{-- Product --}}
                                <td class="py-3.5 px-3">
                                    <div class="flex items-center gap-3">
                                        <div class="relative w-11 h-11 rounded-lg border border-stone-200 bg-stone-50 overflow-hidden shrink-0">
                                            <img src="{{ $product->first_image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                            @if($imgCount > 1)
                                                <span class="absolute bottom-0.5 right-0.5 px-1 rounded bg-black/70 text-white text-[9px] font-mono">{{ $imgCount }}</span>
                                            @elseif($imgCount === 0)
                                                <span class="absolute top-0.5 right-0.5 w-2 h-2 rounded-full bg-amber-500" title="Using default placeholder image"></span>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.products.edit', $product) }}" class="font-semibold text-[#111315] hover:text-[#A98643] truncate max-w-[220px] block">
                                                {{ $product->name }}
                                            </a>
                                            <div class="text-[10px] text-stone-400 font-mono mt-0.5">
                                                #{{ $product->id }} · <a href="{{ route('product', $product->slug) }}" target="_blank" class="hover:text-[#A98643]">Storefront ↗</a>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                {{-- Category & Brand --}}
                                <td class="py-3.5 px-3">
                                    <div class="font-medium text-stone-700 truncate max-w-[140px]">{{ $product->category?->name ?? 'Uncategorized' }}</div>
                                    <div class="text-[11px] text-stone-400 truncate max-w-[140px]">{{ $product->brand?->name ?? 'No brand' }}</div>
                                </td>

                                {{-- Dual Pricing & Tier --}}
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <div class="font-bold text-[#111315] tabular-nums">
                                        {{ number_format($product->display_price, 0) }} <span class="text-[10px] font-normal text-stone-400">RWF</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-0.5 text-[10px] text-stone-500 tabular-nums">
                                        <span class="px-1.5 py-0.2 rounded bg-stone-100 text-stone-600 uppercase font-medium">
                                            {{ str_replace('_', ' ', $product->shipping_type) }}
                                        </span>
                                        @if($product->shipping_type === 'both' && $product->express_price > 0)
                                            <span>Exp: {{ number_format($product->express_price, 0) }}</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Inline Stock Editor --}}
                                <td class="py-3.5 px-3 text-center"
                                    x-data="{
                                        editing: false,
                                        stock: {{ (int) $product->stock }},
                                        saving: false,
                                        async saveStock() {
                                            this.saving = true;
                                            try {
                                                const res = await fetch('{{ route('admin.products.updateStock', $product) }}', {
                                                    method: 'PATCH',
                                                    headers: {
                                                        'Content-Type': 'application/json',
                                                        'Accept': 'application/json',
                                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                                    },
                                                    body: JSON.stringify({ stock: Math.max(0, parseInt(this.stock || 0)) })
                                                });
                                                if (res.ok) {
                                                    const data = await res.json();
                                                    this.stock = data.stock;
                                                    this.editing = false;
                                                }
                                            } finally {
                                                this.saving = false;
                                            }
                                        }
                                    }">
                                    <div x-show="!editing" class="inline-flex items-center justify-center">
                                        <button type="button" @click="editing = true" title="Click to quick-edit stock"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold tabular-nums border transition-colors"
                                                :class="stock <= 0 ? 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' : (stock <= 5 ? 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100')">
                                            <span x-text="stock"></span>
                                            <i class="fas fa-pen text-[9px] opacity-60"></i>
                                        </button>
                                    </div>
                                    <div x-show="editing" x-cloak class="inline-flex items-center gap-1">
                                        <input type="number" min="0" x-model="stock" @keydown.enter.prevent="saveStock()" @keydown.escape="editing = false"
                                               class="w-16 h-7 px-2 text-xs border border-[#C5A059] rounded bg-white text-center tabular-nums focus:outline-none">
                                        <button type="button" @click="saveStock()" :disabled="saving"
                                                class="w-7 h-7 rounded bg-[#111315] text-white text-[10px] hover:bg-zinc-800">
                                            <i class="fas" :class="saving ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                        </button>
                                    </div>
                                </td>

                                {{-- Sold --}}
                                <td class="py-3.5 px-3 text-center tabular-nums font-medium text-stone-700">
                                    {{ number_format((int) ($product->units_sold ?? 0)) }}
                                </td>

                                {{-- Actions --}}
                                <td class="py-3.5 pl-3 pr-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <form action="{{ route('admin.products.duplicate', $product) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="p-1.5 rounded-lg text-stone-500 hover:text-[#111315] hover:bg-stone-100 transition-colors"
                                                    title="Duplicate Product">
                                                <i class="fas fa-copy text-xs"></i>
                                            </button>
                                        </form>
                                        <a href="{{ route('admin.products.edit', $product) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-stone-100 hover:bg-[#111315] text-[#111315] hover:text-white text-[11px] font-medium transition-colors"
                                           title="Edit Product">
                                            <span>Edit</span>
                                        </a>
                                        <button type="button"
                                                @click="openDelete('{{ route('admin.products.destroy', $product) }}', '{{ addslashes($product->name) }}')"
                                                class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                title="Delete Product">
                                            <i class="fas fa-trash text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-stone-100">
                @foreach ($products as $product)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start gap-3">
                            <input type="checkbox" value="{{ $product->id }}" x-model.number="selectedIds" class="mt-1 rounded border-stone-300">
                            <img src="{{ $product->first_image_url }}" alt="{{ $product->name }}" class="w-12 h-12 rounded-lg object-cover border border-stone-200 shrink-0">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('admin.products.edit', $product) }}" class="text-sm font-semibold text-[#111315] truncate block">{{ $product->name }}</a>
                                <div class="text-xs text-stone-500 mt-0.5 tabular-nums">
                                    {{ number_format($product->display_price, 0) }} RWF · Stock: <strong class="{{ $product->stock <= 5 ? 'text-amber-700' : 'text-emerald-700' }}">{{ $product->stock }}</strong>
                                </div>
                                <div class="text-[11px] text-stone-400">{{ $product->category?->name ?? '—' }}{{ $product->brand ? ' · ' . $product->brand->name : '' }}</div>
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-100">
                            <a href="{{ route('admin.products.edit', $product) }}" class="px-3 py-1 rounded-lg bg-[#111315] text-white text-xs font-medium">Edit</a>
                            <button type="button" @click="openDelete('{{ route('admin.products.destroy', $product) }}', '{{ addslashes($product->name) }}')" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 text-xs">Delete</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if($products->hasPages())
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white border border-stone-200/90 rounded-xl px-4 py-3 text-xs">
                <div class="text-stone-500 tabular-nums">
                    Showing <strong class="text-[#111315]">{{ $products->firstItem() }}</strong>–<strong class="text-[#111315]">{{ $products->lastItem() }}</strong> of <strong class="text-[#111315]">{{ $products->total() }}</strong> products
                </div>
                <div>{{ $products->links() }}</div>
            </div>
        @endif
    @else
        <div class="bg-white border border-stone-200/90 rounded-xl p-12 text-center">
            <div class="w-12 h-12 bg-stone-100 rounded-full flex items-center justify-center mx-auto mb-3 text-stone-400">
                <i class="fas fa-box-open"></i>
            </div>
            <h3 class="text-sm font-display font-semibold text-[#111315]">No products found</h3>
            <p class="text-xs text-stone-500 mt-1 mb-4">Adjust your filters or add a new product to the catalog.</p>
            <div class="flex justify-center gap-2">
                <a href="{{ route('admin.products.index') }}" class="px-4 py-2 rounded-lg border border-stone-200 text-xs font-medium text-stone-700">Reset Filters</a>
                <a href="{{ route('admin.products.create') }}" class="px-4 py-2 rounded-lg bg-[#111315] text-white text-xs font-medium">Add Product</a>
            </div>
        </div>
    @endif

    {{-- Delete Confirmation Modal --}}
    <div x-show="del.show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-[2px] p-4" @click.self="closeDelete()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm border border-stone-200 p-6">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 class="text-sm font-display font-bold text-[#111315]">Delete Product</h3>
                    <p class="text-xs text-stone-500">Removes product and images</p>
                </div>
            </div>
            <p class="text-xs text-stone-600 leading-relaxed">
                Permanently delete <strong class="text-[#111315]" x-text="del.name"></strong>?
            </p>
            <form :action="del.action" method="POST" x-ref="delForm" class="hidden">@csrf @method('DELETE')</form>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="closeDelete()" class="px-4 py-2 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">Cancel</button>
                <button type="button" @click="$refs.delForm.submit()" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Delete</button>
            </div>
        </div>
    </div>
</div>

<script>
    function productsIndex(pageIds) {
        return {
            pageIds: pageIds || [],
            selectedIds: [],
            bulkActionType: '',
            del: { show: false, name: '', action: '' },

            toggleAll(checked) {
                this.selectedIds = checked ? [...this.pageIds] : [];
            },
            openDelete(action, name) {
                this.del = { show: true, action, name };
            },
            closeDelete() {
                this.del.show = false;
            }
        };
    }
</script>
@endsection
