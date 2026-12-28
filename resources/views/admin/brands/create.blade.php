@extends('layouts.dashboard')

@section('title', 'Create Brand')

@section('content')
<div class="max-w-3xl mx-auto space-y-6 pb-8">

    {{-- Top Bar --}}
    <div class="flex items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <a href="{{ route('admin.brands.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-[#111315] transition-colors mb-1">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Back to Brands</span>
            </a>
            <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Create Brand</h1>
        </div>
        <span class="px-2.5 py-1 rounded-md bg-[#111315] text-[#C5A059] text-[11px] font-semibold">
            Catalog Taxonomy
        </span>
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

    {{-- Form Card --}}
    <form action="{{ route('admin.brands.store') }}" method="POST"
          class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
        @csrf

        <div class="p-5 sm:p-6 space-y-5">
            <div>
                <label for="name" class="block text-xs font-semibold text-[#111315] mb-1.5">
                    Brand Name <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       id="name"
                       name="name"
                       value="{{ old('name') }}"
                       placeholder="e.g., CeraVe, La Roche-Posay, Fenty Skin"
                       required
                       class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] placeholder:text-stone-400 focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                <p class="text-[11px] text-stone-400 mt-1">A URL-friendly slug will be generated automatically.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="parent_id" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Parent Brand <span class="text-stone-400 font-normal">(Optional)</span>
                    </label>
                    <select id="parent_id"
                            name="parent_id"
                            class="w-full h-10 px-3 rounded-lg border border-stone-200 bg-white text-sm text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                        <option value="">None — Top-Level Brand</option>
                        @foreach($brands as $parentBrand)
                            <option value="{{ $parentBrand->id }}"
                                    data-category-id="{{ $parentBrand->category_id }}"
                                    data-category-name="{{ $parentBrand->category?->name ?? 'Unassigned' }}"
                                    {{ (string) old('parent_id') === (string) $parentBrand->id ? 'selected' : '' }}>
                                {{ $parentBrand->name }} @if($parentBrand->category) ({{ $parentBrand->category->name }}) @endif
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-stone-400 mt-1">Leave empty for a primary brand house.</p>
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
                            <option value="{{ $category->id }}" {{ (string) old('category_id') === (string) $category->id ? 'selected' : '' }}>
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
        </div>

        <div class="px-5 sm:px-6 py-4 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2.5">
            <a href="{{ route('admin.brands.index') }}"
               class="h-9 px-4 inline-flex items-center rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                Cancel
            </a>
            <button type="submit"
                    class="h-9 px-5 inline-flex items-center gap-1.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-check text-[11px] text-[#C5A059]"></i>
                <span>Create Brand</span>
            </button>
        </div>
    </form>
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
