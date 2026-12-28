@php
    $isEdit = isset($banner);
@endphp

<form action="{{ $isEdit ? route('admin.banners.update', $banner) : route('admin.banners.store') }}"
      method="POST"
      enctype="multipart/form-data"
      class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="p-5 sm:p-6 space-y-6">
        {{-- Identity & Placement --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div class="sm:col-span-2">
                <label for="name" class="block text-xs font-semibold text-[#111315] mb-1.5">
                    Internal Banner Name <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       id="name"
                       name="name"
                       value="{{ old('name', $banner->name ?? '') }}"
                       required
                       placeholder="e.g., Holiday Luxury Skincare Campaign"
                       class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                <p class="text-[11px] text-stone-400 mt-1">Used inside admin to identify the banner slot.</p>
            </div>

            <div>
                <label for="position" class="block text-xs font-semibold text-[#111315] mb-1.5">
                    Storefront Position <span class="text-rose-500">*</span>
                </label>
                <select id="position"
                        name="position"
                        required
                        class="w-full h-10 px-3 rounded-lg border border-stone-200 bg-white text-sm text-[#111315] focus:border-[#C5A059] outline-none">
                    @foreach($positions as $value => $label)
                        <option value="{{ $value }}" {{ old('position', $banner->position ?? 'hero_main') === $value ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="order" class="block text-xs font-semibold text-[#111315] mb-1.5">
                    Display Priority Order
                </label>
                <input type="number"
                       id="order"
                       name="order"
                       min="0"
                       value="{{ old('order', $banner->order ?? 0) }}"
                       class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm tabular-nums text-[#111315] focus:border-[#C5A059] outline-none">
                <p class="text-[11px] text-stone-400 mt-1">Lower numbers display first (0 = highest priority).</p>
            </div>
        </div>

        {{-- Overlay Copy --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-4 border-t border-stone-100">
            <div>
                <label for="title" class="block text-xs font-semibold text-[#111315] mb-1.5">Headline Text</label>
                <input type="text"
                       id="title"
                       name="title"
                       value="{{ old('title', $banner->title ?? '') }}"
                       placeholder="Optional headline overlay"
                       class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] outline-none">
            </div>

            <div>
                <label for="subtitle" class="block text-xs font-semibold text-[#111315] mb-1.5">Subtitle Copy</label>
                <input type="text"
                       id="subtitle"
                       name="subtitle"
                       value="{{ old('subtitle', $banner->subtitle ?? '') }}"
                       placeholder="Optional supporting copy"
                       class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] outline-none">
            </div>
        </div>

        {{-- Image Upload --}}
        <div class="pt-4 border-t border-stone-100 space-y-3">
            <label for="image" class="block text-xs font-semibold text-[#111315]">
                Banner Artwork @if(!$isEdit)<span class="text-rose-500">*</span>@else<span class="text-stone-400 font-normal">(Optional replacement)</span>@endif
            </label>

            @if($isEdit && $banner->image_url)
                <div class="rounded-xl border border-stone-200 bg-stone-50 p-3">
                    <div class="text-[11px] font-medium text-stone-500 mb-2">Current Live Artwork</div>
                    <img src="{{ $banner->image_url }}" alt="{{ $banner->name }}" class="max-h-48 w-full object-cover rounded-lg">
                </div>
            @endif

            <div id="banner-dropzone"
                 class="border-2 border-dashed border-stone-300 hover:border-[#C5A059] rounded-xl p-6 text-center cursor-pointer transition-colors bg-[#F7F7F5]/60">
                <input id="image"
                       name="image"
                       type="file"
                       accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                       {{ $isEdit ? '' : 'required' }}
                       class="sr-only">
                <div class="w-10 h-10 rounded-xl bg-[#111315] text-[#C5A059] flex items-center justify-center mx-auto mb-2.5">
                    <i class="fas fa-image"></i>
                </div>
                <p class="text-xs font-semibold text-[#111315]">
                    Drop image here, or <span class="text-[#9A7838] underline">choose from device</span>
                </p>
                <p class="text-[11px] text-stone-500 mt-1">JPG, PNG, or WebP up to 30MB (1920×600px recommended for Hero sliders)</p>
            </div>

            <div id="banner-new-preview" class="hidden rounded-xl border border-[#C5A059]/40 bg-[#C5A059]/5 p-3">
                <div class="flex items-center justify-between text-[11px] font-semibold text-[#8A682B] mb-2">
                    <span id="banner-preview-label">Selected Image Preview</span>
                    <button type="button" id="banner-clear-image" class="text-rose-600 hover:underline">Clear</button>
                </div>
                <img id="banner-preview-img" src="" alt="Banner preview" class="max-h-52 w-full object-cover rounded-lg">
            </div>
        </div>

        {{-- Destination Link --}}
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 pt-4 border-t border-stone-100">
            <div class="sm:col-span-6">
                <label for="link" class="block text-xs font-semibold text-[#111315] mb-1.5">Destination URL or Path</label>
                <input type="text"
                       id="link"
                       name="link"
                       value="{{ old('link', $banner->link ?? '') }}"
                       placeholder="https://... or /category/skincare"
                       class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] outline-none">
            </div>
            <div class="sm:col-span-3">
                <label for="link_text" class="block text-xs font-semibold text-[#111315] mb-1.5">Button CTA</label>
                <input type="text"
                       id="link_text"
                       name="link_text"
                       maxlength="50"
                       value="{{ old('link_text', $banner->link_text ?? '') }}"
                       placeholder="Shop Collection"
                       class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] outline-none">
            </div>
            <div class="sm:col-span-3">
                <label for="target" class="block text-xs font-semibold text-[#111315] mb-1.5">Open Link In</label>
                <select id="target"
                        name="target"
                        class="w-full h-10 px-3 rounded-lg border border-stone-200 bg-white text-sm text-[#111315] focus:border-[#C5A059] outline-none">
                    <option value="_self" {{ old('target', $banner->target ?? '_self') === '_self' ? 'selected' : '' }}>Same Tab</option>
                    <option value="_blank" {{ old('target', $banner->target ?? '_self') === '_blank' ? 'selected' : '' }}>New Tab</option>
                </select>
            </div>
        </div>

        {{-- Schedule & Visibility --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-4 border-t border-stone-100">
            <div>
                <label for="start_date" class="block text-xs font-semibold text-[#111315] mb-1.5">Start Date &amp; Time</label>
                <input type="datetime-local"
                       id="start_date"
                       name="start_date"
                       value="{{ old('start_date', $isEdit && $banner->start_date ? $banner->start_date->format('Y-m-d\TH:i') : '') }}"
                       class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] outline-none">
            </div>
            <div>
                <label for="end_date" class="block text-xs font-semibold text-[#111315] mb-1.5">End Date &amp; Time</label>
                <input type="datetime-local"
                       id="end_date"
                       name="end_date"
                       value="{{ old('end_date', $isEdit && $banner->end_date ? $banner->end_date->format('Y-m-d\TH:i') : '') }}"
                       class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] outline-none">
            </div>
        </div>

        <div class="flex items-center justify-between gap-4 p-4 rounded-xl border border-stone-200 bg-stone-50/70">
            <div>
                <div class="text-xs font-semibold text-[#111315]">Publish Banner Immediately</div>
                <p class="text-[11px] text-stone-500">Shown on the storefront whenever active and within any configured schedule.</p>
            </div>
            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                <input type="checkbox"
                       name="is_active"
                       value="1"
                       {{ old('is_active', $banner->is_active ?? true) ? 'checked' : '' }}
                       class="sr-only peer">
                <div class="w-11 h-6 bg-stone-300 rounded-full peer peer-checked:bg-[#111315] after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
            </label>
        </div>
    </div>

    <div class="px-5 sm:px-6 py-4 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2.5">
        <a href="{{ route('admin.banners.index') }}"
           class="h-9 px-4 inline-flex items-center rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
            Cancel
        </a>
        <button type="submit"
                class="h-9 px-5 inline-flex items-center gap-1.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
            <i class="fas fa-check text-[11px] text-[#C5A059]"></i>
            <span>{{ $isEdit ? 'Save Changes' : 'Publish Banner' }}</span>
        </button>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const dropzone = document.getElementById('banner-dropzone');
    const fileInput = document.getElementById('image');
    const previewBox = document.getElementById('banner-new-preview');
    const previewImg = document.getElementById('banner-preview-img');
    const previewLabel = document.getElementById('banner-preview-label');
    const clearBtn = document.getElementById('banner-clear-image');

    dropzone?.addEventListener('click', () => fileInput.click());

    ['dragenter', 'dragover'].forEach(evt => {
        dropzone?.addEventListener(evt, (e) => {
            e.preventDefault();
            dropzone.classList.add('border-[#C5A059]', 'bg-[#C5A059]/10');
        });
    });

    ['dragleave', 'drop'].forEach(evt => {
        dropzone?.addEventListener(evt, (e) => {
            e.preventDefault();
            dropzone.classList.remove('border-[#C5A059]', 'bg-[#C5A059]/10');
        });
    });

    dropzone?.addEventListener('drop', (e) => {
        const file = e.dataTransfer?.files?.[0];
        if (file && file.type.startsWith('image/')) {
            const dt = new DataTransfer();
            dt.items.add(file);
            fileInput.files = dt.files;
            showPreview(file);
        }
    });

    fileInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (file) showPreview(file);
    });

    clearBtn?.addEventListener('click', () => {
        fileInput.value = '';
        previewBox.classList.add('hidden');
        previewImg.src = '';
    });

    function showPreview(file) {
        const reader = new FileReader();
        reader.onload = (ev) => {
            previewImg.src = ev.target.result;
            previewLabel.textContent = `Preview: ${file.name}`;
            previewBox.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }
});
</script>
@endpush
