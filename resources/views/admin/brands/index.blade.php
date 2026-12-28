@extends('layouts.dashboard')

@section('title', 'Brands')

@section('content')
<div x-data="brandsIndex({{ $brands->pluck('id')->toJson() }})"
     @keydown.window.escape="closeDelete()"
     class="space-y-6 pb-8">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Brands &amp; Sub-Brands</h1>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                    {{ number_format($brands->total()) }} matching
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">Organize catalog labels, category assignments, and two-tier sub-brand hierarchies.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.categories.index') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-layer-group text-[11px] text-stone-400"></i>
                <span>Categories</span>
            </a>
            <a href="{{ route('admin.brands.create') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-plus text-[11px] text-[#C5A059]"></i>
                <span>New Brand</span>
            </a>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">
            <div class="flex items-center gap-2">
                <i class="fas fa-circle-check text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-900">
            <div class="flex items-center gap-2">
                <i class="fas fa-circle-exclamation text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <ul class="list-disc pl-4 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- KPI Summary Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <a href="{{ route('admin.brands.index') }}"
           class="bg-white border {{ $hierarchy === '' && empty($categoryId) ? 'border-[#111315] ring-1 ring-[#111315]/10' : 'border-stone-200/90 hover:border-stone-300' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Brands</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['total']) }}</span>
                <span class="text-[11px] text-stone-400">all levels</span>
            </div>
        </a>

        <a href="{{ route('admin.brands.index', array_merge(request()->except('page'), ['hierarchy' => 'top_level'])) }}"
           class="bg-white border {{ $hierarchy === 'top_level' ? 'border-[#111315] ring-1 ring-[#111315]/10' : 'border-stone-200/90 hover:border-stone-300' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Top-Level Brands</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['top_level']) }}</span>
                <span class="text-[11px] text-stone-400">parent houses</span>
            </div>
        </a>

        <a href="{{ route('admin.brands.index', array_merge(request()->except('page'), ['hierarchy' => 'sub_brand'])) }}"
           class="bg-white border {{ $hierarchy === 'sub_brand' ? 'border-[#C5A059] ring-1 ring-[#C5A059]/20' : 'border-stone-200/90 hover:border-[#C5A059]/50' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Sub-Brands</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-[#9A7838] tabular-nums">{{ number_format($stats['sub_brands']) }}</span>
                <span class="text-[11px] text-stone-400">nested lines</span>
            </div>
        </a>

        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Active Brands</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-emerald-700 tabular-nums">{{ number_format($stats['with_products']) }}</span>
                <span class="text-[11px] text-stone-400">with products</span>
            </div>
        </div>
    </div>

    {{-- Filter & Search Toolbar --}}
    <form method="GET" action="{{ route('admin.brands.index') }}"
          class="bg-white border border-stone-200/90 rounded-xl p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-4 relative">
                <i class="fas fa-search text-xs text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Search brand, slug, parent, or category..."
                       class="w-full h-9 pl-9 pr-3 rounded-lg border border-stone-200 text-xs text-[#111315] placeholder:text-stone-400 focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
            </div>

            <div class="lg:col-span-3">
                <select name="category_id"
                        onchange="this.form.submit()"
                        class="w-full h-9 px-3 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ (string) $categoryId === (string) $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <select name="hierarchy"
                        onchange="this.form.submit()"
                        class="w-full h-9 px-3 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                    <option value="">All Levels</option>
                    <option value="top_level" {{ $hierarchy === 'top_level' ? 'selected' : '' }}>Top-Level Only</option>
                    <option value="sub_brand" {{ $hierarchy === 'sub_brand' ? 'selected' : '' }}>Sub-Brands Only</option>
                </select>
            </div>

            <div class="lg:col-span-3 flex items-center gap-2">
                <select name="sort"
                        onchange="this.form.submit()"
                        class="flex-1 h-9 px-3 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                    <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Name A → Z</option>
                    <option value="name_desc" {{ $sort === 'name_desc' ? 'selected' : '' }}>Name Z → A</option>
                    <option value="products_desc" {{ $sort === 'products_desc' ? 'selected' : '' }}>Most Products</option>
                    <option value="children_desc" {{ $sort === 'children_desc' ? 'selected' : '' }}>Most Sub-Brands</option>
                    <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Newest First</option>
                    <option value="oldest" {{ $sort === 'oldest' ? 'selected' : '' }}>Oldest First</option>
                </select>

                <button type="submit"
                        class="h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors shrink-0">
                    Filter
                </button>

                @if($search !== '' || !empty($categoryId) || $hierarchy !== '' || $sort !== 'name_asc')
                    <a href="{{ route('admin.brands.index') }}"
                       class="h-9 px-2.5 inline-flex items-center justify-center rounded-lg border border-stone-200 hover:bg-stone-50 text-xs text-stone-600 shrink-0"
                       title="Reset filters">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- Bulk Selection Bar --}}
    <div x-show="selectedIds.length > 0"
         x-cloak
         x-transition
         class="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#111315] text-white px-4 py-3 shadow-lg">
        <div class="flex items-center gap-3 text-xs">
            <span class="inline-flex items-center justify-center min-w-6 h-6 px-1.5 rounded-md bg-[#C5A059] text-[#111315] font-bold tabular-nums"
                  x-text="selectedIds.length"></span>
            <span class="font-medium">brand(s) selected</span>
            <button type="button" @click="clearSelection()" class="text-stone-400 hover:text-white underline text-[11px]">
                Clear
            </button>
        </div>

        <form id="brands-bulk-form" method="POST" action="{{ route('admin.brands.bulk') }}" @submit.prevent="confirmBulkDelete()">
            @csrf
            <input type="hidden" name="action" value="delete">
            <template x-for="id in selectedIds" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
            <button type="submit"
                    class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium transition-colors">
                <i class="fas fa-trash text-[11px]"></i>
                <span>Delete Selected</span>
            </button>
        </form>
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white border border-stone-200/90 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-stone-200 bg-[#F7F7F5]/80 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                        <th class="py-3 pl-4 pr-2 w-10">
                            <input type="checkbox"
                                   :checked="allSelected()"
                                   @change="toggleAll($event.target.checked)"
                                   class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                        </th>
                        <th class="py-3 px-3 w-12">#</th>
                        <th class="py-3 px-3">Brand</th>
                        <th class="py-3 px-3">Hierarchy</th>
                        <th class="py-3 px-3">Category</th>
                        <th class="py-3 px-3 text-right">Products</th>
                        <th class="py-3 pl-3 pr-4 text-right w-44">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-xs">
                    @forelse($brands as $brand)
                        <tr class="hover:bg-stone-50/70 transition-colors"
                            :class="selectedIds.includes({{ $brand->id }}) ? 'bg-[#C5A059]/5' : ''">
                            <td class="py-3 pl-4 pr-2">
                                <input type="checkbox"
                                       value="{{ $brand->id }}"
                                       :checked="selectedIds.includes({{ $brand->id }})"
                                       @change="toggleOne({{ $brand->id }})"
                                       class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                            </td>
                            <td class="py-3 px-3 text-stone-400 font-mono text-[11px] tabular-nums">
                                {{ $rowStart + $loop->iteration }}
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2">
                                    @if($brand->parent)
                                        <span class="text-stone-300 font-mono text-xs select-none" title="Sub-brand">↳</span>
                                    @endif
                                    <div>
                                        <a href="{{ route('admin.brands.edit', $brand) }}"
                                           class="font-semibold text-[#111315] hover:text-[#9A7838] transition-colors">
                                            {{ $brand->name }}
                                        </a>
                                        <div class="text-[11px] font-mono text-stone-400 mt-0.5">
                                            /{{ $brand->slug }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                @if($brand->parent)
                                    <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200/80 text-amber-800 text-[11px] font-medium">
                                        <span>Sub of</span>
                                        <a href="{{ route('admin.brands.edit', $brand->parent) }}" class="font-semibold underline decoration-amber-400/70 hover:text-amber-950">
                                            {{ $brand->parent->name }}
                                        </a>
                                    </div>
                                @else
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-stone-100 text-stone-700 text-[11px] font-medium">
                                            Top-Level
                                        </span>
                                        @if($brand->children_count > 0)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-[#C5A059]/15 text-[#8A682B] text-[10px] font-semibold tabular-nums">
                                                {{ $brand->children_count }} sub
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                @if($brand->category)
                                    <a href="{{ route('admin.brands.index', array_merge(request()->except('page'), ['category_id' => $brand->category->id])) }}"
                                       class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-stone-100 hover:bg-stone-200/80 text-stone-700 text-[11px] font-medium transition-colors">
                                        {{ $brand->category->name }}
                                    </a>
                                @else
                                    <span class="text-stone-400">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right tabular-nums">
                                @if($brand->products_count > 0)
                                    <a href="{{ route('admin.products.index', ['brand_id' => $brand->id]) }}"
                                       class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[11px] hover:bg-emerald-100 transition-colors">
                                        {{ number_format($brand->products_count) }}
                                    </a>
                                @else
                                    <span class="text-stone-400 text-[11px]">0</span>
                                @endif
                            </td>
                            <td class="py-3 pl-3 pr-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if($brand->slug)
                                        <a href="{{ route('brand.show', $brand) }}"
                                           target="_blank"
                                           title="View on storefront"
                                           class="w-7 h-7 inline-flex items-center justify-center rounded-md border border-stone-200 text-stone-500 hover:text-[#111315] hover:bg-stone-50 transition-colors">
                                            <i class="fas fa-arrow-up-right-from-square text-[10px]"></i>
                                        </a>
                                    @endif
                                    <a href="{{ route('admin.brands.edit', $brand) }}"
                                       class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md border border-stone-200 text-stone-700 hover:bg-stone-100 font-medium text-[11px] transition-colors">
                                        <i class="fas fa-pen text-[10px] text-stone-400"></i>
                                        <span>Edit</span>
                                    </a>
                                    <button type="button"
                                            @click="openSingleDelete({{ $brand->id }}, @js($brand->name), @js(route('admin.brands.destroy', $brand)), {{ $brand->products_count }}, {{ $brand->children_count }})"
                                            class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md border border-rose-200 text-rose-600 hover:bg-rose-50 font-medium text-[11px] transition-colors">
                                        <i class="fas fa-trash text-[10px]"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center">
                                <div class="w-10 h-10 rounded-full bg-stone-100 text-stone-400 flex items-center justify-center mx-auto mb-2.5">
                                    <i class="fas fa-tag text-sm"></i>
                                </div>
                                <p class="text-sm font-medium text-[#111315]">No brands match your filters</p>
                                <p class="text-xs text-stone-500 mt-0.5">Try clearing your search or add a new brand to your catalog.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Cards --}}
    <div class="md:hidden space-y-3">
        @forelse($brands as $brand)
            <div class="bg-white border border-stone-200/90 rounded-xl p-4 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-2.5">
                        <input type="checkbox"
                               value="{{ $brand->id }}"
                               :checked="selectedIds.includes({{ $brand->id }})"
                               @change="toggleOne({{ $brand->id }})"
                               class="mt-1 rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                        <div>
                            <a href="{{ route('admin.brands.edit', $brand) }}" class="text-sm font-semibold text-[#111315]">
                                {{ $brand->name }}
                            </a>
                            <div class="text-[11px] font-mono text-stone-400">/{{ $brand->slug }}</div>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full bg-stone-100 text-stone-700 text-[11px] font-semibold tabular-nums">
                        {{ $brand->products_count }} products
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    @if($brand->category)
                        <span class="px-2 py-0.5 rounded bg-stone-100 text-stone-700 font-medium">{{ $brand->category->name }}</span>
                    @endif
                    @if($brand->parent)
                        <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200">
                            Sub of {{ $brand->parent->name }}
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded bg-stone-100 text-stone-600">Top-Level</span>
                        @if($brand->children_count > 0)
                            <span class="px-2 py-0.5 rounded bg-[#C5A059]/15 text-[#8A682B] font-semibold">
                                {{ $brand->children_count }} sub-brands
                            </span>
                        @endif
                    @endif
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-100">
                    @if($brand->slug)
                        <a href="{{ route('brand.show', $brand) }}" target="_blank"
                           class="h-8 px-2.5 inline-flex items-center gap-1 rounded-lg border border-stone-200 text-xs text-stone-600">
                            <span>View</span>
                            <i class="fas fa-arrow-up-right-from-square text-[10px]"></i>
                        </a>
                    @endif
                    <a href="{{ route('admin.brands.edit', $brand) }}"
                       class="h-8 px-3 inline-flex items-center gap-1 rounded-lg border border-stone-200 text-xs font-medium text-stone-700">
                        Edit
                    </a>
                    <button type="button"
                            @click="openSingleDelete({{ $brand->id }}, @js($brand->name), @js(route('admin.brands.destroy', $brand)), {{ $brand->products_count }}, {{ $brand->children_count }})"
                            class="h-8 px-3 inline-flex items-center rounded-lg border border-rose-200 text-xs font-medium text-rose-600">
                        Delete
                    </button>
                </div>
            </div>
        @empty
            <div class="bg-white border border-stone-200/90 rounded-xl p-8 text-center text-xs text-stone-500">
                No brands found.
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($brands->hasPages())
        <div class="bg-white border border-stone-200/90 rounded-xl px-4 py-3">
            {{ $brands->links() }}
        </div>
    @endif

    {{-- Single / Bulk Delete Modal --}}
    <div x-show="deleteModal.open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F1115]/60 backdrop-blur-[1px]"
         @click.self="closeDelete()">
        <div class="w-full max-w-md bg-white border border-stone-200 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                        <i class="fas fa-triangle-exclamation text-sm"></i>
                    </div>
                    <h3 class="text-sm font-display font-bold text-[#111315]"
                        x-text="deleteModal.mode === 'bulk' ? 'Delete Selected Brands' : 'Delete Brand'"></h3>
                </div>
                <button type="button" @click="closeDelete()" class="text-stone-400 hover:text-stone-600">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-5 space-y-3 text-xs text-stone-600">
                <template x-if="deleteModal.mode === 'single'">
                    <p>
                        Are you sure you want to delete <strong class="text-[#111315]" x-text="deleteModal.name"></strong>?
                        This action cannot be undone.
                    </p>
                </template>
                <template x-if="deleteModal.mode === 'bulk'">
                    <p>
                        Are you sure you want to delete <strong class="text-[#111315]" x-text="selectedIds.length"></strong> selected brand(s)?
                        Any nested sub-brands will become top-level brands.
                    </p>
                </template>

                <div x-show="deleteModal.mode === 'single' && (deleteModal.productsCount > 0 || deleteModal.childrenCount > 0)"
                     class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2.5 text-[11px] text-amber-900 space-y-1">
                    <div x-show="deleteModal.productsCount > 0">
                        <i class="fas fa-box mr-1"></i>
                        <span x-text="deleteModal.productsCount + ' linked product(s) will become unbranded.'"></span>
                    </div>
                    <div x-show="deleteModal.childrenCount > 0">
                        <i class="fas fa-sitemap mr-1"></i>
                        <span x-text="deleteModal.childrenCount + ' sub-brand(s) will be detached to top-level.'"></span>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2">
                <button type="button"
                        @click="closeDelete()"
                        class="h-8 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700">
                    Cancel
                </button>

                <form x-show="deleteModal.mode === 'single'" :action="deleteModal.action" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="h-8 px-3.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium transition-colors">
                        Delete Brand
                    </button>
                </form>

                <button x-show="deleteModal.mode === 'bulk'"
                        type="button"
                        @click="submitBulkDelete()"
                        class="h-8 px-3.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium transition-colors">
                    Delete Selected
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function brandsIndex(pageIds) {
    return {
        pageIds: pageIds || [],
        selectedIds: [],
        deleteModal: {
            open: false,
            mode: 'single',
            id: null,
            name: '',
            action: '',
            productsCount: 0,
            childrenCount: 0,
        },
        allSelected() {
            return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
        },
        toggleAll(checked) {
            if (checked) {
                const set = new Set([...this.selectedIds, ...this.pageIds]);
                this.selectedIds = Array.from(set);
            } else {
                this.selectedIds = this.selectedIds.filter(id => !this.pageIds.includes(id));
            }
        },
        toggleOne(id) {
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter(i => i !== id);
            } else {
                this.selectedIds.push(id);
            }
        },
        clearSelection() {
            this.selectedIds = [];
        },
        openSingleDelete(id, name, action, productsCount, childrenCount) {
            this.deleteModal = {
                open: true,
                mode: 'single',
                id,
                name,
                action,
                productsCount: productsCount || 0,
                childrenCount: childrenCount || 0,
            };
        },
        confirmBulkDelete() {
            if (this.selectedIds.length === 0) return;
            this.deleteModal = {
                open: true,
                mode: 'bulk',
                id: null,
                name: '',
                action: '',
                productsCount: 0,
                childrenCount: 0,
            };
        },
        submitBulkDelete() {
            document.getElementById('brands-bulk-form')?.submit();
        },
        closeDelete() {
            this.deleteModal.open = false;
        },
    };
}
</script>
@endpush
