@extends('layouts.dashboard')

@section('title', 'Add Category')

@section('content')
<div class="max-w-xl mx-auto space-y-6 pb-8">
    <div class="flex items-center justify-between bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <h1 class="text-lg font-display font-bold text-[#111315]">Add Category</h1>
            <p class="text-xs text-stone-500 mt-0.5">Group products by top-level storefront category.</p>
        </div>
        <a href="{{ route('admin.categories.index') }}" class="h-9 px-3 inline-flex items-center gap-1.5 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">
            <i class="fas fa-arrow-left text-[11px]"></i> Back
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white border border-stone-200/90 rounded-xl p-6">
        <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-5">
            @csrf
            <div>
                <label for="name" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1.5">
                    Category Name <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required
                       placeholder="e.g., Skincare, Lashes, Makeup"
                       class="w-full h-10 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                <p class="text-[11px] text-stone-400 mt-1">URL slug is generated automatically.</p>
            </div>

            <div class="flex justify-end gap-2.5 pt-4 border-t border-stone-100">
                <a href="{{ route('admin.categories.index') }}" class="h-9 px-4 inline-flex items-center rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">Cancel</a>
                <button type="submit" class="h-9 px-5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-semibold">Save Category</button>
            </div>
        </form>
    </div>
</div>
@endsection
