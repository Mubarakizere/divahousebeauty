@extends('layouts.dashboard')

@section('title', 'Bulk Image OCR Import')

@section('content')
<div x-data="{ deleteModal: { open: false, id: null, action: '' } }"
     @keydown.window.escape="deleteModal.open = false"
     class="space-y-6 pb-8">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Bulk Image OCR Import</h1>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#111315] text-[#C5A059]">
                    AI Vision + Tesseract
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">Upload product cards, crop images cleanly, auto-extract titles and prices, and publish products in batch.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.products.import') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-file-csv text-[11px] text-emerald-600"></i>
                <span>CSV / Excel Import</span>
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
            <div class="font-semibold mb-1">Upload error:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Batches</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">
                {{ number_format($stats['total_batches'] ?? $batches->count()) }}
            </div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Images Uploaded</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">
                {{ number_format($stats['total_images'] ?? $batches->sum('total_images')) }}
            </div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Ready to Publish</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#9A7838] tabular-nums">
                {{ number_format($stats['ready_items'] ?? 0) }}
            </div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Products Created</div>
            <div class="mt-1.5 text-xl font-display font-bold text-emerald-700 tabular-nums">
                {{ number_format($stats['inserted_items'] ?? 0) }}
            </div>
        </div>
    </div>

    {{-- Workflow Pipeline --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
        <div class="bg-white border border-[#111315] rounded-xl p-4 flex items-start gap-3">
            <span class="w-7 h-7 rounded-lg bg-[#111315] text-[#C5A059] font-mono text-xs font-bold flex items-center justify-center shrink-0">01</span>
            <div>
                <h2 class="text-xs font-semibold text-[#111315]">Upload Images (Max 200)</h2>
                <p class="text-[11px] text-stone-500 mt-0.5">JPEG, PNG, or WebP files up to 10MB each.</p>
            </div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4 flex items-start gap-3">
            <span class="w-7 h-7 rounded-lg bg-stone-100 text-stone-700 font-mono text-xs font-bold flex items-center justify-center shrink-0">02</span>
            <div>
                <h2 class="text-xs font-semibold text-[#111315]">Crop &amp; Optimize to WebP</h2>
                <p class="text-[11px] text-stone-500 mt-0.5">Trim backgrounds interactively or auto-crop the whole batch.</p>
            </div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4 flex items-start gap-3">
            <span class="w-7 h-7 rounded-lg bg-stone-100 text-stone-700 font-mono text-xs font-bold flex items-center justify-center shrink-0">03</span>
            <div>
                <h2 class="text-xs font-semibold text-[#111315]">Review OCR &amp; Insert</h2>
                <p class="text-[11px] text-stone-500 mt-0.5">Verify auto-parsed <span class="font-mono">Name @ Price</span>, assign taxonomy &amp; publish.</p>
            </div>
        </div>
    </div>

    {{-- Upload Dropzone Card --}}
    <form id="bulk-upload-form"
          action="{{ route('admin.bulk-import.upload') }}"
          method="POST"
          enctype="multipart/form-data"
          class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
        @csrf

        <div class="p-5 sm:p-6 space-y-5">
            <div id="bulk-dropzone"
                 class="relative border-2 border-dashed border-stone-300 hover:border-[#C5A059] rounded-xl p-8 sm:p-10 text-center transition-colors cursor-pointer bg-[#F7F7F5]/60">
                <input id="images-input"
                       type="file"
                       name="images[]"
                       multiple
                       accept="image/jpeg,image/jpg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                       class="sr-only">

                <div class="w-12 h-12 rounded-xl bg-[#111315] text-[#C5A059] flex items-center justify-center mx-auto mb-3 shadow-sm">
                    <i class="fas fa-cloud-arrow-up text-lg"></i>
                </div>
                <p class="text-sm font-semibold text-[#111315]">
                    Drag &amp; drop product images here, or <span class="text-[#9A7838] underline">browse device</span>
                </p>
                <p class="text-xs text-stone-500 mt-1">
                    Supports up to 200 images per batch (JPG, PNG, WebP • max 10MB/file)
                </p>
            </div>

            {{-- Selected Files Staging --}}
            <div id="staging-area" class="hidden space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-stone-100">
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2 py-0.5 rounded-full bg-[#111315] text-[#C5A059] font-semibold tabular-nums" id="staged-count">0 files</span>
                        <span class="text-stone-500 tabular-nums" id="staged-size">0 MB</span>
                    </div>
                    <button type="button" id="clear-staged-btn" class="text-xs font-medium text-rose-600 hover:text-rose-700">
                        Clear selection
                    </button>
                </div>

                <div id="preview-grid" class="grid grid-cols-3 sm:grid-cols-6 md:grid-cols-8 lg:grid-cols-10 gap-2.5 max-h-64 overflow-y-auto p-1"></div>
            </div>
        </div>

        <div class="px-5 sm:px-6 py-4 bg-[#F7F7F5] border-t border-stone-200/80 flex flex-col sm:flex-row items-center justify-between gap-3">
            <p class="text-[11px] text-stone-500">
                <i class="fas fa-wand-magic-sparkles text-[#C5A059] mr-1"></i>
                OCR automatically reads <span class="font-mono text-[#111315]">Product Name @ Price</span> labels if present on cards.
            </p>
            <button type="submit"
                    id="upload-submit-btn"
                    disabled
                    class="w-full sm:w-auto h-9 px-5 inline-flex items-center justify-center gap-2 rounded-lg bg-[#111315] hover:bg-zinc-800 disabled:bg-stone-300 disabled:cursor-not-allowed text-white text-xs font-medium transition-colors">
                <i class="fas fa-arrow-right text-[11px] text-[#C5A059]"></i>
                <span id="upload-submit-label">Upload &amp; Proceed to Crop</span>
            </button>
        </div>
    </form>

    {{-- Recent Batches --}}
    <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-stone-200/80 flex items-center justify-between">
            <h2 class="text-sm font-display font-bold text-[#111315]">Recent Import Batches</h2>
            <span class="text-[11px] text-stone-500">Last {{ $batches->count() }} sessions</span>
        </div>

        @if($batches->isEmpty())
            <div class="py-10 text-center text-xs text-stone-500">
                No import batches yet. Upload images above to start your first batch.
            </div>
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-stone-200 bg-[#F7F7F5]/80 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="py-3 px-4">Batch</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3">Progress</th>
                            <th class="py-3 px-3">Item Summary</th>
                            <th class="py-3 px-3">Created</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-xs">
                        @foreach($batches as $batch)
                            <tr class="hover:bg-stone-50/70 transition-colors">
                                <td class="py-3 px-4 font-mono font-semibold text-[#111315]">
                                    #{{ $batch->id }}
                                </td>
                                <td class="py-3 px-3">
                                    @php
                                        $badgeClass = match($batch->status) {
                                            'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'processing' => 'bg-amber-50 text-amber-800 border-amber-200',
                                            'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            default => 'bg-stone-100 text-stone-700 border-stone-200',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11px] font-semibold capitalize {{ $badgeClass }}">
                                        {{ $batch->status }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 w-48">
                                    <div class="flex items-center justify-between text-[11px] tabular-nums mb-1">
                                        <span class="text-stone-600">{{ $batch->processed_images }}/{{ $batch->total_images }} OCR</span>
                                        <span class="font-semibold text-[#111315]">{{ $batch->progress_percentage }}%</span>
                                    </div>
                                    <div class="w-full h-1.5 rounded-full bg-stone-100 overflow-hidden">
                                        <div class="h-full bg-[#C5A059] rounded-full transition-all"
                                             style="width: {{ min(100, $batch->progress_percentage) }}%"></div>
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] tabular-nums">
                                        <span class="px-2 py-0.5 rounded bg-stone-100 text-stone-700">{{ $batch->total_images }} total</span>
                                        @if(($batch->ready_items_count ?? 0) > 0)
                                            <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 font-medium">{{ $batch->ready_items_count }} ready</span>
                                        @endif
                                        @if(($batch->inserted_items_count ?? 0) > 0)
                                            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-medium">{{ $batch->inserted_items_count }} inserted</span>
                                        @endif
                                        @if(($batch->failed_items_count ?? 0) > 0)
                                            <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-medium">{{ $batch->failed_items_count }} failed</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-stone-500 text-[11px]">
                                    {{ $batch->created_at?->diffForHumans() }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.bulk-import.crop', $batch) }}"
                                           class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md border border-stone-200 text-stone-700 hover:bg-stone-100 text-[11px] font-medium">
                                            <i class="fas fa-crop-simple text-[10px] text-stone-400"></i>
                                            <span>Crop</span>
                                        </a>
                                        <a href="{{ route('admin.bulk-import.preview', $batch) }}"
                                           class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md bg-[#111315] hover:bg-zinc-800 text-white text-[11px] font-medium">
                                            <span>Preview</span>
                                            <i class="fas fa-arrow-right text-[10px] text-[#C5A059]"></i>
                                        </a>
                                        <button type="button"
                                                @click="deleteModal = { open: true, id: {{ $batch->id }}, action: @js(route('admin.bulk-import.destroy', $batch)) }"
                                                class="h-7 px-2 inline-flex items-center rounded-md border border-rose-200 text-rose-600 hover:bg-rose-50 text-[11px]">
                                            <i class="fas fa-trash text-[10px]"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Batch List --}}
            <div class="md:hidden divide-y divide-stone-100">
                @foreach($batches as $batch)
                    <div class="p-4 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-[#111315]">Batch #{{ $batch->id }}</span>
                            <span class="px-2 py-0.5 rounded bg-stone-100 text-stone-700 text-[11px] capitalize">{{ $batch->status }}</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-stone-500">
                            <span>{{ $batch->total_images }} image(s)</span>
                            <span>{{ $batch->created_at?->diffForHumans() }}</span>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <a href="{{ route('admin.bulk-import.crop', $batch) }}"
                               class="flex-1 h-8 inline-flex items-center justify-center rounded-lg border border-stone-200 font-medium text-stone-700">
                                Crop
                            </a>
                            <a href="{{ route('admin.bulk-import.preview', $batch) }}"
                               class="flex-1 h-8 inline-flex items-center justify-center rounded-lg bg-[#111315] text-white font-medium">
                                Preview
                            </a>
                            <button type="button"
                                    @click="deleteModal = { open: true, id: {{ $batch->id }}, action: @js(route('admin.bulk-import.destroy', $batch)) }"
                                    class="h-8 px-3 rounded-lg border border-rose-200 text-rose-600">
                                <i class="fas fa-trash text-[11px]"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="deleteModal.open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F1115]/60 backdrop-blur-[1px]"
         @click.self="deleteModal.open = false">
        <div class="w-full max-w-md bg-white border border-stone-200 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <h3 class="text-sm font-display font-bold text-[#111315]">Delete Import Batch</h3>
                <button type="button" @click="deleteModal.open = false" class="text-stone-400 hover:text-stone-600">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <div class="p-5 text-xs text-stone-600">
                Delete Batch <strong class="font-mono text-[#111315]" x-text="'#' + deleteModal.id"></strong> and its temporary upload files?
                Previously published products remain untouched.
            </div>
            <div class="px-5 py-3.5 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2">
                <button type="button" @click="deleteModal.open = false"
                        class="h-8 px-3 rounded-lg border border-stone-200 bg-white text-xs font-medium text-stone-700">
                    Cancel
                </button>
                <form :action="deleteModal.action" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="h-8 px-3.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium">
                        Delete Batch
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
    const dropzone = document.getElementById('bulk-dropzone');
    const fileInput = document.getElementById('images-input');
    const stagingArea = document.getElementById('staging-area');
    const previewGrid = document.getElementById('preview-grid');
    const stagedCount = document.getElementById('staged-count');
    const stagedSize = document.getElementById('staged-size');
    const clearBtn = document.getElementById('clear-staged-btn');
    const submitBtn = document.getElementById('upload-submit-btn');
    const submitLabel = document.getElementById('upload-submit-label');
    const uploadForm = document.getElementById('bulk-upload-form');

    let dataTransfer = new DataTransfer();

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
        if (e.dataTransfer?.files?.length) {
            appendFiles(e.dataTransfer.files);
        }
    });

    fileInput.addEventListener('change', (e) => {
        if (e.target.files?.length) {
            const incoming = Array.from(e.target.files);
            dataTransfer = new DataTransfer();
            incoming.slice(0, 200).forEach(file => {
                if (file.type.startsWith('image/')) {
                    dataTransfer.items.add(file);
                }
            });
            syncInputAndRender();
        }
    });

    function appendFiles(fileList) {
        for (const file of Array.from(fileList)) {
            if (dataTransfer.files.length >= 200) break;
            if (file.type.startsWith('image/')) {
                dataTransfer.items.add(file);
            }
        }
        syncInputAndRender();
    }

    function removeFileAt(index) {
        const next = new DataTransfer();
        Array.from(dataTransfer.files).forEach((file, i) => {
            if (i !== index) next.items.add(file);
        });
        dataTransfer = next;
        syncInputAndRender();
    }

    clearBtn.addEventListener('click', () => {
        dataTransfer = new DataTransfer();
        syncInputAndRender();
    });

    function syncInputAndRender() {
        fileInput.files = dataTransfer.files;
        const files = Array.from(dataTransfer.files);

        previewGrid.innerHTML = '';

        if (files.length === 0) {
            stagingArea.classList.add('hidden');
            submitBtn.disabled = true;
            return;
        }

        stagingArea.classList.remove('hidden');
        submitBtn.disabled = false;

        let totalBytes = 0;
        files.forEach((file, index) => {
            totalBytes += file.size;

            const card = document.createElement('div');
            card.className = 'relative aspect-square rounded-lg border border-stone-200 bg-stone-100 overflow-hidden group';

            const img = document.createElement('img');
            img.className = 'w-full h-full object-cover';
            img.alt = file.name;
            img.src = URL.createObjectURL(file);
            img.onload = () => URL.revokeObjectURL(img.src);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'absolute top-1 right-1 w-5 h-5 rounded-full bg-[#111315]/80 text-white text-[10px] opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center';
            removeBtn.innerHTML = '<i class="fas fa-times"></i>';
            removeBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                removeFileAt(index);
            });

            card.appendChild(img);
            card.appendChild(removeBtn);
            previewGrid.appendChild(card);
        });

        stagedCount.textContent = `${files.length} image(s)`;
        stagedSize.textContent = `${(totalBytes / (1024 * 1024)).toFixed(2)} MB`;
    }

    uploadForm.addEventListener('submit', () => {
        submitBtn.disabled = true;
        submitLabel.textContent = `Uploading ${fileInput.files.length} image(s)...`;
    });
});
</script>
@endpush
