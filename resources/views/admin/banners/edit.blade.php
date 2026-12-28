@extends('layouts.dashboard')

@section('title', 'Edit Banner — ' . $banner->name)

@section('content')
<div x-data="{ showDelete: false }" @keydown.window.escape="showDelete = false" class="max-w-5xl mx-auto space-y-6 pb-8">

    {{-- Top Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <a href="{{ route('admin.banners.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-[#111315] transition-colors mb-1">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Back to Banners</span>
            </a>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">{{ $banner->name }}</h1>
                <span class="px-2 py-0.5 rounded bg-stone-100 text-stone-600 font-mono text-[11px]">#{{ $banner->id }}</span>
            </div>
        </div>

        <form action="{{ route('admin.banners.toggle', $banner) }}" method="POST">
            @csrf
            <button type="submit"
                    class="h-9 px-3.5 inline-flex items-center gap-1.5 rounded-lg border text-xs font-medium transition-colors {{ $banner->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-stone-200 bg-white text-stone-700 hover:bg-stone-50' }}">
                <i class="fas {{ $banner->is_active ? 'fa-pause' : 'fa-play' }} text-[10px]"></i>
                <span>{{ $banner->is_active ? 'Pause Banner' : 'Activate Banner' }}</span>
            </button>
        </form>
    </div>

    {{-- Errors --}}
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

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8">
            @include('admin.banners._form', ['banner' => $banner])
        </div>

        <div class="lg:col-span-4 space-y-4">
            <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Banner Snapshot</h2>
                <dl class="space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <dt class="text-stone-500">Placement</dt>
                        <dd class="font-semibold text-[#111315]">{{ $banner->position_name }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-stone-500">Live Status</dt>
                        <dd>
                            @if(!$banner->is_active)
                                <span class="px-2 py-0.5 rounded bg-stone-100 text-stone-700 text-[11px] font-medium">Paused</span>
                            @elseif($banner->isCurrentlyValid())
                                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[11px] font-semibold">Live</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 text-[11px] font-semibold">Scheduled / Ended</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-stone-500">Sort Order</dt>
                        <dd class="font-mono text-[#111315] tabular-nums">#{{ $banner->order }}</dd>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-stone-100">
                        <dt class="text-stone-500">Updated</dt>
                        <dd class="text-stone-700">{{ $banner->updated_at?->diffForHumans() ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white border border-rose-200/80 rounded-xl p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-rose-700">Danger Zone</h2>
                <p class="text-[11px] text-stone-600">Deleting permanently removes this banner and its stored artwork.</p>
                <button type="button"
                        @click="showDelete = true"
                        class="w-full h-9 inline-flex items-center justify-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition-colors">
                    <i class="fas fa-trash text-[11px]"></i>
                    <span>Delete Banner</span>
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
                <h3 class="text-sm font-display font-bold text-[#111315]">Delete Banner</h3>
                <button type="button" @click="showDelete = false" class="text-stone-400 hover:text-stone-600">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <div class="p-5 text-xs text-stone-600">
                Permanently delete <strong class="text-[#111315]">{{ $banner->name }}</strong> and its stored artwork?
            </div>
            <div class="px-5 py-3.5 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2">
                <button type="button" @click="showDelete = false"
                        class="h-8 px-3 rounded-lg border border-stone-200 bg-white text-xs font-medium text-stone-700">
                    Cancel
                </button>
                <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="h-8 px-3.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium">
                        Delete Banner
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
