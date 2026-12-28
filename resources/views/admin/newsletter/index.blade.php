@extends('layouts.dashboard')

@section('title', 'Newsletter & Subscribers')

@section('content')
<div x-data="newsletterIndex({{ $subscribers->pluck('id')->toJson() }})"
     @keydown.window.escape="deleteModal.open = false; addModalOpen = false"
     class="space-y-6 pb-8">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Newsletter &amp; Subscribers</h1>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                    {{ number_format($subscribers->total()) }} matching
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">Grow your subscriber audience, export contacts, and broadcast campaigns.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.newsletter.export', request()->query()) }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-download text-[11px] text-stone-400"></i>
                <span>Export CSV</span>
            </a>
            <button type="button"
                    @click="addModalOpen = true"
                    class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-user-plus text-[11px] text-stone-400"></i>
                <span>Add Subscriber</span>
            </button>
            <a href="{{ route('admin.newsletter.create') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-paper-plane text-[11px] text-[#C5A059]"></i>
                <span>Compose Campaign</span>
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
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Subscribers</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['total']) }}</div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Joined Last 7 Days</div>
            <div class="mt-1.5 text-xl font-display font-bold text-emerald-700 tabular-nums">{{ number_format($stats['this_week']) }}</div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">This Month</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#9A7838] tabular-nums">{{ number_format($stats['this_month']) }}</div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Unique Domains</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['domains']) }}</div>
        </div>
    </div>

    {{-- Search & Sort --}}
    <form method="GET" action="{{ route('admin.newsletter.index') }}"
          class="bg-white border border-stone-200/90 rounded-xl p-4">
        <div class="flex flex-col sm:flex-row gap-3 items-center">
            <div class="flex-1 w-full relative">
                <i class="fas fa-search text-xs text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Search subscriber email or numeric ID..."
                       class="w-full h-9 pl-9 pr-3 rounded-lg border border-stone-200 text-xs text-[#111315] placeholder:text-stone-400 focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
            </div>

            <div class="w-full sm:w-auto flex items-center gap-2">
                <select name="sort"
                        onchange="this.form.submit()"
                        class="flex-1 sm:w-44 h-9 px-3 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] outline-none">
                    <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Newest Joined</option>
                    <option value="oldest" {{ $sort === 'oldest' ? 'selected' : '' }}>Oldest First</option>
                    <option value="email_asc" {{ $sort === 'email_asc' ? 'selected' : '' }}>Email A → Z</option>
                    <option value="email_desc" {{ $sort === 'email_desc' ? 'selected' : '' }}>Email Z → A</option>
                </select>

                <button type="submit"
                        class="h-9 px-4 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors shrink-0">
                    Filter
                </button>

                @if($search !== '' || $sort !== 'latest')
                    <a href="{{ route('admin.newsletter.index') }}"
                       class="h-9 px-3 inline-flex items-center justify-center rounded-lg border border-stone-200 hover:bg-stone-50 text-xs text-stone-600 shrink-0"
                       title="Reset filters">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- Bulk Action Bar --}}
    <div x-show="selectedIds.length > 0"
         x-cloak
         x-transition
         class="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#111315] text-white px-4 py-3 shadow-lg">
        <div class="flex items-center gap-3 text-xs">
            <span class="inline-flex items-center justify-center min-w-6 h-6 px-1.5 rounded-md bg-[#C5A059] text-[#111315] font-bold tabular-nums"
                  x-text="selectedIds.length"></span>
            <span>subscriber(s) selected</span>
            <button type="button" @click="selectedIds = []" class="text-stone-400 hover:text-white underline text-[11px]">Clear</button>
        </div>

        <form method="POST" action="{{ route('admin.newsletter.bulk') }}"
              onsubmit="return confirm('Remove all selected subscribers from the newsletter list?');">
            @csrf
            <input type="hidden" name="action" value="delete">
            <template x-for="id in selectedIds" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
            <button type="submit"
                    class="h-8 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium transition-colors">
                <i class="fas fa-trash text-[10px] mr-1"></i>
                Remove Selected
            </button>
        </form>
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block bg-white border border-stone-200/90 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-stone-200 bg-[#F7F7F5]/80 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                        <th class="py-3 pl-4 pr-2 w-10">
                            <input type="checkbox"
                                   :checked="allSelected()"
                                   @change="toggleAll($event.target.checked)"
                                   class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                        </th>
                        <th class="py-3 px-3 w-12">#</th>
                        <th class="py-3 px-3">Subscriber Email</th>
                        <th class="py-3 px-3">Provider</th>
                        <th class="py-3 px-3">Joined</th>
                        <th class="py-3 pl-3 pr-4 text-right w-28">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 text-xs">
                    @forelse($subscribers as $sub)
                        @php
                            $domain = strtolower((string) str($sub->email)->after('@'));
                        @endphp
                        <tr class="hover:bg-stone-50/70 transition-colors"
                            :class="selectedIds.includes({{ $sub->id }}) ? 'bg-[#C5A059]/5' : ''">
                            <td class="py-3 pl-4 pr-2">
                                <input type="checkbox"
                                       value="{{ $sub->id }}"
                                       :checked="selectedIds.includes({{ $sub->id }})"
                                       @change="toggleOne({{ $sub->id }})"
                                       class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                            </td>
                            <td class="py-3 px-3 text-stone-400 font-mono text-[11px] tabular-nums">
                                {{ $rowStart + $loop->iteration }}
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-[#111315]">{{ $sub->email }}</span>
                                    <span class="font-mono text-[10px] text-stone-400">#{{ $sub->id }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded bg-stone-100 text-stone-600 font-mono text-[11px]">
                                    {{ $domain ?: '—' }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-stone-600 tabular-nums">
                                <div>{{ $sub->created_at?->format('M d, Y · H:i') ?? '—' }}</div>
                                <div class="text-[11px] text-stone-400">{{ $sub->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="py-3 pl-3 pr-4 text-right">
                                <button type="button"
                                        @click="deleteModal = { open: true, email: @js($sub->email), action: @js(route('admin.newsletter.destroy', $sub->id)) }"
                                        class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md border border-rose-200 text-rose-600 hover:bg-rose-50 text-[11px] font-medium transition-colors">
                                    <i class="fas fa-trash text-[10px]"></i>
                                    <span>Remove</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center">
                                <div class="w-10 h-10 rounded-full bg-stone-100 text-stone-400 flex items-center justify-center mx-auto mb-2.5">
                                    <i class="fas fa-envelope text-sm"></i>
                                </div>
                                <p class="text-sm font-medium text-[#111315]">No subscribers found</p>
                                <p class="text-xs text-stone-500 mt-0.5">Add a subscriber manually or collect sign-ups via storefront footer.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Cards --}}
    <div class="md:hidden space-y-3">
        @forelse($subscribers as $sub)
            <div class="bg-white border border-stone-200/90 rounded-xl p-4 flex items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2.5 min-w-0">
                    <input type="checkbox"
                           value="{{ $sub->id }}"
                           :checked="selectedIds.includes({{ $sub->id }})"
                           @change="toggleOne({{ $sub->id }})"
                           class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                    <div class="min-w-0">
                        <div class="font-medium text-[#111315] truncate">{{ $sub->email }}</div>
                        <div class="text-[11px] text-stone-400">{{ $sub->created_at?->format('M d, Y H:i') }}</div>
                    </div>
                </div>
                <button type="button"
                        @click="deleteModal = { open: true, email: @js($sub->email), action: @js(route('admin.newsletter.destroy', $sub->id)) }"
                        class="h-8 px-2.5 rounded-lg border border-rose-200 text-rose-600 shrink-0">
                    <i class="fas fa-trash text-[11px]"></i>
                </button>
            </div>
        @empty
            <div class="bg-white border border-stone-200/90 rounded-xl p-8 text-center text-xs text-stone-500">
                No subscribers yet.
            </div>
        @endforelse
    </div>

    @if($subscribers->hasPages())
        <div class="bg-white border border-stone-200/90 rounded-xl px-4 py-3">
            {{ $subscribers->links() }}
        </div>
    @endif

    {{-- Add Subscriber Modal --}}
    <div x-show="addModalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F1115]/60 backdrop-blur-[1px]"
         @click.self="addModalOpen = false">
        <div class="w-full max-w-md bg-white border border-stone-200 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <h3 class="text-sm font-display font-bold text-[#111315]">Add Newsletter Subscriber</h3>
                <button type="button" @click="addModalOpen = false" class="text-stone-400 hover:text-stone-600">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form action="{{ route('admin.newsletter.store') }}" method="POST">
                @csrf
                <div class="p-5 space-y-3">
                    <label for="add-sub-email" class="block text-xs font-semibold text-[#111315]">Email Address <span class="text-rose-500">*</span></label>
                    <input id="add-sub-email"
                           type="email"
                           name="email"
                           required
                           placeholder="customer@example.com"
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                </div>
                <div class="px-5 py-3.5 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2">
                    <button type="button" @click="addModalOpen = false"
                            class="h-8 px-3 rounded-lg border border-stone-200 bg-white text-xs font-medium text-stone-700">
                        Cancel
                    </button>
                    <button type="submit"
                            class="h-8 px-4 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium">
                        Add Subscriber
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Subscriber Modal --}}
    <div x-show="deleteModal.open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F1115]/60 backdrop-blur-[1px]"
         @click.self="deleteModal.open = false">
        <div class="w-full max-w-md bg-white border border-stone-200 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <h3 class="text-sm font-display font-bold text-[#111315]">Remove Subscriber</h3>
                <button type="button" @click="deleteModal.open = false" class="text-stone-400 hover:text-stone-600">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <div class="p-5 text-xs text-stone-600">
                Remove <strong class="text-[#111315]" x-text="deleteModal.email"></strong> from the newsletter audience?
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
                        Remove
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function newsletterIndex(pageIds) {
    return {
        pageIds: pageIds || [],
        selectedIds: [],
        addModalOpen: false,
        deleteModal: { open: false, email: '', action: '' },
        allSelected() {
            return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
        },
        toggleAll(checked) {
            if (checked) {
                const set = new Set([...this.selectedIds, ...this.pageIds]);
                this.selectedIds = Array.from(set);
            } else {
                this.selectedIds = this.selectedIds.filter(id => !this.pageIds.includes(id));
            }
        },
        toggleOne(id) {
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter(i => i !== id);
            } else {
                this.selectedIds.push(id);
            }
        },
    };
}
</script>
@endpush
