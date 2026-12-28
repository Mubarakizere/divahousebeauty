@extends('layouts.dashboard')

@section('title', 'Crop Batch #' . $batch->id)

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
<style>
    .cropper-view-box,
    .cropper-face {
        outline-color: #C5A059;
    }
    .cropper-line,
    .cropper-point {
        background-color: #C5A059;
    }
    .cropper-dashed {
        border-color: rgba(197, 160, 89, 0.55);
    }
</style>
@endpush

@section('content')
<div class="space-y-5 pb-8">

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
                    Crop Studio — Batch #{{ $batch->id }}
                </h1>
                <span id="crop-counter-badge"
                      class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                    {{ $items->where('status', 'cropped')->count() }} / {{ $totalItems ?? $items->count() }} cropped
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($items->where('status', 'uploaded')->count() > 0)
                <form action="{{ route('admin.bulk-import.crop.auto') }}" method="POST"
                      onsubmit="return confirm('Auto-optimize and queue all remaining uncropped images for OCR without manual cropping?');">
                    @csrf
                    <input type="hidden" name="batch_id" value="{{ $batch->id }}">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                        <i class="fas fa-bolt text-[11px] text-[#C5A059]"></i>
                        <span>Auto-Crop Remaining</span>
                    </button>
                </form>
            @endif

            <a href="{{ route('admin.bulk-import.preview', $batch) }}"
               class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <span>Go to Preview &amp; Publish</span>
                <i class="fas fa-arrow-right text-[11px] text-[#C5A059]"></i>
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

    @if($items->isEmpty())
        <div class="bg-white border border-stone-200/90 rounded-xl p-10 text-center space-y-3">
            <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto">
                <i class="fas fa-check text-lg"></i>
            </div>
            <h2 class="text-base font-display font-bold text-[#111315]">All items in this batch have already been queued or processed</h2>
            <p class="text-xs text-stone-500">Continue to the preview table to inspect OCR results and insert products.</p>
            <div>
                <a href="{{ route('admin.bulk-import.preview', $batch) }}"
                   class="inline-flex items-center gap-2 h-9 px-5 rounded-lg bg-[#111315] text-white text-xs font-medium">
                    <span>Open Batch Preview</span>
                    <i class="fas fa-arrow-right text-[11px] text-[#C5A059]"></i>
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

            {{-- Left Sidebar Queue --}}
            <div class="lg:col-span-3 bg-white border border-stone-200/90 rounded-xl overflow-hidden">
                <div class="px-4 py-3 border-b border-stone-100 flex items-center justify-between">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Batch Queue ({{ $items->count() }})</h2>
                    <span class="text-[11px] text-stone-400">Click to crop</span>
                </div>

                <div id="crop-queue-list" class="divide-y divide-stone-100 max-h-[68vh] overflow-y-auto">
                    @foreach($items as $index => $item)
                        <button type="button"
                                data-item-id="{{ $item->id }}"
                                data-image-url="{{ asset('storage/' . $item->temp_image_path) }}"
                                data-filename="{{ $item->original_filename }}"
                                data-status="{{ $item->status }}"
                                onclick="window.cropStudio?.selectItem({{ $item->id }})"
                                class="queue-item-btn w-full p-3 flex items-center gap-3 text-left hover:bg-stone-50 transition-colors">
                            <img src="{{ asset('storage/' . $item->temp_image_path) }}"
                                 alt="{{ $item->original_filename }}"
                                 class="w-12 h-12 rounded-lg object-cover border border-stone-200 shrink-0 bg-stone-100">
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-medium text-[#111315] truncate">{{ $item->original_filename }}</div>
                                <div class="mt-1 flex items-center gap-1.5">
                                    <span class="status-pill px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $item->status === 'cropped' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                        {{ $item->status === 'cropped' ? 'Cropped' : 'Pending' }}
                                    </span>
                                    <span class="text-[10px] font-mono text-stone-400">#{{ $index + 1 }}</span>
                                </div>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Main Cropper Stage --}}
            <div class="lg:col-span-9 bg-white border border-stone-200/90 rounded-xl overflow-hidden">
                {{-- Controls Bar --}}
                <div class="px-4 py-3 border-b border-stone-200/80 flex flex-wrap items-center justify-between gap-3 bg-[#F7F7F5]/60">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="px-2 py-0.5 rounded bg-[#111315] text-[#C5A059] text-[10px] font-mono font-semibold" id="active-item-index">#1</span>
                        <span class="text-xs font-semibold text-[#111315] truncate max-w-[220px]" id="active-filename">—</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] text-stone-500 mr-1">Aspect:</span>
                        <button type="button" data-ratio="NaN" onclick="window.cropStudio?.setAspectRatio(NaN, this)"
                                class="ratio-btn h-7 px-2.5 rounded-md border border-stone-200 bg-[#111315] text-white text-[11px] font-medium">
                            Free
                        </button>
                        <button type="button" data-ratio="1" onclick="window.cropStudio?.setAspectRatio(1, this)"
                                class="ratio-btn h-7 px-2.5 rounded-md border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 text-[11px] font-medium">
                            1:1
                        </button>
                        <button type="button" data-ratio="0.75" onclick="window.cropStudio?.setAspectRatio(3/4, this)"
                                class="ratio-btn h-7 px-2.5 rounded-md border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 text-[11px] font-medium">
                            3:4
                        </button>
                        <button type="button" data-ratio="1.333" onclick="window.cropStudio?.setAspectRatio(4/3, this)"
                                class="ratio-btn h-7 px-2.5 rounded-md border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 text-[11px] font-medium">
                            4:3
                        </button>

                        <span class="h-4 w-px bg-stone-200 mx-1"></span>

                        <button type="button" onclick="window.cropStudio?.rotate(-90)" title="Rotate left 90°"
                                class="w-7 h-7 inline-flex items-center justify-center rounded-md border border-stone-200 bg-white hover:bg-stone-50 text-stone-700 text-xs">
                            <i class="fas fa-rotate-left text-[11px]"></i>
                        </button>
                        <button type="button" onclick="window.cropStudio?.rotate(90)" title="Rotate right 90°"
                                class="w-7 h-7 inline-flex items-center justify-center rounded-md border border-stone-200 bg-white hover:bg-stone-50 text-stone-700 text-xs">
                            <i class="fas fa-rotate-right text-[11px]"></i>
                        </button>
                        <button type="button" onclick="window.cropStudio?.reset()" title="Reset crop box"
                                class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md border border-stone-200 bg-white hover:bg-stone-50 text-stone-700 text-[11px] font-medium">
                            <i class="fas fa-arrows-rotate text-[10px]"></i>
                            <span>Reset</span>
                        </button>
                    </div>
                </div>

                {{-- Canvas Container --}}
                <div class="relative bg-[#0F1115] min-h-[420px] h-[60vh] flex items-center justify-center overflow-hidden p-4">
                    <div id="cropperPlaceholder" class="text-center text-stone-400 space-y-2">
                        <i class="fas fa-crop-simple text-3xl text-[#C5A059]/70"></i>
                        <p class="text-xs">Select an image from the queue to begin cropping</p>
                    </div>
                    <div id="cropperContainer" class="hidden w-full h-full">
                        <img id="cropImage" src="" alt="Crop workspace" class="block max-w-full max-h-full">
                    </div>
                </div>

                {{-- Feedback + Save Bar --}}
                <div class="px-4 py-3.5 bg-[#F7F7F5] border-t border-stone-200/80 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="window.cropStudio?.prev()"
                                class="h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700">
                            <i class="fas fa-chevron-left text-[10px] mr-1"></i>Prev
                        </button>
                        <button type="button" onclick="window.cropStudio?.next()"
                                class="h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700">
                            Next<i class="fas fa-chevron-right text-[10px] ml-1"></i>
                        </button>
                        <span class="hidden sm:inline text-[11px] text-stone-400 ml-2">
                            Shortcut: <kbd class="px-1.5 py-0.5 rounded bg-white border border-stone-200 font-mono text-[10px]">Ctrl + Enter</kbd> to save &amp; advance
                        </span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span id="crop-feedback" class="text-xs font-medium"></span>
                        <button type="button"
                                id="save-crop-btn"
                                onclick="window.cropStudio?.saveCrop()"
                                class="h-9 px-5 inline-flex items-center gap-2 rounded-lg bg-[#111315] hover:bg-zinc-800 disabled:bg-stone-400 text-white text-xs font-medium transition-colors">
                            <i class="fas fa-crop-simple text-[11px] text-[#C5A059]"></i>
                            <span id="save-crop-label">Save Crop &amp; Queue OCR</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const queueButtons = Array.from(document.querySelectorAll('.queue-item-btn'));
    if (queueButtons.length === 0) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const saveUrl = @json(route('admin.bulk-import.crop.save'));
    const totalBatchItems = {{ (int) ($totalItems ?? $items->count()) }};

    const els = {
        placeholder: document.getElementById('cropperPlaceholder'),
        container: document.getElementById('cropperContainer'),
        image: document.getElementById('cropImage'),
        activeIndex: document.getElementById('active-item-index'),
        activeFilename: document.getElementById('active-filename'),
        counterBadge: document.getElementById('crop-counter-badge'),
        saveBtn: document.getElementById('save-crop-btn'),
        saveLabel: document.getElementById('save-crop-label'),
        feedback: document.getElementById('crop-feedback'),
    };

    let cropper = null;
    let currentItemId = null;
    let currentAspectRatio = NaN;
    let isSaving = false;

    function destroyCropper() {
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
    }

    function updateCounter() {
        const croppedCount = queueButtons.filter(b => b.dataset.status === 'cropped').length;
        els.counterBadge.textContent = `${croppedCount} / ${totalBatchItems} cropped`;
    }

    function selectItem(itemId) {
        const index = queueButtons.findIndex(b => Number(b.dataset.itemId) === Number(itemId));
        if (index === -1) return;

        const btn = queueButtons[index];
        currentItemId = Number(itemId);

        queueButtons.forEach(b => b.classList.remove('bg-[#C5A059]/10', 'border-l-2', 'border-[#C5A059]'));
        btn.classList.add('bg-[#C5A059]/10', 'border-l-2', 'border-[#C5A059]');

        els.activeIndex.textContent = `#${index + 1}`;
        els.activeFilename.textContent = btn.dataset.filename || 'Image';
        els.feedback.textContent = '';

        destroyCropper();
        els.placeholder.classList.add('hidden');
        els.container.classList.remove('hidden');

        els.image.onload = () => {
            destroyCropper();
            cropper = new Cropper(els.image, {
                viewMode: 1,
                dragMode: 'move',
                aspectRatio: currentAspectRatio,
                autoCropArea: 0.9,
                restore: false,
                guides: true,
                center: true,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
            });
        };
        els.image.src = btn.dataset.imageUrl;
    }

    function setAspectRatio(ratio, buttonEl) {
        currentAspectRatio = ratio;
        document.querySelectorAll('.ratio-btn').forEach(btn => {
            btn.classList.remove('bg-[#111315]', 'text-white');
            btn.classList.add('bg-white', 'text-stone-700');
        });
        if (buttonEl) {
            buttonEl.classList.remove('bg-white', 'text-stone-700');
            buttonEl.classList.add('bg-[#111315]', 'text-white');
        }
        if (cropper) {
            cropper.setAspectRatio(ratio);
        }
    }

    async function saveCrop() {
        if (!cropper || !currentItemId || isSaving) return;

        isSaving = true;
        els.saveBtn.disabled = true;
        els.saveLabel.textContent = 'Saving & Queuing...';
        els.feedback.textContent = '';

        try {
            const canvas = cropper.getCroppedCanvas({
                maxWidth: 1600,
                maxHeight: 1600,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
            });

            if (!canvas) throw new Error('Unable to read cropped canvas.');

            let dataUrl = canvas.toDataURL('image/webp', 0.9);
            if (!dataUrl.startsWith('data:image/webp')) {
                dataUrl = canvas.toDataURL('image/jpeg', 0.92);
            }

            const res = await fetch(saveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    item_id: currentItemId,
                    crop_data: dataUrl,
                }),
            });

            const json = await res.json();
            if (!res.ok || !json.success) {
                throw new Error(json.message || 'Save failed');
            }

            const activeBtn = queueButtons.find(b => Number(b.dataset.itemId) === Number(currentItemId));
            if (activeBtn) {
                activeBtn.dataset.status = 'cropped';
                const pill = activeBtn.querySelector('.status-pill');
                if (pill) {
                    pill.className = 'status-pill px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700';
                    pill.textContent = 'Cropped';
                }
            }
            updateCounter();

            els.feedback.className = 'text-xs font-medium text-emerald-700';
            els.feedback.textContent = 'Saved & OCR queued';

            // Advance to next pending item cleanly
            const nextPending = queueButtons.find(b => b.dataset.status !== 'cropped');
            if (nextPending) {
                selectItem(nextPending.dataset.itemId);
            }
        } catch (err) {
            els.feedback.className = 'text-xs font-medium text-rose-600';
            els.feedback.textContent = err.message || 'Error saving crop';
        } finally {
            isSaving = false;
            els.saveBtn.disabled = false;
            els.saveLabel.textContent = 'Save Crop & Queue OCR';
        }
    }

    function prev() {
        const idx = queueButtons.findIndex(b => Number(b.dataset.itemId) === Number(currentItemId));
        if (idx > 0) selectItem(queueButtons[idx - 1].dataset.itemId);
    }

    function next() {
        const idx = queueButtons.findIndex(b => Number(b.dataset.itemId) === Number(currentItemId));
        if (idx !== -1 && idx < queueButtons.length - 1) {
            selectItem(queueButtons[idx + 1].dataset.itemId);
        }
    }

    window.cropStudio = {
        selectItem,
        setAspectRatio,
        rotate: (deg) => cropper && cropper.rotate(deg),
        reset: () => cropper && cropper.reset(),
        saveCrop,
        prev,
        next,
    };

    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey && e.key === 'Enter') {
            e.preventDefault();
            saveCrop();
        }
    });

    const firstPending = queueButtons.find(b => b.dataset.status !== 'cropped') || queueButtons[0];
    if (firstPending) {
        selectItem(firstPending.dataset.itemId);
    }
});
</script>
@endpush
