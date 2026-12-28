@extends('layouts.dashboard')

@section('title', 'Product Reviews')

@section('content')
<div x-data="reviewsIndex({{ $reviews->pluck('id')->toJson() }})" class="space-y-6 pb-8">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Reviews &amp; Moderation</h1>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                    {{ number_format($reviews->total()) }} matching
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">Moderate customer product feedback, monitor verified purchases, and track store sentiment.</p>
        </div>

        <div class="flex items-center gap-2">
            @if($stats['pending'] > 0)
                <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}"
                   class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#C5A059] hover:bg-[#A98643] text-[#111315] text-xs font-semibold transition-colors">
                    <i class="fas fa-clock text-[11px]"></i>
                    <span>Review Queue ({{ $stats['pending'] }})</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success') || session('message'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">
            <div class="flex items-center gap-2"><i class="fas fa-circle-check text-emerald-600"></i><span>{{ session('success') ?? session('message') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800"><i class="fas fa-times"></i></button>
        </div>
    @endif

    {{-- KPI & Rating Distribution Strip --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <div class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-4 gap-3.5">
            <div class="bg-white border border-stone-200/90 rounded-xl p-4">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Reviews</div>
                <div class="mt-1.5 text-2xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['total']) }}</div>
                <div class="text-[10px] text-stone-400 mt-0.5 tabular-nums">{{ $stats['verified'] }} verified</div>
            </div>

            <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="bg-white border border-stone-200/90 hover:border-amber-300 rounded-xl p-4 transition-colors">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Pending</div>
                <div class="mt-1.5 text-2xl font-display font-bold text-amber-600 tabular-nums">{{ number_format($stats['pending']) }}</div>
                <div class="text-[10px] text-stone-400 mt-0.5">needs review →</div>
            </a>

            <a href="{{ route('admin.reviews.index', ['status' => 'approved']) }}" class="bg-white border border-stone-200/90 hover:border-emerald-300 rounded-xl p-4 transition-colors">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Approved</div>
                <div class="mt-1.5 text-2xl font-display font-bold text-emerald-700 tabular-nums">{{ number_format($stats['approved']) }}</div>
                <div class="text-[10px] text-stone-400 mt-0.5">published</div>
            </a>

            <a href="{{ route('admin.reviews.index', ['status' => 'rejected']) }}" class="bg-white border border-stone-200/90 hover:border-rose-300 rounded-xl p-4 transition-colors">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Rejected</div>
                <div class="mt-1.5 text-2xl font-display font-bold text-rose-600 tabular-nums">{{ number_format($stats['rejected']) }}</div>
                <div class="text-[10px] text-stone-400 mt-0.5">hidden</div>
            </a>
        </div>

        {{-- Star Breakdown Card --}}
        <div class="lg:col-span-5 bg-white border border-stone-200/90 rounded-xl p-4 flex items-center gap-4">
            <div class="text-center px-4 py-2.5 rounded-xl bg-stone-50 border border-stone-200/70 shrink-0">
                <div class="text-2xl font-display font-bold text-[#111315] tabular-nums">{{ $stats['avg_rating'] }}</div>
                <div class="text-[11px] text-[#C5A059] font-semibold"><i class="fas fa-star"></i> / 5.0</div>
                <div class="text-[10px] text-stone-400 mt-0.5">Avg Score</div>
            </div>
            <div class="flex-1 space-y-1">
                @foreach($stats['breakdown'] as $star => $row)
                    <a href="{{ route('admin.reviews.index', array_merge(request()->except('page'), ['rating' => $star])) }}"
                       class="flex items-center gap-2 text-[11px] group">
                        <span class="w-6 text-stone-600 font-medium tabular-nums group-hover:text-[#111315]">{{ $star }}★</span>
                        <div class="flex-1 h-1.5 bg-stone-100 rounded-full overflow-hidden">
                            <div class="h-full bg-[#C5A059] rounded-full" style="width: {{ $row['pct'] }}%"></div>
                        </div>
                        <span class="w-7 text-right text-stone-500 tabular-nums">{{ $row['count'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Tabs & Search/Filter Controls --}}
    <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
        @php
            $tabs = [
                'all' => ['label' => 'All Reviews', 'count' => $stats['total']],
                'pending' => ['label' => 'Pending', 'count' => $stats['pending']],
                'approved' => ['label' => 'Approved', 'count' => $stats['approved']],
                'rejected' => ['label' => 'Rejected', 'count' => $stats['rejected']],
            ];
        @endphp
        <div class="border-b border-stone-100 px-4 pt-2 flex items-center gap-1 overflow-x-auto no-scrollbar">
            @foreach($tabs as $tabKey => $tabInfo)
                @php
                    $isActive = $status === $tabKey;
                    $tabUrl = route('admin.reviews.index', array_merge(request()->except(['page', 'status']), ['status' => $tabKey]));
                @endphp
                <a href="{{ $tabUrl }}"
                   class="inline-flex items-center gap-2 px-3 py-2.5 text-xs font-medium border-b-2 whitespace-nowrap transition-colors
                          {{ $isActive ? 'border-[#C5A059] text-[#111315] font-semibold' : 'border-transparent text-stone-500 hover:text-[#111315]' }}">
                    <span>{{ $tabInfo['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] tabular-nums {{ $isActive ? 'bg-[#111315] text-white' : 'bg-stone-100 text-stone-600' }}">
                        {{ $tabInfo['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.reviews.index') }}" class="p-4">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-5">
                    <div class="relative">
                        <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-stone-400 text-xs"></i>
                        <input type="text"
                               name="search"
                               value="{{ $filters['search'] }}"
                               placeholder="Search product, reviewer name/email, title, or review text..."
                               class="w-full h-9 pl-9 pr-3 text-xs border border-stone-200 rounded-lg bg-stone-50/60 focus:bg-white focus:outline-none focus:border-[#C5A059]">
                    </div>
                </div>

                <div class="md:col-span-2">
                    <select name="rating" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="">Rating: All</option>
                        @for($r = 5; $r >= 1; $r--)
                            <option value="{{ $r }}" @selected($filters['rating'] === (string) $r)>{{ $r }} Stars</option>
                        @endfor
                    </select>
                </div>

                <div class="md:col-span-2">
                    <select name="verified" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="">Purchase: All</option>
                        <option value="1" @selected($filters['verified'] === '1')>Verified Only</option>
                        <option value="0" @selected($filters['verified'] === '0')>Unverified</option>
                    </select>
                </div>

                <div class="md:col-span-3 flex items-center gap-2">
                    <select name="sort" class="flex-1 h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="latest" @selected($filters['sort'] === 'latest')>Newest</option>
                        <option value="oldest" @selected($filters['sort'] === 'oldest')>Oldest</option>
                        <option value="rating_desc" @selected($filters['sort'] === 'rating_desc')>Highest Rating</option>
                        <option value="rating_asc" @selected($filters['sort'] === 'rating_asc')>Lowest Rating</option>
                    </select>
                    <button type="submit" class="h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium">
                        Apply
                    </button>
                    @if($filters['search'] !== '' || $filters['rating'] !== '' || $filters['verified'] !== '' || $status !== 'all' || $filters['sort'] !== 'latest')
                        <a href="{{ route('admin.reviews.index') }}"
                           class="h-9 px-2.5 inline-flex items-center rounded-lg border border-stone-200 hover:bg-stone-50 text-stone-600 text-xs"
                           title="Reset filters">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- Bulk Moderation Bar --}}
    <div x-show="selectedIds.length > 0"
         x-cloak
         class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-[#111315] text-white rounded-xl px-4 py-3 shadow-lg">
        <div class="flex items-center gap-3 text-xs">
            <span class="px-2 py-0.5 rounded bg-[#C5A059] text-[#111315] font-bold tabular-nums" x-text="selectedIds.length"></span>
            <span class="font-medium">review(s) selected</span>
            <button type="button" @click="selectedIds = []" class="text-zinc-400 hover:text-white underline text-[11px]">Clear</button>
        </div>

        <form action="{{ route('admin.reviews.bulk') }}" method="POST" class="flex flex-wrap items-center gap-2"
              onsubmit="return this.action.value !== 'delete' || confirm('Permanently delete selected reviews?');">
            @csrf
            <template x-for="id in selectedIds" :key="'br-' + id">
                <input type="hidden" name="review_ids[]" :value="id">
            </template>

            <select name="action" required class="h-8 px-2.5 rounded-lg bg-zinc-800 border border-zinc-700 text-xs text-white focus:outline-none focus:border-[#C5A059]">
                <option value="">Choose bulk action...</option>
                <option value="approve">Approve Selected</option>
                <option value="reject">Reject Selected</option>
                <option value="delete">Delete Selected</option>
            </select>

            <button type="submit" class="h-8 px-3.5 rounded-lg bg-[#C5A059] hover:bg-[#A98643] text-[#111315] text-xs font-semibold transition-colors">
                Apply
            </button>
        </form>
    </div>

    {{-- Reviews List --}}
    @if($reviews->count() > 0)
        <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
            {{-- Select-all toolbar --}}
            <div class="px-5 py-3 border-b border-stone-100 bg-stone-50/70 flex items-center justify-between text-xs">
                <label class="inline-flex items-center gap-2 text-stone-600 font-medium cursor-pointer">
                    <input type="checkbox"
                           @change="toggleAll($event.target.checked)"
                           :checked="pageIds.length > 0 && selectedIds.length === pageIds.length"
                           class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                    <span>Select all on page</span>
                </label>
                <span class="text-stone-400 tabular-nums">{{ $reviews->firstItem() }}–{{ $reviews->lastItem() }} of {{ $reviews->total() }}</span>
            </div>

            <div class="divide-y divide-stone-100">
                @foreach($reviews as $review)
                    <div class="p-5 hover:bg-stone-50/60 transition-colors">
                        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                            <div class="flex items-start gap-3.5 flex-1 min-w-0">
                                <input type="checkbox" value="{{ $review->id }}" x-model.number="selectedIds"
                                       class="mt-1 rounded border-stone-300 text-[#111315] focus:ring-[#C5A059] shrink-0">

                                @if($review->product)
                                    <a href="{{ route('admin.products.edit', $review->product) }}" class="w-12 h-12 rounded-lg border border-stone-200 bg-stone-50 overflow-hidden shrink-0">
                                        <img src="{{ $review->product->first_image_url }}" alt="{{ $review->product->name }}" class="w-full h-full object-cover">
                                    </a>
                                @endif

                                <div class="min-w-0 flex-1 space-y-2">
                                    {{-- Top badges --}}
                                    <div class="flex flex-wrap items-center gap-2">
                                        <div class="flex items-center gap-0.5 text-xs">
                                            @for($i = 1; $i <= 5; $i++)
                                                <i class="fas fa-star {{ $i <= $review->rating ? 'text-[#C5A059]' : 'text-stone-200' }}"></i>
                                            @endfor
                                        </div>
                                        <span class="text-xs font-bold text-[#111315] tabular-nums">{{ $review->rating }}/5</span>

                                        @if($review->status === 'pending')
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase bg-amber-50 text-amber-800 border border-amber-200">Pending</span>
                                        @elseif($review->status === 'approved')
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">Approved</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase bg-rose-50 text-rose-700 border border-rose-200">Rejected</span>
                                        @endif

                                        @if($review->verified_purchase)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                                <i class="fas fa-shield-halved text-[9px]"></i> Verified Purchase
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Title & Body --}}
                                    @if($review->title)
                                        <h3 class="text-sm font-display font-semibold text-[#111315]">{{ $review->title }}</h3>
                                    @endif
                                    @if($review->review)
                                        <p class="text-xs text-stone-700 leading-relaxed">{{ $review->review }}</p>
                                    @endif

                                    {{-- Meta Row --}}
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-stone-500 pt-1">
                                        <span>
                                            <i class="fas fa-user mr-1 text-stone-400"></i>
                                            @if($review->user)
                                                <a href="{{ route('admin.users.show', $review->user) }}" class="font-medium text-[#111315] hover:text-[#A98643]">{{ $review->user->name }}</a>
                                            @else
                                                <span>Guest</span>
                                            @endif
                                        </span>
                                        @if($review->product)
                                            <span>
                                                <i class="fas fa-box mr-1 text-stone-400"></i>
                                                <a href="{{ route('product', $review->product->slug) }}" target="_blank" class="font-medium text-[#A98643] hover:underline">
                                                    {{ $review->product->name }} ↗
                                                </a>
                                            </span>
                                        @endif
                                        <span class="tabular-nums">
                                            <i class="fas fa-calendar mr-1 text-stone-400"></i>
                                            {{ $review->created_at?->format('M j, Y H:i') ?? '—' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- Action Buttons --}}
                            <div class="flex items-center gap-2 shrink-0 pl-7 lg:pl-0">
                                @if($review->status !== 'approved')
                                    <form action="{{ route('admin.reviews.approve', $review->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium transition-colors">
                                            <i class="fas fa-check text-[10px]"></i> Approve
                                        </button>
                                    </form>
                                @endif

                                @if($review->status !== 'rejected')
                                    <form action="{{ route('admin.reviews.reject', $review->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-xs font-medium transition-colors">
                                            <i class="fas fa-times text-[10px]"></i> Reject
                                        </button>
                                    </form>
                                @endif

                                <button type="button"
                                        @click="$dispatch('open-delete-review-modal', { reviewId: {{ $review->id }}, reviewUser: '{{ addslashes($review->user->name ?? 'Guest') }}' })"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-stone-200 text-stone-400 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50 transition-colors"
                                        title="Delete Review">
                                    <i class="fas fa-trash text-xs"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if($reviews->hasPages())
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white border border-stone-200/90 rounded-xl px-4 py-3 text-xs">
                <div class="text-stone-500 tabular-nums">
                    Showing <strong class="text-[#111315]">{{ $reviews->firstItem() }}</strong>–<strong class="text-[#111315]">{{ $reviews->lastItem() }}</strong> of <strong class="text-[#111315]">{{ $reviews->total() }}</strong> reviews
                </div>
                <div>{{ $reviews->links() }}</div>
            </div>
        @endif
    @else
        <div class="bg-white border border-stone-200/90 rounded-xl p-12 text-center">
            <div class="w-12 h-12 rounded-full bg-stone-100 text-stone-400 flex items-center justify-center mx-auto mb-3">
                <i class="fas fa-star"></i>
            </div>
            <h3 class="text-sm font-display font-semibold text-[#111315]">No Reviews Found</h3>
            <p class="text-xs text-stone-500 mt-1 mb-4">No product reviews match your current filters.</p>
            @if($status !== 'all' || $filters['search'] !== '' || $filters['rating'] !== '' || $filters['verified'] !== '')
                <a href="{{ route('admin.reviews.index') }}" class="inline-flex px-4 py-2 rounded-lg bg-[#111315] text-white text-xs font-medium">Reset Filters</a>
            @endif
        </div>
    @endif
</div>

@include('components.delete-review-modal')

<script>
    function reviewsIndex(pageIds) {
        return {
            pageIds: pageIds || [],
            selectedIds: [],
            toggleAll(checked) {
                this.selectedIds = checked ? [...this.pageIds] : [];
            }
        };
    }
</script>
@endsection
