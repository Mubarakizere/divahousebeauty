@extends('layouts.dashboard')

@section('title', 'Review Batch #' . $batch->id)

@section('content')
<div class="space-y-6 pb-20">

    {{-- Top Bar --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <a href="{{ route('admin.bulk-import.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-[#111315] transition-colors mb-1">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Back to Batches</span>
            </a>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">
                    Review &amp; Publish — Batch #{{ $batch->id }}
                </h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                    <span id="batch-total-count">{{ $items->count() }}</span> items
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.bulk-import.crop', $batch) }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-crop-simple text-[11px] text-stone-400"></i>
                <span>Crop Studio</span>
            </a>
            <a href="{{ route('admin.products.index') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-boxes-stacked text-[11px] text-stone-400"></i>
                <span>Products</span>
            </a>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">
            <i class="fas fa-circle-check text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('info'))
        <div class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-900">
            <i class="fas fa-circle-info text-amber-600"></i>
            <span>{{ session('info') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-900">
            <i class="fas fa-circle-exclamation text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Live Batch OCR Progress Strip --}}
    <div id="batch-progress-card"
         class="bg-white border border-stone-200/90 rounded-xl p-4 space-y-2.5 {{ $batch->is_complete ? 'hidden' : '' }}">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 font-semibold text-[#111315]">
                <i class="fas fa-spinner fa-spin text-[#C5A059]" id="progress-spinner"></i>
                <span id="progress-title">OCR processing in background...</span>
            </div>
            <div class="font-mono text-stone-600 tabular-nums" id="progress-metrics">
                {{ $batch->processed_images }}/{{ $batch->total_images }} ({{ $batch->progress_percentage }}%)
            </div>
        </div>
        <div class="w-full h-2 rounded-full bg-stone-100 overflow-hidden">
            <div id="progress-bar"
                 class="h-full bg-[#C5A059] rounded-full transition-all duration-300"
                 style="width: {{ min(100, $batch->progress_percentage) }}%"></div>
        </div>
    </div>

    {{-- Insert Form & Defaults Card --}}
    <form id="insert-batch-form" action="{{ route('admin.bulk-import.insert', $batch) }}" method="POST" class="space-y-5">
        @csrf

        {{-- Default Settings Card --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-display font-bold text-[#111315]">Batch Defaults &amp; Auto-Fill</h2>
                    <p class="text-[11px] text-stone-500">Applies as fallback during publish, or populate directly into table rows.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="apply-empty-btn"
                            class="h-8 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                        Fill Empty Rows
                    </button>
                    <button type="button" id="apply-all-btn"
                            class="h-8 px-3 rounded-lg bg-stone-100 hover:bg-stone-200 text-xs font-medium text-[#111315] transition-colors">
                        Overwrite All Un-Inserted
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="default_category_id" class="block text-xs font-semibold text-[#111315] mb-1">Default Category</label>
                    <select id="default_category_id" name="default_category_id"
                            class="w-full h-9 px-3 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] outline-none">
                        <option value="">None (Require per-item category)</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="default_brand_id" class="block text-xs font-semibold text-[#111315] mb-1">Default Brand</label>
                    <select id="default_brand_id" name="default_brand_id"
                            class="w-full h-9 px-3 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] outline-none">
                        <option value="">None (Optional)</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" data-category-id="{{ $brand->category_id }}">{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="default_stock" class="block text-xs font-semibold text-[#111315] mb-1">Default Stock</label>
                    <input id="default_stock" name="default_stock" type="number" min="0" value="10"
                           class="w-full h-9 px-3 rounded-lg border border-stone-200 text-xs text-[#111315] tabular-nums focus:border-[#C5A059] outline-none">
                </div>
            </div>
        </div>

        {{-- Items Review Table --}}
        <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-stone-200 bg-[#F7F7F5]/80 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="py-3 px-4 w-28">Image</th>
                            <th class="py-3 px-3 min-w-[230px]">Product Title &amp; Description</th>
                            <th class="py-3 px-3 min-w-[210px]">Pricing (RWF)</th>
                            <th class="py-3 px-3 min-w-[210px]">Taxonomy &amp; Stock</th>
                            <th class="py-3 px-3 w-36">Status</th>
                            <th class="py-3 px-4 text-right w-32">Row Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-xs">
                        @forelse($items as $item)
                            @php
                                $thumb = $item->cropped_image_path ?: $item->temp_image_path;
                                $isLocked = $item->status === 'inserted';
                            @endphp
                            <tr id="item-row-{{ $item->id }}"
                                data-item-id="{{ $item->id }}"
                                data-status="{{ $item->status }}"
                                data-dirty="0"
                                class="{{ $isLocked ? 'bg-emerald-50/30' : 'hover:bg-stone-50/60' }} transition-colors">

                                {{-- Thumbnail + Filename --}}
                                <td class="py-3.5 px-4 align-top">
                                    <div class="space-y-1.5">
                                        @if($thumb)
                                            <a href="{{ asset('storage/' . $thumb) }}" target="_blank" class="block w-16 h-16 rounded-lg border border-stone-200 overflow-hidden bg-stone-100">
                                                <img src="{{ asset('storage/' . $thumb) }}" alt="{{ $item->original_filename }}" class="w-full h-full object-cover">
                                            </a>
                                        @else
                                            <div class="w-16 h-16 rounded-lg border border-stone-200 bg-stone-100 flex items-center justify-center text-stone-400">
                                                <i class="fas fa-image"></i>
                                            </div>
                                        @endif
                                        <div class="text-[10px] font-mono text-stone-400 truncate max-w-[84px]" title="{{ $item->original_filename }}">
                                            {{ $item->original_filename }}
                                        </div>
                                        @if($item->ocr_raw_text)
                                            <details class="text-[10px] text-stone-500">
                                                <summary class="cursor-pointer text-[#9A7838] font-medium">Raw OCR</summary>
                                                <pre class="mt-1 p-1.5 rounded bg-stone-100 whitespace-pre-wrap text-[9px] max-w-[140px]">{{ $item->ocr_raw_text }}</pre>
                                            </details>
                                        @endif
                                    </div>
                                </td>

                                {{-- Name & Description --}}
                                <td class="py-3.5 px-3 align-top space-y-2">
                                    <input type="text"
                                           data-field="parsed_name"
                                           value="{{ $item->parsed_name }}"
                                           placeholder="Product name"
                                           {{ $isLocked ? 'disabled' : '' }}
                                           class="item-input w-full h-8 px-2.5 rounded-lg border border-stone-200 text-xs font-medium text-[#111315] focus:border-[#C5A059] outline-none disabled:bg-stone-50">
                                    <textarea data-field="description"
                                              rows="2"
                                              placeholder="Short product description (optional)"
                                              {{ $isLocked ? 'disabled' : '' }}
                                              class="item-input w-full px-2.5 py-1.5 rounded-lg border border-stone-200 text-[11px] text-stone-700 focus:border-[#C5A059] outline-none resize-none disabled:bg-stone-50">{{ $item->description }}</textarea>
                                </td>

                                {{-- Pricing --}}
                                <td class="py-3.5 px-3 align-top space-y-2">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[10px] text-stone-500 mb-0.5">Standard (7d)</label>
                                            <input type="number"
                                                   step="1"
                                                   min="0"
                                                   data-field="standard_price"
                                                   value="{{ $item->standard_price !== null ? (float) $item->standard_price : '' }}"
                                                   placeholder="e.g. 15000"
                                                   {{ $isLocked ? 'disabled' : '' }}
                                                   class="item-input w-full h-8 px-2 rounded-lg border border-stone-200 text-xs tabular-nums focus:border-[#C5A059] outline-none disabled:bg-stone-50">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-stone-500 mb-0.5">Express (24h)</label>
                                            <input type="number"
                                                   step="1"
                                                   min="0"
                                                   data-field="express_price"
                                                   value="{{ $item->express_price !== null ? (float) $item->express_price : '' }}"
                                                   placeholder="optional"
                                                   {{ $isLocked ? 'disabled' : '' }}
                                                   class="item-input w-full h-8 px-2 rounded-lg border border-stone-200 text-xs tabular-nums focus:border-[#C5A059] outline-none disabled:bg-stone-50">
                                        </div>
                                    </div>
                                    <div class="shipping-preview text-[10px] font-medium text-stone-500"></div>
                                </td>

                                {{-- Category / Brand / Stock --}}
                                <td class="py-3.5 px-3 align-top space-y-2">
                                    <select data-field="category_id"
                                            {{ $isLocked ? 'disabled' : '' }}
                                            class="item-input w-full h-8 px-2 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] outline-none disabled:bg-stone-50">
                                        <option value="">Use Default Category</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}" {{ (int) $item->category_id === (int) $category->id ? 'selected' : '' }}>
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <div class="grid grid-cols-3 gap-2">
                                        <select data-field="brand_id"
                                                {{ $isLocked ? 'disabled' : '' }}
                                                class="item-input col-span-2 h-8 px-2 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] outline-none disabled:bg-stone-50">
                                            <option value="">Default Brand</option>
                                            @foreach($brands as $brand)
                                                <option value="{{ $brand->id }}" data-category-id="{{ $brand->category_id }}" {{ (int) $item->brand_id === (int) $brand->id ? 'selected' : '' }}>
                                                    {{ $brand->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="number"
                                               min="0"
                                               data-field="stock"
                                               value="{{ $item->stock ?? 10 }}"
                                               title="Stock quantity"
                                               {{ $isLocked ? 'disabled' : '' }}
                                               class="item-input h-8 px-2 rounded-lg border border-stone-200 text-xs tabular-nums focus:border-[#C5A059] outline-none disabled:bg-stone-50">
                                    </div>
                                </td>

                                {{-- Status --}}
                                <td class="py-3.5 px-3 align-top space-y-1.5">
                                    <span class="row-status-badge inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold capitalize
                                        @if($item->status === 'ready') bg-emerald-50 text-emerald-700 border border-emerald-200
                                        @elseif($item->status === 'inserted') bg-[#111315] text-[#C5A059]
                                        @elseif($item->status === 'failed') bg-rose-50 text-rose-700 border border-rose-200
                                        @else bg-amber-50 text-amber-800 border border-amber-200 @endif">
                                        {{ $item->status }}
                                    </span>

                                    <div class="row-error text-[11px] text-rose-600 leading-snug {{ $item->error_message ? '' : 'hidden' }}">
                                        {{ $item->error_message }}
                                    </div>

                                    @if($item->product)
                                        <div>
                                            <a href="{{ route('admin.products.edit', $item->product) }}"
                                               class="text-[11px] text-[#9A7838] underline hover:text-[#111315]">
                                                View Product →
                                            </a>
                                        </div>
                                    @endif
                                </td>

                                {{-- Actions --}}
                                <td class="py-3.5 px-4 align-top text-right">
                                    <div class="inline-flex flex-col items-end gap-1.5">
                                        @if(!$isLocked)
                                            <button type="button"
                                                    onclick="window.previewBatch?.saveItem({{ $item->id }})"
                                                    class="save-row-btn h-7 px-2.5 inline-flex items-center gap-1 rounded-md border border-stone-200 bg-white hover:bg-stone-100 text-[11px] font-medium text-stone-700">
                                                <i class="fas fa-check text-[10px] text-emerald-600"></i>
                                                <span>Save</span>
                                            </button>
                                        @endif

                                        <button type="button"
                                                onclick="window.previewBatch?.deleteItem({{ $item->id }})"
                                                class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md border border-rose-200 text-rose-600 hover:bg-rose-50 text-[11px] font-medium">
                                            <i class="fas fa-trash text-[10px]"></i>
                                            <span>Remove</span>
                                        </button>

                                        <span class="row-save-feedback text-[10px] font-medium"></span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-xs text-stone-500">
                                    This batch has no items.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Sticky Publish Footer --}}
        <div class="sticky bottom-4 z-20 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl bg-[#111315] text-white px-5 py-3.5 shadow-xl border border-zinc-800">
            <div class="text-xs flex flex-wrap items-center gap-3">
                <span class="px-2.5 py-1 rounded-md bg-[#C5A059] text-[#111315] font-bold tabular-nums" id="ready-count-pill">
                    {{ $items->where('status', 'ready')->count() }} Ready
                </span>
                <span class="text-stone-300">Save any inline edits before inserting ready items into your live catalog.</span>
            </div>

            <button type="submit"
                    class="h-9 px-5 inline-flex items-center justify-center gap-2 rounded-lg bg-[#C5A059] hover:bg-[#b58f48] text-[#111315] text-xs font-bold transition-colors shrink-0">
                <i class="fas fa-rocket text-[11px]"></i>
                <span>Publish Ready Products</span>
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const progressUrl = @json(route('admin.bulk-import.progress', $batch));
    const updateUrlTemplate = @json(route('admin.bulk-import.items.update', ['item' => '__ID__']));
    const deleteUrlTemplate = @json(route('admin.bulk-import.items.destroy', ['item' => '__ID__']));
    let batchComplete = @json((bool) $batch->is_complete);

    function updateRowShippingLabel(row) {
        const std = parseFloat(row.querySelector('[data-field="standard_price"]')?.value || '0');
        const exp = parseFloat(row.querySelector('[data-field="express_price"]')?.value || '0');
        const el = row.querySelector('.shipping-preview');
        if (!el) return;

        if (std > 0 && exp > std) {
            el.innerHTML = '<span class="text-emerald-700">Shipping: Standard + Express (Both)</span>';
        } else if (std > 0) {
            el.innerHTML = '<span class="text-stone-600">Shipping: Standard Only</span>';
        } else if (exp > 0) {
            el.innerHTML = '<span class="text-amber-700">Shipping: Express Only</span>';
        } else {
            el.innerHTML = '<span class="text-rose-600">Enter Express or Standard price</span>';
        }
    }

    function updateReadyPill() {
        const readyRows = Array.from(document.querySelectorAll('tr[data-item-id]'))
            .filter(r => r.dataset.status === 'ready').length;
        const pill = document.getElementById('ready-count-pill');
        if (pill) pill.textContent = `${readyRows} Ready`;

        const totalEl = document.getElementById('batch-total-count');
        if (totalEl) totalEl.textContent = document.querySelectorAll('tr[data-item-id]').length;
    }

    function setRowBadge(row, status, errorMsg = '') {
        row.dataset.status = status;
        const badge = row.querySelector('.row-status-badge');
        if (badge) {
            let cls = 'row-status-badge inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold capitalize ';
            if (status === 'ready') cls += 'bg-emerald-50 text-emerald-700 border border-emerald-200';
            else if (status === 'inserted') cls += 'bg-[#111315] text-[#C5A059]';
            else if (status === 'failed') cls += 'bg-rose-50 text-rose-700 border border-rose-200';
            else cls += 'bg-amber-50 text-amber-800 border border-amber-200';
            badge.className = cls;
            badge.textContent = status;
        }
        const errEl = row.querySelector('.row-error');
        if (errEl) {
            errEl.textContent = errorMsg || '';
            errEl.classList.toggle('hidden', !errorMsg);
        }
        updateReadyPill();
    }

    document.querySelectorAll('tr[data-item-id]').forEach(row => {
        updateRowShippingLabel(row);
        row.querySelectorAll('.item-input').forEach(inp => {
            inp.addEventListener('input', () => {
                row.dataset.dirty = '1';
                updateRowShippingLabel(row);
            });
            inp.addEventListener('change', () => {
                row.dataset.dirty = '1';
                updateRowShippingLabel(row);
            });
        });
    });

    async function saveItem(itemId) {
        const row = document.getElementById(`item-row-${itemId}`);
        if (!row) return;

        const feedback = row.querySelector('.row-save-feedback');
        const payload = {
            parsed_name: row.querySelector('[data-field="parsed_name"]')?.value || null,
            description: row.querySelector('[data-field="description"]')?.value || null,
            standard_price: row.querySelector('[data-field="standard_price"]')?.value || null,
            express_price: row.querySelector('[data-field="express_price"]')?.value || null,
            category_id: row.querySelector('[data-field="category_id"]')?.value || null,
            brand_id: row.querySelector('[data-field="brand_id"]')?.value || null,
            stock: row.querySelector('[data-field="stock"]')?.value || 10,
        };

        try {
            if (feedback) {
                feedback.className = 'row-save-feedback text-[10px] font-medium text-stone-500';
                feedback.textContent = 'Saving...';
            }

            const res = await fetch(updateUrlTemplate.replace('__ID__', itemId), {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const json = await res.json();
            if (!res.ok || !json.success) {
                throw new Error(json.message || 'Validation error');
            }

            row.dataset.dirty = '0';
            setRowBadge(row, 'ready', '');
            if (feedback) {
                feedback.className = 'row-save-feedback text-[10px] font-medium text-emerald-700';
                feedback.textContent = 'Saved ✓';
                setTimeout(() => { feedback.textContent = ''; }, 2500);
            }
        } catch (err) {
            if (feedback) {
                feedback.className = 'row-save-feedback text-[10px] font-medium text-rose-600';
                feedback.textContent = err.message || 'Save failed';
            }
        }
    }

    async function deleteItem(itemId) {
        if (!confirm('Remove this item from the batch?')) return;
        const row = document.getElementById(`item-row-${itemId}`);

        try {
            const res = await fetch(deleteUrlTemplate.replace('__ID__', itemId), {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const json = await res.json();
            if (res.ok && json.success) {
                row?.remove();
                updateReadyPill();
            }
        } catch (err) {
            alert('Failed to delete item.');
        }
    }

    async function applyDefaults(overwriteExisting) {
        const defCat = document.getElementById('default_category_id')?.value || '';
        const defBrand = document.getElementById('default_brand_id')?.value || '';
        const defStock = document.getElementById('default_stock')?.value || '';

        const rows = Array.from(document.querySelectorAll('tr[data-item-id]'))
            .filter(r => r.dataset.status !== 'inserted');

        for (const row of rows) {
            let changed = false;
            const catEl = row.querySelector('[data-field="category_id"]');
            const brandEl = row.querySelector('[data-field="brand_id"]');
            const stockEl = row.querySelector('[data-field="stock"]');

            if (defCat && catEl && (overwriteExisting || !catEl.value)) {
                catEl.value = defCat;
                changed = true;
            }
            if (defBrand && brandEl && (overwriteExisting || !brandEl.value)) {
                brandEl.value = defBrand;
                changed = true;
            }
            if (defStock !== '' && stockEl && (overwriteExisting || stockEl.value === '')) {
                stockEl.value = defStock;
                changed = true;
            }

            if (changed) {
                await saveItem(row.dataset.itemId);
            }
        }
    }

    document.getElementById('apply-empty-btn')?.addEventListener('click', () => applyDefaults(false));
    document.getElementById('apply-all-btn')?.addEventListener('click', () => applyDefaults(true));

    // Poll OCR progress while incomplete
    if (!batchComplete) {
        const pollTimer = setInterval(async () => {
            try {
                const res = await fetch(progressUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                const b = data.batch;

                const bar = document.getElementById('progress-bar');
                const metrics = document.getElementById('progress-metrics');
                const card = document.getElementById('batch-progress-card');
                if (bar) bar.style.width = `${Math.min(100, b.progress_percentage)}%`;
                if (metrics) metrics.textContent = `${b.processed_images}/${b.total_images} (${b.progress_percentage}%)`;

                (data.items || []).forEach(item => {
                    const row = document.getElementById(`item-row-${item.id}`);
                    if (!row || row.dataset.dirty === '1') return;

                    const nameEl = row.querySelector('[data-field="parsed_name"]');
                    const stdEl = row.querySelector('[data-field="standard_price"]');
                    const expEl = row.querySelector('[data-field="express_price"]');

                    if (nameEl && item.parsed_name && !nameEl.value) nameEl.value = item.parsed_name;
                    if (stdEl && item.standard_price && !stdEl.value) stdEl.value = item.standard_price;
                    if (expEl && item.express_price && !expEl.value) expEl.value = item.express_price;

                    setRowBadge(row, item.status, item.error_message || '');
                    updateRowShippingLabel(row);
                });

                if (b.is_complete) {
                    clearInterval(pollTimer);
                    card?.classList.add('hidden');
                }
            } catch (_) {
                // Silent retry on next tick
            }
        }, 2500);
    }

    window.previewBatch = { saveItem, deleteItem };
});
</script>
@endpush
