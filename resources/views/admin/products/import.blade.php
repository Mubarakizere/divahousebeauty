@extends('layouts.dashboard')

@section('title', 'CSV & Excel Product Import')

@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-8">

    {{-- Top Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <a href="{{ route('admin.products.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-[#111315] transition-colors mb-1">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Back to Products</span>
            </a>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">CSV &amp; Excel Catalog Import</h1>
                @isset($totalProducts)
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                        {{ number_format($totalProducts) }} live SKUs
                    </span>
                @endisset
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.bulk-import.index') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-wand-magic-sparkles text-[11px] text-[#C5A059]"></i>
                <span>Bulk Image OCR</span>
            </a>
            <a href="{{ route('admin.products.import.template') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-download text-[11px] text-[#C5A059]"></i>
                <span>Download CSV Template</span>
            </a>
        </div>
    </div>

    {{-- Flash & Row Errors --}}
    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-900 space-y-2">
            <div class="flex items-center gap-2 font-semibold">
                <i class="fas fa-circle-check text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
            @if(session('errors_list') && count(session('errors_list')) > 0)
                <div class="mt-2 pt-2 border-t border-emerald-200/80 text-rose-800">
                    <div class="font-semibold mb-1">Skipped / Row Warnings:</div>
                    <ul class="list-disc pl-4 space-y-0.5 text-[11px] max-h-40 overflow-y-auto">
                        @foreach(session('errors_list') as $rowError)
                            <li>{{ $rowError }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-900">
            <i class="fas fa-circle-exclamation text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- Upload Form --}}
        <form id="csv-import-form"
              action="{{ route('admin.products.import.process') }}"
              method="POST"
              enctype="multipart/form-data"
              class="lg:col-span-7 bg-white border border-stone-200/90 rounded-xl overflow-hidden">
            @csrf

            <div class="p-5 sm:p-6 space-y-5">
                <div>
                    <h2 class="text-sm font-display font-bold text-[#111315]">Upload Spreadsheet</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Accepted formats: <span class="font-mono text-[#111315]">.csv</span>, <span class="font-mono text-[#111315]">.xlsx</span>, <span class="font-mono text-[#111315]">.xls</span> (max 10MB).</p>
                </div>

                <div id="csv-dropzone"
                     class="border-2 border-dashed border-stone-300 hover:border-[#C5A059] rounded-xl p-8 text-center transition-colors cursor-pointer bg-[#F7F7F5]/60">
                    <input id="file"
                           name="file"
                           type="file"
                           accept=".csv,.xlsx,.xls,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                           required
                           class="sr-only">

                    <div class="w-11 h-11 rounded-xl bg-[#111315] text-[#C5A059] flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-file-csv text-lg"></i>
                    </div>
                    <p class="text-sm font-semibold text-[#111315]">
                        Drop your spreadsheet here, or <span class="text-[#9A7838] underline">choose file</span>
                    </p>
                    <p class="text-[11px] text-stone-500 mt-1">
                        Heading row required on line 1 (download sample template if starting fresh).
                    </p>
                </div>

                <div id="csv-file-preview" class="hidden rounded-lg border border-stone-200 bg-stone-50 px-4 py-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                            <i class="fas fa-file-excel text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <div id="csv-file-name" class="text-xs font-semibold text-[#111315] truncate">—</div>
                            <div id="csv-file-size" class="text-[11px] text-stone-500 tabular-nums">—</div>
                        </div>
                    </div>
                    <button type="button" id="csv-clear-btn" class="text-xs font-medium text-rose-600 hover:text-rose-700 shrink-0">
                        Remove
                    </button>
                </div>
            </div>

            <div class="px-5 sm:px-6 py-4 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-between gap-3">
                <span class="text-[11px] text-stone-500">New categories/brands in rows are created automatically.</span>
                <button type="submit"
                        id="csv-submit-btn"
                        class="h-9 px-5 inline-flex items-center gap-1.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                    <i class="fas fa-upload text-[11px] text-[#C5A059]"></i>
                    <span id="csv-submit-label">Import Products</span>
                </button>
            </div>
        </form>

        {{-- Right Column: Column Spec + Taxonomy Reference --}}
        <div class="lg:col-span-5 space-y-5">
            <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">CSV Template Columns</h2>
                <div class="divide-y divide-stone-100 text-xs">
                    <div class="py-1.5 flex items-center justify-between gap-2">
                        <span class="font-mono font-semibold text-[#111315]">name</span>
                        <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 text-[10px] font-semibold">Required</span>
                    </div>
                    <div class="py-1.5 flex items-center justify-between gap-2">
                        <span class="font-mono text-stone-700">description</span>
                        <span class="text-[11px] text-stone-400">Product details</span>
                    </div>
                    <div class="py-1.5 flex items-center justify-between gap-2">
                        <span class="font-mono text-stone-700">express_price</span>
                        <span class="text-[11px] text-stone-400">24h price (RWF)</span>
                    </div>
                    <div class="py-1.5 flex items-center justify-between gap-2">
                        <span class="font-mono text-stone-700">standard_price</span>
                        <span class="text-[11px] text-stone-400">7-day price (RWF)</span>
                    </div>
                    <div class="py-1.5 flex items-center justify-between gap-2">
                        <span class="font-mono text-stone-700">shipping_type</span>
                        <span class="font-mono text-[10px] text-stone-500">both | express_only | standard_only</span>
                    </div>
                    <div class="py-1.5 flex items-center justify-between gap-2">
                        <span class="font-mono text-stone-700">stock</span>
                        <span class="text-[11px] text-stone-400">Integer inventory</span>
                    </div>
                    <div class="py-1.5 flex items-center justify-between gap-2">
                        <span class="font-mono text-stone-700">category / brand</span>
                        <span class="text-[11px] text-stone-400">Exact name (auto-matched)</span>
                    </div>
                </div>
            </div>

            {{-- Existing Categories & Brands Reference --}}
            <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Existing Taxonomy Reference</h2>
                    <span id="copy-toast" class="hidden text-[11px] font-semibold text-emerald-700">Copied!</span>
                </div>
                <p class="text-[11px] text-stone-500 -mt-2">Match exact spelling in CSV to reuse existing categories &amp; brands (click any pill to copy).</p>

                <div>
                    <div class="text-[11px] font-semibold text-[#111315] mb-1.5">
                        Categories ({{ isset($categories) ? $categories->count() : 0 }})
                    </div>
                    <div class="flex flex-wrap gap-1.5 max-h-28 overflow-y-auto">
                        @forelse(($categories ?? collect()) as $cat)
                            <button type="button"
                                    onclick="window.copyTaxonomyName(@js($cat->name))"
                                    class="px-2 py-0.5 rounded-md bg-stone-100 hover:bg-[#111315] hover:text-white text-[11px] text-stone-700 transition-colors">
                                {{ $cat->name }}
                            </button>
                        @empty
                            <span class="text-[11px] text-stone-400">No categories yet.</span>
                        @endforelse
                    </div>
                </div>

                <div class="pt-2 border-t border-stone-100">
                    <div class="text-[11px] font-semibold text-[#111315] mb-1.5">
                        Brands ({{ isset($brands) ? $brands->count() : 0 }})
                    </div>
                    <div class="flex flex-wrap gap-1.5 max-h-36 overflow-y-auto">
                        @forelse(($brands ?? collect()) as $b)
                            <button type="button"
                                    onclick="window.copyTaxonomyName(@js($b->name))"
                                    title="{{ $b->category ? 'Category: ' . $b->category->name : '' }}"
                                    class="px-2 py-0.5 rounded-md border border-stone-200 bg-white hover:border-[#C5A059] hover:bg-[#C5A059]/10 text-[11px] text-stone-700 transition-colors">
                                {{ $b->name }}
                            </button>
                        @empty
                            <span class="text-[11px] text-stone-400">No brands yet.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const dropzone = document.getElementById('csv-dropzone');
    const fileInput = document.getElementById('file');
    const preview = document.getElementById('csv-file-preview');
    const fileNameEl = document.getElementById('csv-file-name');
    const fileSizeEl = document.getElementById('csv-file-size');
    const clearBtn = document.getElementById('csv-clear-btn');
    const form = document.getElementById('csv-import-form');
    const submitBtn = document.getElementById('csv-submit-btn');
    const submitLabel = document.getElementById('csv-submit-label');

    dropzone.addEventListener('click', () => fileInput.click());

    ['dragenter', 'dragover'].forEach(evt => {
        dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.add('border-[#C5A059]', 'bg-[#C5A059]/10');
        });
    });

    ['dragleave', 'drop'].forEach(evt => {
        dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('border-[#C5A059]', 'bg-[#C5A059]/10');
        });
    });

    dropzone.addEventListener('drop', (e) => {
        const files = e.dataTransfer?.files;
        if (files && files.length > 0) {
            const dt = new DataTransfer();
            dt.items.add(files[0]);
            fileInput.files = dt.files;
            renderFile(files[0]);
        }
    });

    fileInput.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (file) renderFile(file);
    });

    clearBtn.addEventListener('click', () => {
        fileInput.value = '';
        preview.classList.add('hidden');
    });

    function renderFile(file) {
        fileNameEl.textContent = file.name;
        fileSizeEl.textContent = file.size > 1024 * 1024
            ? `${(file.size / (1024 * 1024)).toFixed(2)} MB`
            : `${Math.max(1, Math.round(file.size / 1024))} KB`;
        preview.classList.remove('hidden');
    }

    form.addEventListener('submit', () => {
        submitBtn.disabled = true;
        submitLabel.textContent = 'Importing...';
    });

    window.copyTaxonomyName = async (text) => {
        try {
            await navigator.clipboard.writeText(text);
            const toast = document.getElementById('copy-toast');
            if (toast) {
                toast.classList.remove('hidden');
                setTimeout(() => toast.classList.add('hidden'), 1500);
            }
        } catch (_) {}
    };
});
</script>
@endpush
