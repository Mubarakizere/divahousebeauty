@extends('layouts.dashboard')

@section('title', 'Edit Brand — ' . $brand->name)

@section('content')
<div x-data="{ showDelete: false }" @keydown.window.escape="showDelete = false" class="max-w-4xl mx-auto space-y-6 pb-8">

    {{-- Top Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <a href="{{ route('admin.brands.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-[#111315] transition-colors mb-1">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Back to Brands</span>
            </a>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">{{ $brand->name }}</h1>
                <span class="px-2 py-0.5 rounded bg-stone-100 text-stone-600 font-mono text-[11px]">#{{ $brand->id }}</span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if($brand->slug)
                <a href="{{ route('brand.show', $brand) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                    <span>View Storefront</span>
                    <i class="fas fa-arrow-up-right-from-square text-[10px] text-stone-400"></i>
                </a>
            @endif
        </div>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <div class="font-semibold mb-1">Please fix the following errors:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Edit Form --}}
        <form action="{{ route('admin.brands.update', $brand) }}" method="POST"
              class="lg:col-span-2 bg-white border border-stone-200/90 rounded-xl overflow-hidden self-start">
            @csrf
            @method('PUT')

            <div class="p-5 sm:p-6 space-y-5">
                <div>
                    <label for="name" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Brand Name <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name', $brand->name) }}"
                           required
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                </div>

                <div>
                    <label for="parent_id" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Parent Brand <span class="text-stone-400 font-normal">(Optional)</span>
                    </label>
                    <select id="parent_id"
                            name="parent_id"
                            class="w-full h-10 px-3 rounded-lg border border-stone-200 bg-white text-sm text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                        <option value="">None — Top-Level Brand</option>
                        @foreach($possibleParents as $parentBrand)
                            <option value="{{ $parentBrand->id }}"
                                    data-category-id="{{ $parentBrand->category_id }}"
                                    data-category-name="{{ $parentBrand->category?->name ?? 'Unassigned' }}"
                                    {{ (string) old('parent_id', $brand->parent_id) === (string) $parentBrand->id ? 'selected' : '' }}>
                                {{ $parentBrand->name }} @if($parentBrand->category) ({{ $parentBrand->category->name }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="category_id" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Category <span class="text-rose-500">*</span>
                    </label>
                    <select id="category_id"
                            name="category_id"
                            required
                            class="w-full h-10 px-3 rounded-lg border border-stone-200 bg-white text-sm text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none transition-colors">
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) old('category_id', $brand->category_id) === (string) $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    <p id="category-inherit-hint" class="hidden text-[11px] text-[#9A7838] font-medium mt-1">
                        <i class="fas fa-link mr-1"></i>
                        Synced with parent brand category (<span id="inherited-cat-name"></span>).
                    </p>
                </div>
            </div>

            <div class="px-5 sm:px-6 py-4 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2.5">
                <a href="{{ route('admin.brands.index') }}"
                   class="h-9 px-4 inline-flex items-center rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                    Cancel
                </a>
                <button type="submit"
                        class="h-9 px-5 inline-flex items-center gap-1.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                    <i class="fas fa-save text-[11px] text-[#C5A059]"></i>
                    <span>Save Changes</span>
                </button>
            </div>
        </form>

        {{-- Right Rail: Metadata & Danger Zone --}}
        <div class="space-y-4">
            <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Brand Snapshot</h2>

                <dl class="space-y-2.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-500">Slug</dt>
                        <dd class="font-mono text-[#111315] text-[11px] truncate">/{{ $brand->slug }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-500">Linked Products</dt>
                        <dd class="font-semibold text-[#111315] tabular-nums">
                            <a href="{{ route('admin.products.index', ['brand_id' => $brand->id]) }}" class="hover:text-[#C5A059] underline">
                                {{ number_format($brand->products_count) }}
                            </a>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-500">Sub-Brands</dt>
                        <dd class="font-semibold text-[#111315] tabular-nums">{{ number_format($brand->children_count) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-stone-100">
                        <dt class="text-stone-500">Created</dt>
                        <dd class="text-stone-700 tabular-nums">{{ $brand->created_at?->format('M d, Y') ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-500">Updated</dt>
                        <dd class="text-stone-700 tabular-nums">{{ $brand->updated_at?->diffForHumans() ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white border border-rose-200/80 rounded-xl p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-rose-700">Danger Zone</h2>
                <p class="text-[11px] text-stone-600 leading-relaxed">
                    Deleting this brand removes it from catalog filters.
                    @if($brand->children_count > 0)
                        Its {{ $brand->children_count }} sub-brand(s) will be detached to top-level.
                    @endif
                </p>
                <button type="button"
                        @click="showDelete = true"
                        class="w-full h-9 inline-flex items-center justify-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition-colors">
                    <i class="fas fa-trash text-[11px]"></i>
                    <span>Delete Brand</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="showDelete"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F1115]/60 backdrop-blur-[1px]"
         @click.self="showDelete = false">
        <div class="w-full max-w-md bg-white border border-stone-200 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                        <i class="fas fa-triangle-exclamation text-sm"></i>
                    </div>
                    <h3 class="text-sm font-display font-bold text-[#111315]">Delete Brand</h3>
                </div>
                <button type="button" @click="showDelete = false" class="text-stone-400 hover:text-stone-600">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-5 text-xs text-stone-600 space-y-2.5">
                <p>Delete <strong class="text-[#111315]">{{ $brand->name }}</strong>? This action cannot be undone.</p>
                @if($brand->products_count > 0 || $brand->children_count > 0)
                    <div class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-[11px] text-amber-900 space-y-1">
                        @if($brand->products_count > 0)
                            <div>{{ $brand->products_count }} linked product(s) will lose their brand assignment.</div>
                        @endif
                        @if($brand->children_count > 0)
                            <div>{{ $brand->children_count }} sub-brand(s) will become top-level brands.</div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="px-5 py-3.5 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2">
                <button type="button" @click="showDelete = false"
                        class="h-8 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700">
                    Cancel
                </button>
                <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="h-8 px-3.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium transition-colors">
                        Delete Brand
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const parentSelect = document.getElementById('parent_id');
    const categorySelect = document.getElementById('category_id');
    const hint = document.getElementById('category-inherit-hint');
    const hintName = document.getElementById('inherited-cat-name');

    function syncParentCategory() {
        const option = parentSelect.options[parentSelect.selectedIndex];
        const parentCatId = option?.dataset?.categoryId;
        const parentCatName = option?.dataset?.categoryName;

        if (parentSelect.value && parentCatId) {
            categorySelect.value = parentCatId;
            categorySelect.classList.add('pointer-events-none', 'bg-stone-50', 'text-stone-500');
            hintName.textContent = parentCatName || 'Parent Category';
            hint.classList.remove('hidden');
        } else {
            categorySelect.classList.remove('pointer-events-none', 'bg-stone-50', 'text-stone-500');
            hint.classList.add('hidden');
        }
    }

    parentSelect.addEventListener('change', syncParentCategory);
    syncParentCategory();
});
</script>
@endpush
