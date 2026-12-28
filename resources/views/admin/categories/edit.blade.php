@extends('layouts.dashboard')

@section('title', 'Edit Category — ' . $category->name)

@section('content')
<div class="max-w-xl mx-auto space-y-6 pb-8">
    <div class="flex items-center justify-between bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <h1 class="text-lg font-display font-bold text-[#111315]">Edit Category</h1>
            <p class="text-xs text-stone-500 mt-0.5 tabular-nums">
                {{ $category->products_count }} products · {{ $category->brands_count }} brands · <span class="font-mono">/category/{{ $category->slug }}</span>
            </p>
        </div>
        <a href="{{ route('admin.categories.index') }}" class="h-9 px-3 inline-flex items-center gap-1.5 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">
            <i class="fas fa-arrow-left text-[11px]"></i> Back
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white border border-stone-200/90 rounded-xl p-6">
        <form action="{{ route('admin.categories.update', $category->id) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                    Category Name <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="name" id="name" value="{{ old('name', $category->name) }}" required
                       class="w-full h-10 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
            </div>

            <div class="flex items-center justify-between pt-4 border-t border-stone-100">
                <a href="{{ route('admin.products.index', ['category_id' => $category->id]) }}" class="text-xs font-medium text-[#A98643] hover:underline">
                    View {{ $category->products_count }} products →
                </a>
                <div class="flex gap-2.5">
                    <a href="{{ route('admin.categories.index') }}" class="h-9 px-4 inline-flex items-center rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">Cancel</a>
                    <button type="submit" class="h-9 px-5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-semibold">Save Changes</button>
                </div>
            </div>
        </form>
    </div>

    <div class="bg-white border border-rose-200/80 rounded-xl p-5 flex items-center justify-between gap-4">
        <div>
            <div class="text-xs font-semibold text-rose-700">Delete Category</div>
            <div class="text-[11px] text-stone-500">Removes this category from the catalog.</div>
        </div>
        <form action="{{ route('admin.categories.destroy', $category->id) }}" method="POST" onsubmit="return confirm('Delete this category permanently?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-semibold transition-colors">
                Delete
            </button>
        </form>
    </div>
</div>
@endsection
