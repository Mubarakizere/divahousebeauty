@extends('layouts.dashboard')

@section('title', 'Company Wallet Withdraw')

@section('content')
<div x-data="withdrawStudio({
        initialBalance: {{ (int) round($wallet['balance'] ?? 0) }},
        initialFee: {{ (int) ($wallet['disbursementFeeAmount'] ?? 0) }},
        currency: @js($wallet['currency'] ?? 'RWF'),
        balanceUrl: @js(route('admin.withdraw.balance'))
     })"
     @keydown.window.escape="confirmModal = false"
     class="space-y-6 pb-8">

    {{-- Top Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Company Wallet &amp; Withdraw</h1>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#111315] text-[#C5A059]">
                    Weflexfy Disbursement API
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">Transfer funds from your approved Weflexfy company wallet to Rwanda MoMo or bank accounts.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    @click="setupOpen = !setupOpen"
                    class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-key text-[11px] text-[#C5A059]"></i>
                <span>API &amp; Webhook Setup</span>
            </button>
            <button type="button"
                    @click="refreshBalance()"
                    :disabled="refreshing"
                    class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 disabled:opacity-60 text-white text-xs font-medium transition-colors">
                <i class="fas fa-rotate text-[11px] text-[#C5A059]" :class="refreshing ? 'fa-spin' : ''"></i>
                <span x-text="refreshing ? 'Refreshing...' : 'Refresh Balance'"></span>
            </button>
        </div>
    </div>

    {{-- Collapsible Company Integration Status --}}
    <div x-show="setupOpen" x-cloak x-transition class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-display font-bold text-[#111315]">Weflexfy Company Integration Checklist</h2>
            <button type="button" @click="setupOpen = false" class="text-stone-400 hover:text-stone-600 text-xs">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div class="p-3.5 rounded-lg border border-stone-200 bg-[#F7F7F5]/60">
                <div class="text-[11px] text-stone-500">WEFLEXFY_COMPANY_ACCESS_KEY</div>
                <div class="mt-1 font-semibold {{ $hasCompanyKey ? 'text-emerald-700' : 'text-rose-600' }}">
                    <i class="fas {{ $hasCompanyKey ? 'fa-circle-check' : 'fa-circle-xmark' }} mr-1"></i>
                    {{ $hasCompanyKey ? 'Configured on server' : 'Missing in .env' }}
                </div>
            </div>

            <div class="p-3.5 rounded-lg border border-stone-200 bg-[#F7F7F5]/60">
                <div class="text-[11px] text-stone-500">WEFLEXFY_COMPANY_SECRET_KEY</div>
                <div class="mt-1 font-semibold {{ $hasCompanySecret ? 'text-emerald-700' : 'text-rose-600' }}">
                    <i class="fas {{ $hasCompanySecret ? 'fa-circle-check' : 'fa-circle-xmark' }} mr-1"></i>
                    {{ $hasCompanySecret ? 'Configured (HS256 verified)' : 'Missing in .env' }}
                </div>
            </div>

            <div class="p-3.5 rounded-lg border border-stone-200 bg-[#F7F7F5]/60">
                <div class="text-[11px] text-stone-500">Company Webhook URL (Weflexfy Dashboard)</div>
                <div class="mt-1 flex items-center gap-2">
                    <code class="font-mono text-[11px] text-[#111315] truncate flex-1">{{ route('webhooks.weflexfy.withdrawal') }}</code>
                    <button type="button"
                            onclick="navigator.clipboard?.writeText(@js(route('webhooks.weflexfy.withdrawal')))"
                            class="text-[#9A7838] hover:text-[#111315] text-[11px] font-semibold shrink-0">
                        Copy
                    </button>
                </div>
            </div>
        </div>
        <p class="text-[11px] text-stone-500">
            Generate company keys inside Weflexfy Dashboard under <strong>Companies &rarr; Integration</strong> (app payment keys do not authorize wallet withdrawals). Both <code>/webhooks/weflexfy</code> and <code>/webhooks/weflexfy/withdrawal</code> verify signed HS256 withdrawal JWT envelopes cleanly.
        </p>
    </div>

    {{-- Alerts & Validation Errors --}}
    @if(!$hasCompanyKey)
        <div class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            <i class="fas fa-triangle-exclamation text-amber-600 mt-0.5"></i>
            <div>
                <strong>Company keys not configured:</strong> Set <code>WEFLEXFY_COMPANY_ACCESS_KEY</code> and <code>WEFLEXFY_COMPANY_SECRET_KEY</code> in your server environment to check live wallet balance and send withdrawals.
            </div>
        </div>
    @elseif($walletError)
        <div class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <i class="fas fa-circle-exclamation text-rose-600 mt-0.5"></i>
            <div><strong>Weflexfy Balance Notice:</strong> {{ $walletError }}</div>
        </div>
    @endif

    @if(session('success'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">
            <div class="flex items-center gap-2"><i class="fas fa-circle-check text-emerald-600"></i><span>{{ session('success') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800"><i class="fas fa-times"></i></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-900">
            <div class="flex items-center gap-2"><i class="fas fa-clock-rotate-left text-amber-600"></i><span>{{ session('warning') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="text-amber-600 hover:text-amber-800"><i class="fas fa-times"></i></button>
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
            <div class="font-semibold mb-1">Please review the following:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Live Balance + Ledger KPI Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
        <div class="sm:col-span-2 lg:col-span-2 rounded-xl bg-[#0F1115] text-white p-5 border border-zinc-800 flex items-center justify-between gap-4">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Available Company Wallet</div>
                <div class="mt-1.5 flex items-baseline gap-2">
                    <span class="text-2xl sm:text-3xl font-display font-bold text-white tabular-nums"
                          x-text="walletKnown ? Number(walletBalance).toLocaleString() : '—'">{{ $wallet !== null ? number_format($wallet['balance'], 0) : '—' }}</span>
                    <span class="text-xs font-semibold text-[#C5A059]" x-text="currency">{{ $wallet['currency'] ?? 'RWF' }}</span>
                </div>
                <div class="mt-2 text-[11px] text-zinc-400 tabular-nums">
                    Fixed disbursement fee: <strong class="text-white" x-text="Number(feeAmount).toLocaleString() + ' ' + currency">{{ $wallet !== null ? number_format($wallet['disbursementFeeAmount'], 0) . ' ' . ($wallet['currency'] ?? 'RWF') : '—' }}</strong>
                </div>
                <div x-show="refreshError" x-cloak class="mt-1 text-[11px] text-rose-400" x-text="refreshError"></div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-[#181B22] border border-[#C5A059]/30 text-[#C5A059] flex items-center justify-center shrink-0">
                <i class="fas fa-wallet text-lg"></i>
            </div>
        </div>

        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Confirmed Paid</div>
            <div class="mt-1.5 flex items-baseline gap-1">
                <span class="text-xl font-display font-bold text-emerald-700 tabular-nums">{{ number_format($stats['succeeded_amount']) }}</span>
                <span class="text-[10px] font-semibold text-stone-400">RWF</span>
            </div>
        </div>

        <a href="{{ route('admin.withdraw.index', ['status' => 'pending']) }}"
           class="bg-white border {{ $statusFilter === 'pending' ? 'border-amber-400 ring-1 ring-amber-400/20' : 'border-stone-200/90 hover:border-amber-300' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">In Progress</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-amber-600 tabular-nums">{{ number_format($stats['pending_count']) }}</span>
                <span class="text-[11px] text-stone-400">awaiting webhook</span>
            </div>
        </a>

        <a href="{{ route('admin.withdraw.index', ['status' => 'retry']) }}"
           class="bg-white border {{ $statusFilter === 'retry' ? 'border-[#C5A059] ring-1 ring-[#C5A059]/20' : 'border-stone-200/90 hover:border-[#C5A059]' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Needs Safe Retry</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-[#9A7838] tabular-nums">{{ number_format($stats['retry_count']) }}</span>
                <span class="text-[11px] text-stone-400">same requestId</span>
            </div>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- Left Column: Withdraw Request Form --}}
        <form id="withdraw-submit-form"
              action="{{ route('admin.withdraw.store') }}"
              method="POST"
              @submit.prevent="openConfirm()"
              class="lg:col-span-5 bg-white border border-stone-200/90 rounded-xl overflow-hidden">
            @csrf
            <input type="hidden" name="expected_fee_amount" :value="feeAmount">

            <div class="px-5 py-4 border-b border-stone-200/80 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-display font-bold text-[#111315]">Send Withdrawal</h2>
                    <p class="text-[11px] text-stone-500">500 – 10,000,000 RWF whole amounts only</p>
                </div>
                <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-stone-100 text-stone-600">UUID v4 safe</span>
            </div>

            <div class="p-5 space-y-4">
                {{-- Channel Tabs --}}
                <div class="grid grid-cols-2 gap-2 p-1 rounded-lg bg-stone-100">
                    <button type="button"
                            @click="setChannel('momo')"
                            :class="channel === 'momo' ? 'bg-white text-[#111315] shadow-2xs' : 'text-stone-600 hover:text-[#111315]'"
                            class="h-8 rounded-md text-xs font-semibold transition-all">
                        Mobile Money
                    </button>
                    <button type="button"
                            @click="setChannel('bank')"
                            :class="channel === 'bank' ? 'bg-white text-[#111315] shadow-2xs' : 'text-stone-600 hover:text-[#111315]'"
                            class="h-8 rounded-md text-xs font-semibold transition-all">
                        Rwanda Bank
                    </button>
                </div>

                {{-- Operator --}}
                <div>
                    <label for="destination_provider" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Destination Operator
                    </label>
                    <select id="destination_provider"
                            name="destination_provider"
                            x-model="provider"
                            @change="syncChannelFromProvider()"
                            class="w-full h-10 px-3 rounded-lg border border-stone-200 bg-white text-xs sm:text-sm text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                        <template x-if="channel === 'momo'">
                            <optgroup label="Mobile Money (Rwanda)">
                                <option value="MTN">MTN — Mobile Money (078 / 079)</option>
                                <option value="AIRTEL">AIRTEL — Airtel Money (072 / 073)</option>
                                <option value="">Auto-detect MoMo from phone number</option>
                            </optgroup>
                        </template>
                        <template x-if="channel === 'bank'">
                            <optgroup label="Banks (Rwanda)">
                                @foreach($bankProviders as $code => $label)
                                    <option value="{{ $code }}">{{ $code }} — {{ $label }}</option>
                                @endforeach
                            </optgroup>
                        </template>
                    </select>
                </div>

                {{-- Recipient Number / Account --}}
                <div>
                    <label for="phone_number" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        <span x-text="channel === 'bank' ? 'Bank Account Number' : 'Mobile Money Phone Number'"></span>
                        <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="phone_number"
                           name="phone_number"
                           x-model="recipient"
                           required
                           maxlength="40"
                           :placeholder="channel === 'bank' ? 'e.g., 0012345678 (leading zeros kept)' : 'e.g., 0781234567'"
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 font-mono text-sm text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                    <p class="text-[11px] text-stone-400 mt-1"
                       x-text="channel === 'bank'
                            ? '1–40 chars (letters, digits, ., _, -, +). Account is verified before debiting.'
                            : 'MTN: 078/079 • Airtel: 072/073 (local or +250 format, no spaces).'"></p>
                </div>

                {{-- Amount --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="amount" class="block text-xs font-semibold text-[#111315]">
                            Amount to Send (RWF) <span class="text-rose-500">*</span>
                        </label>
                        <div class="flex items-center gap-1">
                            @foreach([5000, 20000, 50000, 100000] as $preset)
                                <button type="button"
                                        @click="amount = {{ $preset }}"
                                        class="px-1.5 py-0.5 rounded border border-stone-200 hover:border-[#C5A059] text-[10px] font-mono text-stone-600 tabular-nums">
                                    {{ number_format($preset / 1000) }}k
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <input type="number"
                           id="amount"
                           name="amount"
                           x-model.number="amount"
                           min="500"
                           max="10000000"
                           step="1"
                           required
                           placeholder="5000"
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 font-mono text-sm font-semibold tabular-nums text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                </div>

                {{-- Note --}}
                <div>
                    <label for="note" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Internal Note <span class="text-stone-400 font-normal">(Optional)</span>
                    </label>
                    <input type="text"
                           id="note"
                           name="note"
                           value="{{ old('note') }}"
                           maxlength="255"
                           placeholder="e.g., Supplier invoice #402 payout"
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-xs sm:text-sm text-[#111315] focus:border-[#C5A059] outline-none">
                </div>

                {{-- Live Deduction Breakdown --}}
                <div class="rounded-xl border border-stone-200 bg-[#F7F7F5]/80 p-4 space-y-2 text-xs">
                    <div class="flex items-center justify-between text-stone-600">
                        <span>Recipient Receives</span>
                        <span class="font-mono font-semibold text-[#111315] tabular-nums"
                              x-text="(validAmount ? amount.toLocaleString() : '0') + ' ' + currency"></span>
                    </div>
                    <div class="flex items-center justify-between text-stone-600">
                        <span>Fixed Company Fee</span>
                        <span class="font-mono tabular-nums"
                              x-text="Number(feeAmount).toLocaleString() + ' ' + currency"></span>
                    </div>
                    <div class="pt-2 border-t border-stone-200 flex items-center justify-between font-semibold text-[#111315]">
                        <span>Total Wallet Deduction</span>
                        <span class="font-mono text-sm tabular-nums"
                              x-text="(validAmount ? (Number(amount) + Number(feeAmount)).toLocaleString() : Number(feeAmount).toLocaleString()) + ' ' + currency"></span>
                    </div>
                    <div x-show="walletKnown && validAmount && (Number(amount) + Number(feeAmount)) > walletBalance"
                         x-cloak
                         class="text-[11px] text-rose-600 font-medium pt-1">
                        <i class="fas fa-circle-exclamation mr-1"></i>
                        Total deduction exceeds currently fetched wallet balance.
                    </div>
                </div>
            </div>

            <div class="px-5 py-4 bg-[#F7F7F5] border-t border-stone-200/80">
                <button type="submit"
                        {{ !$hasCompanyKey ? 'disabled' : '' }}
                        class="w-full h-10 inline-flex items-center justify-center gap-2 rounded-lg bg-[#111315] hover:bg-zinc-800 disabled:bg-stone-300 disabled:cursor-not-allowed text-white text-xs font-semibold transition-colors">
                    <i class="fas fa-paper-plane text-[11px] text-[#C5A059]"></i>
                    <span>Review &amp; Send Withdrawal</span>
                </button>
            </div>
        </form>

        {{-- Right Column: Ledger & Status History --}}
        <div class="lg:col-span-7 space-y-4">
            {{-- Filter Toolbar --}}
            <form method="GET" action="{{ route('admin.withdraw.index') }}"
                  class="bg-white border border-stone-200/90 rounded-xl p-4 space-y-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @php
                        $tabs = [
                            '' => 'All',
                            'success' => 'Completed',
                            'pending' => 'Pending',
                            'retry' => 'Needs Retry',
                            'failed' => 'Failed / Rejected',
                        ];
                    @endphp
                    @foreach($tabs as $key => $label)
                        <a href="{{ route('admin.withdraw.index', array_filter(['status' => $key, 'search' => $search])) }}"
                           class="h-7 px-2.5 inline-flex items-center rounded-md text-[11px] font-medium transition-colors {{ $statusFilter === $key ? 'bg-[#111315] text-[#C5A059]' : 'bg-stone-100 text-stone-700 hover:bg-stone-200/70' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <div class="flex items-center gap-2">
                    <div class="flex-1 relative">
                        <i class="fas fa-search text-xs text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Search ref, request ID, phone/account, or note..."
                               class="w-full h-9 pl-9 pr-3 rounded-lg border border-stone-200 text-xs text-[#111315] focus:border-[#C5A059] outline-none">
                    </div>
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                    <button type="submit" class="h-9 px-3.5 rounded-lg bg-[#111315] text-white text-xs font-medium shrink-0">
                        Search
                    </button>
                </div>
            </form>

            {{-- Withdrawals Table --}}
            <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
                @if($withdrawals->isEmpty())
                    <div class="py-12 px-6 text-center space-y-2">
                        <div class="w-10 h-10 rounded-full bg-stone-100 text-stone-400 flex items-center justify-center mx-auto">
                            <i class="fas fa-receipt text-sm"></i>
                        </div>
                        <p class="text-sm font-medium text-[#111315]">No withdrawal requests found</p>
                        <p class="text-xs text-stone-500">Submitted payouts and webhook settlements appear here.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-stone-200 bg-[#F7F7F5]/80 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                    <th class="py-3 px-4">Recipient &amp; Ref</th>
                                    <th class="py-3 px-3 text-right">Amount / Total</th>
                                    <th class="py-3 px-3">Status</th>
                                    <th class="py-3 px-4 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100 text-xs">
                                @foreach($withdrawals as $item)
                                    @php
                                        $badgeStyle = match($item->status) {
                                            'SUCCESS', 'COMPLETED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'PENDING', 'WAITING_FOR_SETTLEMENT' => 'bg-amber-50 text-amber-800 border-amber-200',
                                            'INITIATED', 'NEEDS_RETRY' => 'bg-[#C5A059]/15 text-[#8A682B] border-[#C5A059]/40',
                                            default => 'bg-rose-50 text-rose-700 border-rose-200',
                                        };
                                    @endphp
                                    <tr class="hover:bg-stone-50/70 transition-colors">
                                        <td class="py-3.5 px-4 align-top space-y-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="px-1.5 py-0.5 rounded bg-[#111315] text-[#C5A059] font-mono text-[10px] font-semibold">
                                                    {{ $item->destination_provider ?: 'AUTO' }}
                                                </span>
                                                <span class="font-mono font-semibold text-[#111315]">{{ $item->phone_number }}</span>
                                            </div>
                                            @if($item->note)
                                                <div class="text-[11px] text-stone-600">{{ $item->note }}</div>
                                            @endif
                                            <div class="text-[10px] font-mono text-stone-400">
                                                @if($item->disbursement_ref)
                                                    Ref: {{ $item->disbursement_ref }} &bull;
                                                @endif
                                                Req: {{ \Illuminate\Support\Str::limit($item->request_id, 14) }}
                                            </div>
                                            <div class="text-[10px] text-stone-400">
                                                {{ $item->created_at?->format('M d, Y H:i') }}
                                                @if($item->user) &bull; {{ $item->user->name }} @endif
                                            </div>
                                        </td>

                                        <td class="py-3.5 px-3 align-top text-right tabular-nums">
                                            <div class="font-semibold text-[#111315]">{{ number_format($item->amount) }} {{ $item->currency }}</div>
                                            <div class="text-[11px] text-stone-500">Fee: {{ number_format($item->expected_fee_amount) }}</div>
                                            <div class="text-[10px] font-mono text-stone-400">Total: {{ number_format($item->total_deducted) }}</div>
                                        </td>

                                        <td class="py-3.5 px-3 align-top space-y-1">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10px] font-semibold {{ $badgeStyle }}">
                                                {{ str_replace('_', ' ', $item->status) }}
                                            </span>
                                            @if($item->settled_at)
                                                <div class="text-[10px] text-stone-400 tabular-nums">
                                                    Settled {{ $item->settled_at->diffForHumans() }}
                                                </div>
                                            @endif
                                            @if($item->error_message)
                                                <div class="text-[11px] text-rose-600 leading-snug max-w-[200px]">
                                                    {{ $item->error_message }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="py-3.5 px-4 align-top text-right">
                                            @if($item->isRetryable())
                                                <form action="{{ route('admin.withdraw.retry', $item) }}" method="POST">
                                                    @csrf
                                                    <button type="submit"
                                                            class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md bg-[#111315] hover:bg-zinc-800 text-white text-[11px] font-medium">
                                                        <i class="fas fa-rotate-right text-[10px] text-[#C5A059]"></i>
                                                        <span>Retry Safely</span>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-[11px] text-stone-400">
                                                    {{ $item->http_status ? 'HTTP ' . $item->http_status : '—' }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($withdrawals->hasPages())
                        <div class="px-4 py-3 border-t border-stone-100">
                            {{ $withdrawals->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>

    {{-- Confirm Transfer Modal --}}
    <div x-show="confirmModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F1115]/65 backdrop-blur-[1px]"
         @click.self="confirmModal = false">
        <div class="w-full max-w-md bg-white border border-stone-200 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-[#111315] text-[#C5A059] flex items-center justify-center">
                        <i class="fas fa-paper-plane text-xs"></i>
                    </div>
                    <h3 class="text-sm font-display font-bold text-[#111315]">Confirm Company Withdrawal</h3>
                </div>
                <button type="button" @click="confirmModal = false" class="text-stone-400 hover:text-stone-600">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-5 space-y-3 text-xs text-stone-600">
                <p>Verify recipient and total wallet deduction before initiating this transfer:</p>
                <div class="rounded-xl bg-[#F7F7F5] border border-stone-200 p-4 space-y-2">
                    <div class="flex justify-between">
                        <span class="text-stone-500">Operator</span>
                        <span class="font-mono font-semibold text-[#111315]" x-text="provider || 'Auto-detect MoMo'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-stone-500">Recipient</span>
                        <span class="font-mono font-semibold text-[#111315]" x-text="recipient"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-stone-500">Payout Amount</span>
                        <span class="font-mono font-semibold text-[#111315]" x-text="Number(amount || 0).toLocaleString() + ' ' + currency"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-stone-500">Fixed Fee</span>
                        <span class="font-mono" x-text="Number(feeAmount).toLocaleString() + ' ' + currency"></span>
                    </div>
                    <div class="pt-2 border-t border-stone-200 flex justify-between font-bold text-[#111315]">
                        <span>Total Wallet Debit</span>
                        <span class="font-mono" x-text="(Number(amount || 0) + Number(feeAmount)).toLocaleString() + ' ' + currency"></span>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2">
                <button type="button"
                        @click="confirmModal = false"
                        class="h-8 px-3 rounded-lg border border-stone-200 bg-white text-xs font-medium text-stone-700">
                    Cancel
                </button>
                <button type="button"
                        @click="submitConfirmed()"
                        :disabled="submitting"
                        class="h-8 px-4 rounded-lg bg-[#111315] hover:bg-zinc-800 disabled:opacity-60 text-white text-xs font-semibold">
                    <span x-text="submitting ? 'Sending...' : 'Confirm & Send'"></span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function withdrawStudio(cfg) {
    const initialProvider = @json(old('destination_provider', 'MTN'));
    const bankCodes = @json(array_keys($bankProviders));

    return {
        walletKnown: {{ $wallet !== null ? 'true' : 'false' }},
        walletBalance: cfg.initialBalance || 0,
        feeAmount: cfg.initialFee || 0,
        currency: cfg.currency || 'RWF',
        balanceUrl: cfg.balanceUrl,

        channel: bankCodes.includes(initialProvider) ? 'bank' : 'momo',
        provider: initialProvider,
        recipient: @json(old('phone_number', '')),
        amount: {{ (int) old('amount', 5000) }},

        setupOpen: {{ !$hasCompanyKey ? 'true' : 'false' }},
        refreshing: false,
        refreshError: '',
        confirmModal: false,
        submitting: false,

        get validAmount() {
            return Number.isFinite(Number(this.amount)) && Number(this.amount) >= 500 && Number(this.amount) <= 10000000;
        },

        setChannel(next) {
            this.channel = next;
            if (next === 'bank' && !bankCodes.includes(this.provider)) {
                this.provider = 'BK';
            } else if (next === 'momo' && bankCodes.includes(this.provider)) {
                this.provider = 'MTN';
            }
        },

        syncChannelFromProvider() {
            if (bankCodes.includes(this.provider)) {
                this.channel = 'bank';
            } else {
                this.channel = 'momo';
            }
        },

        async refreshBalance() {
            this.refreshing = true;
            this.refreshError = '';
            try {
                const res = await fetch(this.balanceUrl, {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Unable to refresh wallet balance.');
                }
                this.walletKnown = true;
                this.walletBalance = Number(json.balance || 0);
                this.feeAmount = Number(json.disbursementFeeAmount || 0);
                this.currency = json.currency || 'RWF';
            } catch (err) {
                this.refreshError = err.message || 'Balance check failed.';
            } finally {
                this.refreshing = false;
            }
        },

        openConfirm() {
            const form = document.getElementById('withdraw-submit-form');
            if (form && !form.reportValidity()) return;
            this.confirmModal = true;
        },

        submitConfirmed() {
            if (this.submitting) return;
            this.submitting = true;
            document.getElementById('withdraw-submit-form')?.submit();
        },
    };
}
</script>
@endpush
