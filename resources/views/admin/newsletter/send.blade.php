@extends('layouts.dashboard')

@section('title', 'Compose Newsletter Campaign')

@section('content')
<div x-data="newsletterComposer()" class="max-w-5xl mx-auto space-y-6 pb-8">

    {{-- Top Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <a href="{{ route('admin.newsletter.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-[#111315] transition-colors mb-1">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Back to Subscribers</span>
            </a>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Compose Newsletter</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#111315] text-[#C5A059] tabular-nums">
                    {{ number_format($subscriberCount ?? 0) }} recipient(s)
                </span>
            </div>
        </div>
    </div>

    {{-- Flash & Validation --}}
    @if(session('success'))
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">
            <i class="fas fa-circle-check text-emerald-600"></i>
            <span>{{ session('success') }}</span>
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

        {{-- Composer Form --}}
        <form action="{{ route('admin.newsletter.send') }}"
              method="POST"
              class="lg:col-span-7 bg-white border border-stone-200/90 rounded-xl overflow-hidden">
            @csrf

            <div class="p-5 sm:p-6 space-y-5">
                {{-- Quick Presets --}}
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-semibold text-stone-500">Quick Templates:</span>
                    <button type="button" @click="applyPreset('arrivals')"
                            class="h-7 px-2.5 rounded-md border border-stone-200 bg-stone-50 hover:bg-stone-100 text-[11px] font-medium text-stone-700">
                        New Arrivals
                    </button>
                    <button type="button" @click="applyPreset('promo')"
                            class="h-7 px-2.5 rounded-md border border-stone-200 bg-stone-50 hover:bg-stone-100 text-[11px] font-medium text-stone-700">
                        Promo Voucher
                    </button>
                    <button type="button" @click="applyPreset('restock')"
                            class="h-7 px-2.5 rounded-md border border-stone-200 bg-stone-50 hover:bg-stone-100 text-[11px] font-medium text-stone-700">
                        Back in Stock
                    </button>
                </div>

                <div>
                    <label for="subject" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Email Subject <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="subject"
                           name="subject"
                           x-model="subject"
                           required
                           maxlength="255"
                           placeholder="e.g., Fresh Luxury Skincare Drop & VIP Weekend Savings"
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="body" class="block text-xs font-semibold text-[#111315]">
                            Message Body <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[11px] text-stone-400 tabular-nums" x-text="body.length + ' chars'"></span>
                    </div>
                    <textarea id="body"
                              name="body"
                              rows="11"
                              x-model="body"
                              required
                              placeholder="Write your announcement, promo code details, or skincare tips..."
                              class="w-full p-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] leading-relaxed focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none"></textarea>
                    <p class="text-[11px] text-stone-400 mt-1">Line breaks are preserved cleanly inside the Diva House email layout.</p>
                </div>

                {{-- Test Email Box --}}
                <div class="rounded-xl border border-stone-200 bg-[#F7F7F5]/70 p-4 space-y-2.5">
                    <div class="text-xs font-semibold text-[#111315]">Send Preview Test First</div>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="email"
                               name="test_email"
                               value="{{ old('test_email', auth()->user()?->email) }}"
                               placeholder="admin@divahouse.rw"
                               class="flex-1 h-9 px-3 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] outline-none">
                        <button type="submit"
                                name="mode"
                                value="test"
                                class="h-9 px-4 rounded-lg border border-stone-300 bg-white hover:bg-stone-50 text-xs font-medium text-[#111315] shrink-0">
                            <i class="fas fa-vial text-[10px] text-[#C5A059] mr-1"></i>
                            Send Test Email
                        </button>
                    </div>
                </div>
            </div>

            <div class="px-5 sm:px-6 py-4 bg-[#F7F7F5] border-t border-stone-200/80 flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('admin.newsletter.index') }}"
                   class="h-9 px-4 inline-flex items-center rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700">
                    Cancel
                </a>
                <button type="submit"
                        name="mode"
                        value="all"
                        onclick="return confirm('Send this newsletter to all {{ (int) ($subscriberCount ?? 0) }} subscriber(s)?');"
                        {{ ($subscriberCount ?? 0) === 0 ? 'disabled' : '' }}
                        class="h-9 px-5 inline-flex items-center gap-2 rounded-lg bg-[#111315] hover:bg-zinc-800 disabled:bg-stone-300 disabled:cursor-not-allowed text-white text-xs font-medium transition-colors">
                    <i class="fas fa-paper-plane text-[11px] text-[#C5A059]"></i>
                    <span>Send to All ({{ number_format($subscriberCount ?? 0) }})</span>
                </button>
            </div>
        </form>

        {{-- Right Column: Live Email Preview & Audience --}}
        <div class="lg:col-span-5 space-y-5">
            <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
                <div class="px-4 py-3 bg-[#0F1115] text-white flex items-center justify-between">
                    <span class="text-xs font-semibold text-[#C5A059] tracking-wide">LIVE EMAIL PREVIEW</span>
                    <span class="text-[10px] text-stone-400">{{ config('app.name') }}</span>
                </div>

                <div class="p-5 space-y-4 bg-[#F7F7F5]/60">
                    <div class="bg-white border border-stone-200 rounded-xl p-5 space-y-3 shadow-2xs">
                        <div class="text-[11px] text-stone-400 border-b border-stone-100 pb-2">
                            <span class="font-semibold text-stone-600">Subject:</span>
                            <span class="text-[#111315]" x-text="subject || '(No subject yet)'"></span>
                        </div>
                        <div class="text-sm font-display font-bold text-[#111315]">Hello!</div>
                        <div class="text-xs text-stone-700 leading-relaxed whitespace-pre-line break-words min-h-[120px]"
                             x-text="body || 'Your newsletter message preview will appear here as you type...'"></div>
                        <div class="pt-3 border-t border-stone-100 text-xs text-stone-500">
                            Thanks,<br>
                            <span class="font-semibold text-[#111315]">{{ config('app.name') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Recent Subscribers</h2>
                @if(isset($recentSubscribers) && $recentSubscribers->isNotEmpty())
                    <div class="divide-y divide-stone-100 text-xs">
                        @foreach($recentSubscribers as $sub)
                            <div class="py-2 flex items-center justify-between gap-2">
                                <span class="text-[#111315] truncate">{{ $sub->email }}</span>
                                <span class="text-[11px] text-stone-400 shrink-0">{{ $sub->created_at?->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-[11px] text-stone-400">No subscribers recorded yet.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function newsletterComposer() {
    return {
        subject: @js(old('subject', '')),
        body: @js(old('body', '')),
        applyPreset(key) {
            if (key === 'arrivals') {
                this.subject = 'Just Landed: New Luxury Beauty & Skincare Arrivals';
                this.body = "Discover our latest curated skincare, fragrance, and beauty favorites now available at Diva House Beauty.\n\nVisit our store today for express 24-hour Kigali delivery or standard doorstep shipping.";
            } else if (key === 'promo') {
                this.subject = 'Exclusive Subscriber Treat: Save on Your Next Order';
                this.body = "As a valued Diva House Beauty insider, enjoy exclusive savings on your favorite essentials this weekend.\n\nApply code DIVA15 at checkout before Sunday midnight.";
            } else if (key === 'restock') {
                this.subject = 'Back in Stock: Customer Favorites Have Returned';
                this.body = "Our most-requested serums, cleansers, and signature scents are officially restocked.\n\nShop early before limited quantities sell out again.";
            }
        },
    };
}
</script>
@endpush
