@extends('layouts.dashboard')

@section('title', 'Import Products')

@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-8">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <h1 class="text-lg font-display font-bold text-[#111315]">CSV / Excel Product Import</h1>
            <p class="text-xs text-stone-500 mt-0.5">Bulk-create catalog items from a spreadsheet or jump to OCR image import.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.bulk-import.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">
                <i class="fas fa-wand-magic-sparkles text-[11px] text-[#C5A059]"></i> Bulk Image OCR
            </a>
            <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">
                <i class="fas fa-arrow-left text-[11px]"></i> Back
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-900">{{ session('error') }}</div>
    @endif
    @if(session('errors_list') && count(session('errors_list')) > 0)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
            <div class="font-semibold mb-1.5">Row Errors:</div>
            <ul class="list-disc list-inside space-y-0.5 max-h-40 overflow-y-auto">
                @foreach(session('errors_list') as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white border border-stone-200/90 rounded-xl p-6">
            <h2 class="text-sm font-display font-semibold text-[#111315] mb-4">Upload Spreadsheet</h2>

            <form action="{{ route('admin.products.import.process') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <label for="file" class="flex flex-col items-center justify-center px-6 py-10 border border-dashed border-stone-300 rounded-xl cursor-pointer bg-stone-50/60 hover:bg-stone-50 hover:border-[#C5A059] transition-colors text-center">
                    <i class="fas fa-file-csv text-3xl text-emerald-600 mb-2"></i>
                    <span class="text-xs font-medium text-[#111315]">Click to choose .xlsx, .xls, or .csv</span>
                    <span class="text-[11px] text-stone-400 mt-1" id="file-name">Max file size: 10 MB</span>
                    <input id="file" name="file" type="file" class="sr-only" accept=".xlsx,.xls,.csv" required>
                </label>

                <button type="submit" class="w-full h-10 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-semibold transition-colors">
                    <i class="fas fa-upload mr-1.5 text-[#C5A059]"></i> Import Products
                </button>
            </form>
        </div>

        <div class="bg-white border border-stone-200/90 rounded-xl p-6 flex flex-col justify-between space-y-5">
            <div>
                <h2 class="text-sm font-display font-semibold text-[#111315] mb-3">CSV Template Columns</h2>
                <div class="bg-stone-50 border border-stone-200/70 rounded-lg p-4 space-y-2 text-xs">
                    <div class="flex justify-between"><span class="font-mono font-semibold">name *</span><span class="text-stone-500">Product title</span></div>
                    <div class="flex justify-between"><span class="font-mono font-semibold">express_price *</span><span class="text-stone-500">Fast delivery price (RWF)</span></div>
                    <div class="flex justify-between"><span class="font-mono">standard_price</span><span class="text-stone-500">7+ days delivery price</span></div>
                    <div class="flex justify-between"><span class="font-mono">shipping_type</span><span class="text-stone-500">both | express_only | standard_only</span></div>
                    <div class="flex justify-between"><span class="font-mono">stock</span><span class="text-stone-500">Quantity in stock</span></div>
                    <div class="flex justify-between"><span class="font-mono">category / brand</span><span class="text-stone-500">Auto-created if missing</span></div>
                    <div class="flex justify-between"><span class="font-mono">description</span><span class="text-stone-500">Optional text</span></div>
                </div>
            </div>

            <a href="{{ route('admin.products.import.template') }}"
               class="w-full h-10 inline-flex items-center justify-center rounded-lg bg-[#C5A059] hover:bg-[#A98643] text-[#111315] text-xs font-semibold transition-colors">
                <i class="fas fa-download mr-1.5"></i> Download CSV Template
            </a>
        </div>
    </div>
</div>

<script>
    document.getElementById('file')?.addEventListener('change', function(e) {
        const name = e.target.files[0]?.name;
        document.getElementById('file-name').textContent = name ? `Selected: ${name}` : 'Max file size: 10 MB';
    });
</script>
@endsection
