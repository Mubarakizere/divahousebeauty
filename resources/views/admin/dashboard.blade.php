@extends('layouts.dashboard')

@section('title', 'Executive Dashboard')

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
@endpush

@section('content')
<div x-data="executiveDashboard('{{ $initialRange }}')"
     x-init="init()"
     class="space-y-6 pb-8">

    {{-- Flash Alerts --}}
    @if(session('success'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">
            <div class="flex items-center gap-2.5">
                <i class="fas fa-circle-check text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-900">
            <div class="flex items-center gap-2.5">
                <i class="fas fa-circle-exclamation text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-800"><i class="fas fa-times"></i></button>
        </div>
    @endif

    {{-- Visitor Tracking Setup Banner (shown only if site_visits migration hasn't run yet) --}}
    <template x-if="!d.kpis.visitors.tracking_enabled">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-xl border border-[#C5A059]/40 bg-[#FDFBF6] px-5 py-4">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-[#C5A059]/15 text-[#A98643] flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fas fa-chart-area text-sm"></i>
                </div>
                <div>
                    <h3 class="text-sm font-display font-semibold text-[#111315]">Visitor & Page Analytics Ready to Activate</h3>
                    <p class="text-xs text-stone-600 mt-0.5">Initialize the visitor tracking table to start recording live visitors, page views, devices, referrers, and most-viewed products.</p>
                </div>
            </div>
            <form action="{{ route('admin.analytics.setup') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                    <i class="fas fa-bolt text-[#C5A059] text-[11px]"></i>
                    Activate Visitor Tracking
                </button>
            </form>
        </div>
    </template>

    {{-- Command Toolbar --}}
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Store Overview</h1>
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span class="tabular-nums" x-text="d.kpis.visitors.live_online + ' online'"></span>
                    </span>
                </div>
                <p class="text-xs text-stone-500 mt-0.5">
                    <span x-text="d.period.label"></span>
                    <span class="mx-1.5 text-stone-300">·</span>
                    <span>Africa/Kigali</span>
                    <template x-if="d.period.start">
                        <span>
                            <span class="mx-1.5 text-stone-300">·</span>
                            <span class="font-mono text-[11px]" x-text="d.period.start + ' → ' + d.period.end"></span>
                        </span>
                    </template>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Timeframe Selector --}}
            <div class="inline-flex items-center bg-stone-100 p-1 rounded-lg border border-stone-200/70">
                @foreach(['today' => 'Today', '7d' => '7D', '30d' => '30D', '90d' => '90D', '12m' => '12M', 'all' => 'All'] as $key => $label)
                    <button type="button"
                            @click="setRange('{{ $key }}')"
                            :class="range === '{{ $key }}'
                                ? 'bg-[#111315] text-white shadow-sm'
                                : 'text-stone-600 hover:text-[#111315]'"
                            class="px-2.5 py-1 text-xs font-medium rounded-md transition-colors">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            {{-- Refresh --}}
            <button type="button"
                    @click="fetchRange(range)"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-stone-600 transition-colors"
                    title="Refresh data">
                <i class="fas fa-rotate-right text-xs" :class="loading ? 'fa-spin text-[#C5A059]' : ''"></i>
            </button>

            {{-- Export CSV --}}
            <a :href="'{{ route('admin.analytics.export') }}?range=' + range"
               class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-download text-[11px] text-stone-400"></i>
                <span>Export CSV</span>
            </a>

            <a href="{{ route('admin.orders.index') }}"
               class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-bag-shopping text-[11px] text-[#C5A059]"></i>
                <span>Orders</span>
            </a>
        </div>
    </div>

    {{-- Row 1: 6 Executive KPI Cards with Sparklines --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4" :class="loading ? 'opacity-70 transition-opacity' : ''">

        {{-- 1. Gross Revenue --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Gross Revenue</span>
                    <span class="text-xs text-stone-400"><i class="fas fa-coins"></i></span>
                </div>
                <div class="mt-2 flex items-baseline gap-1.5">
                    <span class="text-xl font-display font-bold text-[#111315] tabular-nums" x-text="fmtMoney(d.kpis.gross_revenue.value)"></span>
                    <span class="text-[10px] font-semibold text-stone-400">RWF</span>
                </div>
            </div>
            <div class="mt-2.5 flex items-end justify-between gap-2">
                <div>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold tabular-nums"
                          :class="deltaClass(d.kpis.gross_revenue.delta_pct)"
                          x-text="fmtDelta(d.kpis.gross_revenue.delta_pct)"></span>
                    <div class="text-[11px] text-stone-400 mt-0.5 tabular-nums">
                        Paid: <span class="text-stone-600 font-medium" x-text="fmtCompact(d.kpis.gross_revenue.collected)"></span>
                    </div>
                </div>
                <svg class="w-16 h-7 shrink-0" viewBox="0 0 64 28" fill="none">
                    <path :d="sparklinePath(d.kpis.gross_revenue.sparkline, 64, 26)" stroke="#C5A059" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </div>

        {{-- 2. Orders --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Orders</span>
                    <span class="text-xs text-stone-400"><i class="fas fa-bag-shopping"></i></span>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl font-display font-bold text-[#111315] tabular-nums" x-text="fmtNum(d.kpis.orders.value)"></span>
                    <span class="text-[11px] text-stone-400 tabular-nums" x-text="'AOV ' + fmtCompact(d.kpis.orders.aov)"></span>
                </div>
            </div>
            <div class="mt-2.5 flex items-end justify-between gap-2">
                <div>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold tabular-nums"
                          :class="deltaClass(d.kpis.orders.delta_pct)"
                          x-text="fmtDelta(d.kpis.orders.delta_pct)"></span>
                    <div class="text-[11px] text-stone-400 mt-0.5 tabular-nums">
                        <span class="text-amber-600 font-medium" x-text="d.kpis.orders.open_all_time"></span> open · <span x-text="d.kpis.orders.today"></span> today
                    </div>
                </div>
                <svg class="w-16 h-7 shrink-0" viewBox="0 0 64 28" fill="none">
                    <path :d="sparklinePath(d.kpis.orders.sparkline, 64, 26)" stroke="#111315" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </div>

        {{-- 3. Unique Visitors --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Unique Visitors</span>
                    <span class="text-xs text-stone-400"><i class="fas fa-eye"></i></span>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl font-display font-bold text-[#111315] tabular-nums" x-text="fmtNum(d.kpis.visitors.unique_visitors)"></span>
                    <span class="text-[11px] text-emerald-600 font-medium tabular-nums" x-text="d.kpis.visitors.live_online + ' live'"></span>
                </div>
            </div>
            <div class="mt-2.5 flex items-end justify-between gap-2">
                <div>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold tabular-nums"
                          :class="deltaClass(d.kpis.visitors.delta_pct)"
                          x-text="fmtDelta(d.kpis.visitors.delta_pct)"></span>
                    <div class="text-[11px] text-stone-400 mt-0.5 tabular-nums">
                        <span class="text-stone-600 font-medium" x-text="fmtNum(d.kpis.visitors.page_views)"></span> page views
                    </div>
                </div>
                <svg class="w-16 h-7 shrink-0" viewBox="0 0 64 28" fill="none">
                    <path :d="sparklinePath(d.kpis.visitors.sparkline, 64, 26)" stroke="#2563EB" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </div>

        {{-- 4. Conversion & Carts --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Conversion</span>
                    <span class="text-xs text-stone-400"><i class="fas fa-bullseye"></i></span>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl font-display font-bold text-[#111315] tabular-nums" x-text="d.kpis.conversion.visitor_to_order_rate + '%'"></span>
                    <span class="text-[11px] text-stone-400 tabular-nums" x-text="d.kpis.visitors.pages_per_visit + ' pg/visit'"></span>
                </div>
            </div>
            <div class="mt-2.5">
                <div class="text-[11px] text-stone-500 tabular-nums">
                    Paid rate: <span class="font-semibold text-emerald-700" x-text="d.kpis.conversion.paid_rate + '%'"></span>
                </div>
                <div class="text-[11px] text-stone-400 mt-0.5 tabular-nums">
                    Active carts: <span class="text-stone-600 font-medium" x-text="d.kpis.conversion.active_cart_items + ' (' + fmtCompact(d.kpis.conversion.active_cart_value) + ')'"></span>
                </div>
            </div>
        </div>

        {{-- 5. Customers & Users --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Customers</span>
                    <span class="text-xs text-stone-400"><i class="fas fa-users"></i></span>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl font-display font-bold text-[#111315] tabular-nums" x-text="fmtNum(d.kpis.customers.total)"></span>
                    <span class="text-[11px] text-emerald-600 font-medium tabular-nums" x-text="'+' + d.kpis.customers.new_customers + ' period'"></span>
                </div>
            </div>
            <div class="mt-2.5 flex items-end justify-between gap-2">
                <div>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold tabular-nums"
                          :class="deltaClass(d.kpis.customers.delta_pct)"
                          x-text="fmtDelta(d.kpis.customers.delta_pct)"></span>
                    <div class="text-[11px] text-stone-400 mt-0.5 tabular-nums">
                        <span class="text-stone-600 font-medium" x-text="d.kpis.conversion.buyer_activation_rate + '%'"></span> buyers
                    </div>
                </div>
                <svg class="w-16 h-7 shrink-0" viewBox="0 0 64 28" fill="none">
                    <path :d="sparklinePath(d.kpis.customers.sparkline, 64, 26)" stroke="#059669" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </div>

        {{-- 6. Collection & Shipping --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Shipping & Pay</span>
                    <span class="text-xs text-stone-400"><i class="fas fa-truck-fast"></i></span>
                </div>
                <div class="mt-2 flex items-baseline gap-1.5">
                    <span class="text-xl font-display font-bold text-[#111315] tabular-nums" x-text="d.kpis.shipping.collection_rate + '%'"></span>
                    <span class="text-[11px] text-stone-400">collected</span>
                </div>
            </div>
            <div class="mt-2.5">
                <div class="text-[11px] text-stone-500 tabular-nums">
                    DHL paid: <span class="font-semibold text-[#111315]" x-text="fmtCompact(d.kpis.shipping.collected_all_time) + ' RWF'"></span>
                </div>
                <div class="text-[11px] text-stone-400 mt-0.5 tabular-nums">
                    Unpaid orders: <span class="text-rose-600 font-medium" x-text="d.kpis.orders.unpaid_all_time"></span>
                    <span x-show="d.kpis.shipping.pending_count > 0" x-text="'· ' + d.kpis.shipping.pending_count + ' ship due'"></span>
                </div>
            </div>
        </div>

    </div>

    {{-- Row 2: Primary Time-Series Chart (8 cols) + Funnel & Order Pipeline (4 cols) --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">

        {{-- Main Multi-Mode Performance Chart --}}
        <div class="xl:col-span-8 bg-white border border-stone-200/90 rounded-xl p-5 flex flex-col">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-stone-100">
                <div>
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Revenue, Orders & Traffic Trajectory</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Compare sales collection against visitor traffic and customer signups</p>
                </div>

                <div class="inline-flex items-center bg-stone-100 p-1 rounded-lg border border-stone-200/60 self-start sm:self-auto">
                    <button type="button"
                            @click="setMainChartMode('revenue')"
                            :class="mainChartMode === 'revenue' ? 'bg-white text-[#111315] shadow-sm' : 'text-stone-500 hover:text-stone-800'"
                            class="px-2.5 py-1 text-xs font-medium rounded-md transition-colors">
                        Revenue & Orders
                    </button>
                    <button type="button"
                            @click="setMainChartMode('traffic')"
                            :class="mainChartMode === 'traffic' ? 'bg-white text-[#111315] shadow-sm' : 'text-stone-500 hover:text-stone-800'"
                            class="px-2.5 py-1 text-xs font-medium rounded-md transition-colors">
                        Visitors & Views
                    </button>
                    <button type="button"
                            @click="setMainChartMode('users')"
                            :class="mainChartMode === 'users' ? 'bg-white text-[#111315] shadow-sm' : 'text-stone-500 hover:text-stone-800'"
                            class="px-2.5 py-1 text-xs font-medium rounded-md transition-colors">
                        Signups & Orders
                    </button>
                </div>
            </div>

            <div class="relative h-72 w-full mt-4">
                <canvas id="mainPerformanceChart"></canvas>
            </div>

            <div class="mt-4 pt-3 border-t border-stone-100 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                <div>
                    <span class="text-stone-400">Today Revenue</span>
                    <div class="font-semibold text-[#111315] tabular-nums mt-0.5" x-text="fmtMoney(d.kpis.gross_revenue.today) + ' RWF'"></div>
                </div>
                <div>
                    <span class="text-stone-400">Outstanding Unpaid</span>
                    <div class="font-semibold text-amber-700 tabular-nums mt-0.5" x-text="fmtMoney(d.kpis.gross_revenue.outstanding) + ' RWF'"></div>
                </div>
                <div>
                    <span class="text-stone-400">Shipping Pending</span>
                    <div class="font-semibold text-[#111315] tabular-nums mt-0.5" x-text="fmtMoney(d.kpis.shipping.pending_amount) + ' RWF'"></div>
                </div>
                <div>
                    <span class="text-stone-400">Period Page Views</span>
                    <div class="font-semibold text-[#111315] tabular-nums mt-0.5" x-text="fmtNum(d.kpis.visitors.page_views)"></div>
                </div>
            </div>
        </div>

        {{-- Conversion Funnel & Order Status Pipeline --}}
        <div class="xl:col-span-4 bg-white border border-stone-200/90 rounded-xl p-5 flex flex-col justify-between gap-5">
            {{-- Funnel --}}
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Storefront Funnel</h2>
                    <span class="text-[11px] font-medium text-stone-400" x-text="d.period.label"></span>
                </div>
                <div class="space-y-2.5">
                    <template x-for="(step, idx) in d.funnel" :key="step.label">
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="text-stone-600 font-medium" x-text="step.label"></span>
                                <span class="font-semibold text-[#111315] tabular-nums">
                                    <span x-text="fmtNum(step.count)"></span>
                                    <span class="text-[10px] text-stone-400 ml-1" x-text="'(' + funnelWidth(step.count) + '%)'"></span>
                                </span>
                            </div>
                            <div class="h-2 w-full bg-stone-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-300"
                                     :style="'width:' + Math.max(step.count > 0 ? 4 : 0, funnelWidth(step.count)) + '%; background-color:' + step.color"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- All-time Order Status Pipeline --}}
            <div class="pt-4 border-t border-stone-100">
                <div class="flex items-center justify-between mb-2.5">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Order Pipeline (All Time)</h3>
                    <a href="{{ route('admin.orders.index') }}" class="text-[11px] font-medium text-[#A98643] hover:underline">Manage →</a>
                </div>

                {{-- Segmented Bar --}}
                <div class="flex h-2.5 w-full rounded-full overflow-hidden bg-stone-100 mb-3">
                    <template x-for="seg in d.orders_pipeline" :key="'bar-' + seg.key">
                        <div x-show="seg.count > 0"
                             :title="seg.label + ': ' + seg.count"
                             :style="'width:' + pipelineShare(seg.count) + '%; background-color:' + seg.color"
                             class="h-full transition-all duration-300"></div>
                    </template>
                </div>

                <div class="grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                    <template x-for="seg in d.orders_pipeline" :key="seg.key">
                        <div class="flex items-center justify-between py-0.5">
                            <span class="flex items-center gap-1.5 text-stone-600 truncate">
                                <span class="w-2 h-2 rounded-full shrink-0" :style="'background-color:' + seg.color"></span>
                                <span class="truncate" x-text="seg.label"></span>
                            </span>
                            <span class="font-semibold text-[#111315] tabular-nums ml-2" x-text="seg.count"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

    </div>

    {{-- Row 3: Visitors, Pages, Hourly Rhythm & Devices (3 columns) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- 1. Top Pages & Most Viewed Products --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-5 flex flex-col">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-stone-100">
                <h2 class="text-sm font-display font-semibold text-[#111315]">Pages & Product Interest</h2>
                <div class="inline-flex bg-stone-100 p-0.5 rounded-lg text-[11px]">
                    <button type="button"
                            @click="pagesTab = 'pages'"
                            :class="pagesTab === 'pages' ? 'bg-white text-[#111315] shadow-sm' : 'text-stone-500'"
                            class="px-2 py-1 rounded-md font-medium">Pages</button>
                    <button type="button"
                            @click="pagesTab = 'products'"
                            :class="pagesTab === 'products' ? 'bg-white text-[#111315] shadow-sm' : 'text-stone-500'"
                            class="px-2 py-1 rounded-md font-medium">Viewed Items</button>
                    <button type="button"
                            @click="pagesTab = 'sections'"
                            :class="pagesTab === 'sections' ? 'bg-white text-[#111315] shadow-sm' : 'text-stone-500'"
                            class="px-2 py-1 rounded-md font-medium">Sections</button>
                </div>
            </div>

            {{-- Top Pages List --}}
            <div x-show="pagesTab === 'pages'" class="mt-3 space-y-2.5 flex-1">
                <template x-if="d.visitors_analytics.top_pages.length === 0">
                    <div class="py-12 text-center text-xs text-stone-400">
                        <i class="fas fa-compass text-2xl text-stone-200 mb-2 block"></i>
                        No page visits recorded for this period yet.
                    </div>
                </template>
                <template x-for="pg in d.visitors_analytics.top_pages" :key="pg.path">
                    <div>
                        <div class="flex items-center justify-between text-xs gap-2">
                            <div class="min-w-0 flex items-center gap-2">
                                <span class="font-mono text-[11px] text-[#111315] truncate" x-text="pg.path"></span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-stone-100 text-stone-500 shrink-0" x-text="pg.page_type"></span>
                            </div>
                            <span class="font-semibold text-[#111315] tabular-nums shrink-0" x-text="pg.views + ' (' + pg.unique_visitors + 'u)'"></span>
                        </div>
                        <div class="mt-1 h-1.5 w-full bg-stone-100 rounded-full overflow-hidden">
                            <div class="h-full bg-[#111315] rounded-full" :style="'width:' + Math.max(4, pg.share_pct) + '%'"></div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Most Viewed Products --}}
            <div x-show="pagesTab === 'products'" x-cloak class="mt-3 divide-y divide-stone-100 flex-1">
                <template x-if="d.visitors_analytics.top_viewed_products.length === 0">
                    <div class="py-12 text-center text-xs text-stone-400">
                        <i class="fas fa-box-open text-2xl text-stone-200 mb-2 block"></i>
                        No individual product page views recorded yet.
                    </div>
                </template>
                <template x-for="item in d.visitors_analytics.top_viewed_products" :key="item.id">
                    <a :href="item.edit_url" class="py-2.5 flex items-center gap-3 hover:bg-stone-50/70 -mx-2 px-2 rounded-lg transition-colors">
                        <img :src="item.image_url" :alt="item.name" class="w-9 h-9 rounded-lg object-cover border border-stone-200 shrink-0 bg-stone-50">
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-semibold text-[#111315] truncate" x-text="item.name"></div>
                            <div class="text-[11px] text-stone-400 truncate" x-text="item.category + ' · ' + fmtMoney(item.price) + ' RWF'"></div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-xs font-bold text-[#111315] tabular-nums" x-text="item.views + ' views'"></div>
                            <div class="text-[10px] text-stone-400 tabular-nums" x-text="item.unique_viewers + ' visitors'"></div>
                        </div>
                    </a>
                </template>
            </div>

            {{-- Page Type Sections --}}
            <div x-show="pagesTab === 'sections'" x-cloak class="mt-3 space-y-2.5 flex-1">
                <template x-if="d.visitors_analytics.page_types.length === 0">
                    <div class="py-12 text-center text-xs text-stone-400">No section breakdown available yet.</div>
                </template>
                <template x-for="sec in d.visitors_analytics.page_types" :key="sec.type">
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-stone-700" x-text="sec.label"></span>
                            <span class="font-semibold text-[#111315] tabular-nums" x-text="sec.views + ' (' + sec.share_pct + '%)'"></span>
                        </div>
                        <div class="mt-1 h-1.5 w-full bg-stone-100 rounded-full overflow-hidden">
                            <div class="h-full bg-[#C5A059] rounded-full" :style="'width:' + Math.max(4, sec.share_pct) + '%'"></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- 2. Hourly Traffic Rhythm & Visitor Loyalty --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-stone-100">
                    <div>
                        <h2 class="text-sm font-display font-semibold text-[#111315]">Hourly Traffic Pattern</h2>
                        <p class="text-[11px] text-stone-400">Peak browsing hours (00:00 – 23:00)</p>
                    </div>
                    <span class="text-[11px] font-mono text-stone-500" x-text="d.kpis.visitors.bot_hits + ' bots filtered'"></span>
                </div>

                <div class="relative h-44 w-full mt-4">
                    <canvas id="hourlyTrafficChart"></canvas>
                </div>
            </div>

            {{-- New vs Returning Visitors --}}
            <div class="mt-4 pt-4 border-t border-stone-100 space-y-2.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-medium text-stone-700">New vs Returning Visitors</span>
                    <span class="text-stone-400 tabular-nums" x-text="fmtNum(d.kpis.visitors.unique_visitors) + ' total'"></span>
                </div>
                <div class="flex h-2.5 w-full rounded-full overflow-hidden bg-stone-100">
                    <div class="bg-[#111315] h-full transition-all"
                         :style="'width:' + visitorShare(d.kpis.visitors.new_visitors) + '%'"></div>
                    <div class="bg-[#C5A059] h-full transition-all"
                         :style="'width:' + visitorShare(d.kpis.visitors.returning_visitors) + '%'"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-stone-500 tabular-nums">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-[#111315]"></span>
                        New: <strong class="text-[#111315]" x-text="d.kpis.visitors.new_visitors + ' (' + visitorShare(d.kpis.visitors.new_visitors) + '%)'"></strong>
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-[#C5A059]"></span>
                        Returning: <strong class="text-[#111315]" x-text="d.kpis.visitors.returning_visitors + ' (' + visitorShare(d.kpis.visitors.returning_visitors) + '%)'"></strong>
                    </span>
                </div>
            </div>
        </div>

        {{-- 3. Devices, Browsers & Traffic Referrers --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-5 flex flex-col">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-stone-100">
                <h2 class="text-sm font-display font-semibold text-[#111315]">Audience & Sources</h2>
                <div class="inline-flex bg-stone-100 p-0.5 rounded-lg text-[11px]">
                    <button type="button"
                            @click="audienceTab = 'devices'"
                            :class="audienceTab === 'devices' ? 'bg-white text-[#111315] shadow-sm' : 'text-stone-500'"
                            class="px-2 py-1 rounded-md font-medium">Devices</button>
                    <button type="button"
                            @click="audienceTab = 'referrers'"
                            :class="audienceTab === 'referrers' ? 'bg-white text-[#111315] shadow-sm' : 'text-stone-500'"
                            class="px-2 py-1 rounded-md font-medium">Sources</button>
                    <button type="button"
                            @click="audienceTab = 'browsers'"
                            :class="audienceTab === 'browsers' ? 'bg-white text-[#111315] shadow-sm' : 'text-stone-500'"
                            class="px-2 py-1 rounded-md font-medium">Tech</button>
                </div>
            </div>

            {{-- Devices Doughnut + Breakdown --}}
            <div x-show="audienceTab === 'devices'" class="mt-4 flex-1 flex flex-col justify-between">
                <div class="grid grid-cols-2 items-center gap-4">
                    <div class="relative h-36">
                        <canvas id="deviceDoughnutChart"></canvas>
                    </div>
                    <div class="space-y-2.5">
                        <template x-for="(dev, idx) in d.visitors_analytics.devices" :key="dev.device">
                            <div class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-2 text-stone-600">
                                    <span class="w-2.5 h-2.5 rounded-full" :style="'background-color:' + ['#111315', '#C5A059', '#64748B'][idx]"></span>
                                    <span x-text="dev.device"></span>
                                </span>
                                <span class="font-semibold text-[#111315] tabular-nums" x-text="dev.pct + '%'"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-stone-100">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 mb-2">Top Traffic Sources</div>
                    <div class="space-y-1.5">
                        <template x-for="ref in d.visitors_analytics.referrers.slice(0, 3)" :key="'mini-' + ref.source">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-stone-600 truncate" x-text="ref.source"></span>
                                <span class="font-medium text-[#111315] tabular-nums" x-text="ref.views + ' (' + ref.pct + '%)'"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Referrers Full List --}}
            <div x-show="audienceTab === 'referrers'" x-cloak class="mt-3 space-y-2.5 flex-1">
                <template x-if="d.visitors_analytics.referrers.length === 0">
                    <div class="py-12 text-center text-xs text-stone-400">No referrer data recorded yet.</div>
                </template>
                <template x-for="ref in d.visitors_analytics.referrers" :key="ref.source">
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-stone-700 truncate" x-text="ref.source"></span>
                            <span class="font-semibold text-[#111315] tabular-nums" x-text="ref.unique_visitors + ' visitors · ' + ref.pct + '%'"></span>
                        </div>
                        <div class="mt-1 h-1.5 w-full bg-stone-100 rounded-full overflow-hidden">
                            <div class="h-full bg-blue-600 rounded-full" :style="'width:' + Math.max(4, ref.pct) + '%'"></div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Browsers & OS --}}
            <div x-show="audienceTab === 'browsers'" x-cloak class="mt-3 space-y-4 flex-1">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 mb-2">Browsers</div>
                    <div class="space-y-1.5">
                        <template x-for="b in d.visitors_analytics.browsers" :key="b.name">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-stone-700" x-text="b.name"></span>
                                <span class="font-semibold text-[#111315] tabular-nums" x-text="b.count + ' (' + b.pct + '%)'"></span>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="pt-3 border-t border-stone-100">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 mb-2">Operating Systems</div>
                    <div class="space-y-1.5">
                        <template x-for="os in d.visitors_analytics.operating_systems" :key="os.name">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-stone-700" x-text="os.name"></span>
                                <span class="font-semibold text-[#111315] tabular-nums" x-text="os.count + ' (' + os.pct + '%)'"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- Row 4: Category Revenue, Customer Intelligence & Inventory Valuation (3 columns) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- 1. Category Performance Chart --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-stone-100">
                    <div>
                        <h2 class="text-sm font-display font-semibold text-[#111315]">Category Performance</h2>
                        <p class="text-[11px] text-stone-400" x-text="d.catalog_and_sales.top_categories.length > 0 ? 'Revenue by category in period' : 'Catalog distribution by category'"></p>
                    </div>
                    <a href="{{ route('admin.categories.index') }}" class="text-[11px] font-medium text-[#A98643] hover:underline">Categories →</a>
                </div>
                <div class="relative h-48 w-full mt-4">
                    <canvas id="categoryBarChart"></canvas>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-stone-100 flex items-center justify-between text-xs">
                <span class="text-stone-500">Shipping Tier Mix</span>
                <div class="flex items-center gap-3 tabular-nums">
                    <span class="text-stone-700"><strong x-text="d.catalog_and_sales.pricing_mix.standard_only"></strong> Std</span>
                    <span class="text-stone-700"><strong x-text="d.catalog_and_sales.pricing_mix.express_only"></strong> Exp</span>
                    <span class="text-stone-700"><strong x-text="d.catalog_and_sales.pricing_mix.both"></strong> Both</span>
                </div>
            </div>
        </div>

        {{-- 2. Customer Segments & Top Buyers --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-5 flex flex-col">
            <div class="flex items-center justify-between pb-3 border-b border-stone-100">
                <div>
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Customer Intelligence</h2>
                    <p class="text-[11px] text-stone-400">Buyer retention & top spenders</p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="text-[11px] font-medium text-[#A98643] hover:underline">All Users →</a>
            </div>

            {{-- Segmentation pills --}}
            <div class="grid grid-cols-3 gap-2 my-3.5 text-center">
                <div class="rounded-lg bg-stone-50 border border-stone-200/70 p-2">
                    <div class="text-sm font-bold text-[#111315] tabular-nums" x-text="d.kpis.customers.active_buyers"></div>
                    <div class="text-[10px] text-stone-500">Buyers</div>
                </div>
                <div class="rounded-lg bg-stone-50 border border-stone-200/70 p-2">
                    <div class="text-sm font-bold text-emerald-700 tabular-nums" x-text="d.kpis.customers.repeat_buyers"></div>
                    <div class="text-[10px] text-stone-500">Repeat (2+)</div>
                </div>
                <a href="{{ route('admin.users.index', ['filter' => 'no_orders']) }}" class="rounded-lg bg-stone-50 border border-stone-200/70 hover:border-amber-300 p-2 transition-colors">
                    <div class="text-sm font-bold text-amber-700 tabular-nums" x-text="d.kpis.customers.zero_order_customers"></div>
                    <div class="text-[10px] text-stone-500">0 Orders</div>
                </a>
            </div>

            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 mb-2">Top Customers by Spend</div>
            <div class="divide-y divide-stone-100 flex-1">
                <template x-if="d.customers_and_activity.top_customers.length === 0">
                    <div class="py-8 text-center text-xs text-stone-400">No customer orders yet.</div>
                </template>
                <template x-for="cust in d.customers_and_activity.top_customers.slice(0, 5)" :key="cust.id">
                    <a :href="cust.edit_url" class="py-2 flex items-center justify-between gap-2 hover:bg-stone-50/70 -mx-2 px-2 rounded-lg transition-colors">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-7 h-7 rounded-full bg-[#111315] text-[#E5C687] flex items-center justify-center text-[10px] font-semibold shrink-0"
                                 x-text="cust.name.slice(0, 2).toUpperCase()"></div>
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-[#111315] truncate" x-text="cust.name"></div>
                                <div class="text-[10px] text-stone-400 truncate" x-text="cust.orders_count + ' orders'"></div>
                            </div>
                        </div>
                        <div class="text-xs font-semibold text-[#111315] tabular-nums shrink-0" x-text="fmtMoney(cust.total_spent) + ' RWF'"></div>
                    </a>
                </template>
            </div>
        </div>

        {{-- 3. Inventory Health & Restock Alerts --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-5 flex flex-col">
            <div class="flex items-center justify-between pb-3 border-b border-stone-100">
                <div>
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Inventory &amp; Stock Health</h2>
                    <p class="text-[11px] text-stone-400">
                        Value: <span class="font-semibold text-stone-700 tabular-nums" x-text="fmtMoney(d.catalog_and_sales.inventory.stock_valuation) + ' RWF'"></span>
                    </p>
                </div>
                <a href="{{ route('admin.products.index', ['stock_status' => 'low_stock']) }}" class="text-[11px] font-medium text-[#A98643] hover:underline">Low Stock →</a>
            </div>

            {{-- Inventory Health Bar --}}
            <div class="my-3.5 space-y-2">
                <div class="flex h-2.5 w-full rounded-full overflow-hidden bg-stone-100">
                    <div class="bg-emerald-600 h-full" :style="'width:' + stockShare(d.catalog_and_sales.inventory.healthy_count) + '%'"></div>
                    <div class="bg-amber-500 h-full" :style="'width:' + stockShare(d.catalog_and_sales.inventory.low_stock_count) + '%'"></div>
                    <div class="bg-rose-600 h-full" :style="'width:' + stockShare(d.catalog_and_sales.inventory.out_of_stock_count) + '%'"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-stone-500 tabular-nums">
                    <span><span class="font-semibold text-emerald-700" x-text="d.catalog_and_sales.inventory.healthy_count"></span> Healthy</span>
                    <span><span class="font-semibold text-amber-600" x-text="d.catalog_and_sales.inventory.low_stock_count"></span> Low (≤5)</span>
                    <span><span class="font-semibold text-rose-600" x-text="d.catalog_and_sales.inventory.out_of_stock_count"></span> Out (0)</span>
                </div>
            </div>

            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 mb-2">Restock Queue</div>
            <div class="divide-y divide-stone-100 flex-1">
                <template x-if="d.catalog_and_sales.inventory.attention_items.length === 0">
                    <div class="py-8 text-center text-xs text-emerald-700 font-medium">
                        <i class="fas fa-circle-check mr-1"></i> All products have healthy stock levels.
                    </div>
                </template>
                <template x-for="item in d.catalog_and_sales.inventory.attention_items" :key="item.id">
                    <a :href="item.edit_url" class="py-2 flex items-center justify-between gap-2 hover:bg-stone-50/70 -mx-2 px-2 rounded-lg transition-colors">
                        <div class="min-w-0">
                            <div class="text-xs font-medium text-[#111315] truncate" x-text="item.name"></div>
                            <div class="text-[10px] text-stone-400" x-text="item.category"></div>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold tabular-nums shrink-0"
                              :class="item.stock <= 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200'"
                              x-text="item.stock <= 0 ? 'Out of stock' : item.stock + ' left'"></span>
                    </a>
                </template>
            </div>
        </div>

    </div>

    {{-- Row 5: Payment Methods, Reviews Rating Distribution, Marketing & FX (3 columns) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Payment Breakdown --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-5">
            <div class="flex items-center justify-between pb-3 border-b border-stone-100">
                <h2 class="text-sm font-display font-semibold text-[#111315]">Payment Methods & Gateway</h2>
                <span class="text-[11px] text-stone-400" x-text="d.period.label"></span>
            </div>

            <div class="mt-3 space-y-2.5">
                <template x-if="d.payments_and_marketing.payment_methods.length === 0">
                    <div class="py-6 text-center text-xs text-stone-400">No payments recorded in this period.</div>
                </template>
                <template x-for="pm in d.payments_and_marketing.payment_methods" :key="pm.method">
                    <div class="flex items-center justify-between text-xs py-1">
                        <div>
                            <span class="font-semibold text-[#111315]" x-text="pm.method"></span>
                            <span class="text-stone-400 ml-1 tabular-nums" x-text="'(' + pm.paid_count + '/' + pm.count + ' paid)'"></span>
                        </div>
                        <span class="font-semibold text-[#111315] tabular-nums" x-text="fmtMoney(pm.amount) + ' RWF'"></span>
                    </div>
                </template>
            </div>

            <div class="mt-4 pt-3 border-t border-stone-100 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-lg bg-emerald-50/70 border border-emerald-200/60 p-2">
                    <div class="text-xs font-bold text-emerald-700 tabular-nums" x-text="d.payments_and_marketing.gateway.success"></div>
                    <div class="text-[10px] text-emerald-700/80">Tx Success</div>
                </div>
                <div class="rounded-lg bg-amber-50/70 border border-amber-200/60 p-2">
                    <div class="text-xs font-bold text-amber-700 tabular-nums" x-text="d.payments_and_marketing.gateway.pending"></div>
                    <div class="text-[10px] text-amber-700/80">Tx Pending</div>
                </div>
                <div class="rounded-lg bg-rose-50/70 border border-rose-200/60 p-2">
                    <div class="text-xs font-bold text-rose-700 tabular-nums" x-text="d.payments_and_marketing.gateway.failed"></div>
                    <div class="text-[10px] text-rose-700/80">Tx Failed</div>
                </div>
            </div>
        </div>

        {{-- Customer Reviews Rating Breakdown --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-5">
            <div class="flex items-center justify-between pb-3 border-b border-stone-100">
                <h2 class="text-sm font-display font-semibold text-[#111315]">Reviews & Sentiment</h2>
                <a href="{{ route('admin.reviews.index') }}" class="text-[11px] font-medium text-[#A98643] hover:underline">Moderate →</a>
            </div>

            <div class="mt-3.5 flex items-center gap-4">
                <div class="text-center px-3 py-2 rounded-xl bg-stone-50 border border-stone-200/70 shrink-0">
                    <div class="text-2xl font-display font-bold text-[#111315] tabular-nums" x-text="d.payments_and_marketing.reviews.avg_rating"></div>
                    <div class="text-[11px] text-[#C5A059]"><i class="fas fa-star"></i> Avg Rating</div>
                    <div class="text-[10px] text-stone-400 tabular-nums mt-0.5" x-text="d.payments_and_marketing.reviews.total + ' reviews'"></div>
                </div>

                <div class="flex-1 space-y-1.5">
                    <template x-for="star in [5, 4, 3, 2, 1]" :key="'star-' + star">
                        <div class="flex items-center gap-2 text-[11px]">
                            <span class="w-6 text-stone-600 font-medium tabular-nums" x-text="star + '★'"></span>
                            <div class="flex-1 h-1.5 bg-stone-100 rounded-full overflow-hidden">
                                <div class="h-full bg-[#C5A059] rounded-full" :style="'width:' + reviewStarShare(star) + '%'"></div>
                            </div>
                            <span class="w-6 text-right text-stone-500 tabular-nums" x-text="d.payments_and_marketing.reviews.breakdown[star] || 0"></span>
                        </div>
                    </template>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-stone-100 flex items-center justify-between text-xs">
                <span class="text-stone-500">Moderation Queue</span>
                <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}"
                   class="font-semibold tabular-nums"
                   :class="d.payments_and_marketing.reviews.pending > 0 ? 'text-amber-700 hover:underline' : 'text-emerald-700'"
                   x-text="d.payments_and_marketing.reviews.pending > 0 ? (d.payments_and_marketing.reviews.pending + ' pending approval') : 'All caught up'"></a>
            </div>
        </div>

        {{-- Marketing & Live Currency Pulse --}}
        <div class="bg-white border border-stone-200/90 rounded-xl p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-stone-100">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Growth, Promos & FX</h2>
                    <a href="{{ route('admin.coupons.index') }}" class="text-[11px] font-medium text-[#A98643] hover:underline">Coupons →</a>
                </div>

                <div class="grid grid-cols-2 gap-2.5 mt-3.5 text-xs">
                    <a href="{{ route('admin.coupons.index') }}" class="p-2.5 rounded-lg bg-stone-50 border border-stone-200/70 hover:border-stone-300 transition-colors">
                        <div class="text-stone-500 text-[11px]">Active Coupons</div>
                        <div class="text-sm font-bold text-[#111315] tabular-nums mt-0.5">
                            <span x-text="d.payments_and_marketing.coupons.active + ' / ' + d.payments_and_marketing.coupons.total"></span>
                        </div>
                        <div class="text-[10px] text-stone-400 tabular-nums" x-text="d.payments_and_marketing.coupons.redemptions + ' redemptions'"></div>
                    </a>

                    <a href="{{ route('admin.banners.index') }}" class="p-2.5 rounded-lg bg-stone-50 border border-stone-200/70 hover:border-stone-300 transition-colors">
                        <div class="text-stone-500 text-[11px]">Live Banners</div>
                        <div class="text-sm font-bold text-[#111315] tabular-nums mt-0.5">
                            <span x-text="d.payments_and_marketing.banners.active + ' / ' + d.payments_and_marketing.banners.total"></span>
                        </div>
                        <div class="text-[10px] text-stone-400 tabular-nums" x-text="d.payments_and_marketing.promotions_active + ' active promos'"></div>
                    </a>

                    <a href="{{ route('admin.newsletter.index') }}" class="p-2.5 rounded-lg bg-stone-50 border border-stone-200/70 hover:border-stone-300 transition-colors">
                        <div class="text-stone-500 text-[11px]">Newsletter List</div>
                        <div class="text-sm font-bold text-[#111315] tabular-nums mt-0.5" x-text="fmtNum(d.kpis.customers.newsletter_total)"></div>
                        <div class="text-[10px] text-emerald-700 tabular-nums" x-text="'+' + d.kpis.customers.newsletter_new + ' in period'"></div>
                    </a>

                    <div class="p-2.5 rounded-lg bg-stone-50 border border-stone-200/70">
                        <div class="text-stone-500 text-[11px]">Catalog Scope</div>
                        <div class="text-sm font-bold text-[#111315] tabular-nums mt-0.5" x-text="d.catalog_and_sales.inventory.total_products + ' SKUs'"></div>
                        <div class="text-[10px] text-stone-400 tabular-nums" x-text="d.catalog_and_sales.brands_count + ' brands · ' + d.catalog_and_sales.categories_count + ' cats'"></div>
                    </div>
                </div>
            </div>

            {{-- FX Rates Snapshot --}}
            <template x-if="d.payments_and_marketing.fx_rates.length > 0">
                <div class="mt-3.5 pt-3 border-t border-stone-100">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-stone-400 mb-1.5">Active FX Rates (Base RWF)</div>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="fx in d.payments_and_marketing.fx_rates" :key="fx.currency">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-stone-100 text-[11px] font-mono text-stone-700">
                                <strong x-text="'1 ' + fx.currency"></strong> = <span x-text="fmtNum(fx.inverse) + ' RWF'"></span>
                            </span>
                        </template>
                    </div>
                </div>
            </template>
        </div>

    </div>

    {{-- Row 6: Operations & Live Stream (7 cols + 5 cols) --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">

        {{-- Left: Recent Orders / Needs Action --}}
        <div class="xl:col-span-7 bg-white border border-stone-200/90 rounded-xl overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <button type="button"
                            @click="ordersTab = 'recent'"
                            :class="ordersTab === 'recent' ? 'bg-[#111315] text-white' : 'bg-stone-100 text-stone-600 hover:text-[#111315]'"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Recent Orders
                    </button>
                    <button type="button"
                            @click="ordersTab = 'action'"
                            :class="ordersTab === 'action' ? 'bg-[#111315] text-white' : 'bg-stone-100 text-stone-600 hover:text-[#111315]'"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        <span>Needs Action</span>
                        <span class="px-1.5 py-0.2 rounded bg-amber-500/20 text-amber-300 text-[10px] font-bold tabular-nums"
                              :class="ordersTab === 'action' ? 'bg-amber-500/30 text-amber-200' : 'bg-amber-100 text-amber-800'"
                              x-text="d.customers_and_activity.needs_action_orders.length"></span>
                    </button>
                </div>

                <a href="{{ route('admin.orders.index') }}" class="text-xs font-medium text-[#A98643] hover:underline">
                    View all orders →
                </a>
            </div>

            <div class="overflow-x-auto flex-1">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="border-b border-stone-100 bg-stone-50/70 text-[11px] font-semibold uppercase tracking-wider text-stone-400">
                            <th class="text-left py-2.5 px-4">Order</th>
                            <th class="text-left py-2.5 px-4">Customer</th>
                            <th class="text-left py-2.5 px-4">Status</th>
                            <th class="text-left py-2.5 px-4">Payment</th>
                            <th class="text-right py-2.5 px-4">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <template x-if="currentOrdersList().length === 0">
                            <tr>
                                <td colspan="5" class="py-12 text-center text-stone-400">No orders in this queue.</td>
                            </tr>
                        </template>
                        <template x-for="ord in currentOrdersList()" :key="ordersTab + '-' + ord.id">
                            <tr class="hover:bg-stone-50/80 transition-colors">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <a :href="ord.url" class="font-mono font-semibold text-[#111315] hover:text-[#A98643]" x-text="ord.display_id"></a>
                                    <div class="text-[10px] text-stone-400" x-text="ord.date + ' · ' + ord.items_count + ' items'"></div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-[#111315] truncate max-w-[170px]" x-text="ord.customer_name"></div>
                                    <div class="text-[10px] text-stone-400 truncate max-w-[170px]" x-text="ord.customer_email || '—'"></div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wide"
                                          :class="orderBadgeClass(ord.status)"
                                          x-text="ord.status_label"></span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 text-[11px] font-medium"
                                          :class="ord.is_paid ? 'text-emerald-700' : 'text-rose-600'">
                                        <i class="fas" :class="ord.is_paid ? 'fa-check-circle' : 'fa-clock'"></i>
                                        <span x-text="ord.is_paid ? 'Paid' : 'Unpaid'"></span>
                                    </span>
                                    <template x-if="ord.shipping_cost > 0">
                                        <div class="text-[10px]" :class="ord.shipping_paid ? 'text-emerald-600' : 'text-amber-600'"
                                             x-text="'DHL ' + (ord.shipping_paid ? 'paid' : 'due')"></div>
                                    </template>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap font-semibold text-[#111315] tabular-nums">
                                    <span x-text="fmtMoney(ord.total)"></span>
                                    <span class="text-[10px] text-stone-400 font-normal">RWF</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Right: Best Sellers, Activity Log & Live Visitors Stream --}}
        <div class="xl:col-span-5 bg-white border border-stone-200/90 rounded-xl overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5">
                    <button type="button"
                            @click="intelTab = 'sellers'"
                            :class="intelTab === 'sellers' ? 'bg-[#111315] text-white' : 'bg-stone-100 text-stone-600'"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Top Sellers
                    </button>
                    <button type="button"
                            @click="intelTab = 'activity'"
                            :class="intelTab === 'activity' ? 'bg-[#111315] text-white' : 'bg-stone-100 text-stone-600'"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Activity
                    </button>
                    <button type="button"
                            @click="intelTab = 'visitors'"
                            :class="intelTab === 'visitors' ? 'bg-[#111315] text-white' : 'bg-stone-100 text-stone-600'"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-medium transition-colors">
                        Live Visits
                    </button>
                </div>
                <a href="{{ route('admin.products.index') }}" class="text-xs font-medium text-[#A98643] hover:underline">Catalog →</a>
            </div>

            {{-- Tab 1: Top Sellers --}}
            <div x-show="intelTab === 'sellers'" class="divide-y divide-stone-100 flex-1">
                <template x-if="d.catalog_and_sales.top_products.length === 0">
                    <div class="p-10 text-center text-xs text-stone-400">No product sales recorded yet.</div>
                </template>
                <template x-for="prod in d.catalog_and_sales.top_products" :key="'best-' + prod.id">
                    <a :href="prod.edit_url" class="px-5 py-3 flex items-center gap-3.5 hover:bg-stone-50/70 transition-colors">
                        <img :src="prod.image_url" :alt="prod.name" class="w-10 h-10 rounded-lg object-cover border border-stone-200 bg-stone-50 shrink-0">
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-semibold text-[#111315] truncate" x-text="prod.name"></div>
                            <div class="text-[11px] text-stone-400 mt-0.5 flex items-center gap-2">
                                <span x-text="prod.category"></span>
                                <span>·</span>
                                <span :class="prod.stock <= 5 ? 'text-amber-600 font-medium' : ''" x-text="'Stock: ' + prod.stock"></span>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-xs font-bold text-[#111315] tabular-nums" x-text="fmtNum(prod.units_sold) + ' sold'"></div>
                            <div class="text-[10px] text-emerald-700 font-medium tabular-nums" x-show="prod.revenue > 0" x-text="fmtMoney(prod.revenue) + ' RWF'"></div>
                        </div>
                    </a>
                </template>
            </div>

            {{-- Tab 2: Recent Activity --}}
            <div x-show="intelTab === 'activity'" x-cloak class="divide-y divide-stone-100 flex-1">
                <template x-if="d.customers_and_activity.recent_activity.length === 0">
                    <div class="p-10 text-center text-xs text-stone-400">No recent store activity yet.</div>
                </template>
                <template x-for="(act, idx) in d.customers_and_activity.recent_activity" :key="'act-' + idx">
                    <a :href="act.url" class="px-5 py-3 flex items-start gap-3 hover:bg-stone-50/70 transition-colors">
                        <div class="w-7 h-7 rounded-lg bg-stone-100 text-stone-600 flex items-center justify-center shrink-0 mt-0.5">
                            <i class="fas text-[11px]" :class="act.icon"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-medium text-[#111315] truncate" x-text="act.title"></div>
                            <div class="text-[11px] text-stone-400 truncate" x-text="act.subtitle"></div>
                        </div>
                        <span class="text-[10px] text-stone-400 whitespace-nowrap shrink-0" x-text="act.time_ago"></span>
                    </a>
                </template>
            </div>

            {{-- Tab 3: Live Visitors Stream --}}
            <div x-show="intelTab === 'visitors'" x-cloak class="divide-y divide-stone-100 flex-1">
                <template x-if="d.visitors_analytics.recent_visitors.length === 0">
                    <div class="p-10 text-center text-xs text-stone-400">No live page visits recorded yet.</div>
                </template>
                <template x-for="(vis, idx) in d.visitors_analytics.recent_visitors" :key="'vis-' + idx">
                    <div class="px-5 py-2.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-[11px] font-medium text-[#111315] truncate" x-text="vis.path"></span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-stone-100 text-stone-500" x-text="vis.page_type"></span>
                            </div>
                            <div class="text-[10px] text-stone-400 mt-0.5">
                                <span x-text="vis.user_name"></span> ·
                                <span x-text="vis.device + ' / ' + vis.browser"></span> ·
                                <span x-text="vis.source"></span>
                            </div>
                        </div>
                        <span class="text-[10px] text-stone-400 whitespace-nowrap shrink-0" x-text="vis.time_ago"></span>
                    </div>
                </template>
            </div>
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    // Keep Chart.js instances outside Alpine's reactive proxy
    const dhbCharts = {
        main: null,
        hourly: null,
        devices: null,
        categories: null,
    };

    function executiveDashboard(initialRange) {
        return {
            d: @json($analytics),
            range: initialRange || '30d',
            loading: false,
            mainChartMode: 'revenue',
            pagesTab: 'pages',
            audienceTab: 'devices',
            ordersTab: 'recent',
            intelTab: 'sellers',

            init() {
                Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
                Chart.defaults.color = '#78716C';
                this.$nextTick(() => {
                    this.renderAllCharts();
                });
            },

            setRange(nextRange) {
                if (this.range === nextRange && !this.loading) return;
                this.range = nextRange;
                const url = new URL(window.location.href);
                url.searchParams.set('range', nextRange);
                window.history.replaceState({}, '', url);
                this.fetchRange(nextRange);
            },

            async fetchRange(rangeKey) {
                this.loading = true;
                try {
                    const res = await fetch(`{{ route('admin.api.analytics') }}?range=${encodeURIComponent(rangeKey)}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        this.d = await res.json();
                        this.$nextTick(() => {
                            this.renderAllCharts();
                        });
                    }
                } catch (err) {
                    console.error('Failed to load analytics:', err);
                } finally {
                    this.loading = false;
                }
            },

            setMainChartMode(mode) {
                this.mainChartMode = mode;
                this.renderMainChart();
            },

            renderAllCharts() {
                this.renderMainChart();
                this.renderHourlyChart();
                this.renderDeviceChart();
                this.renderCategoryChart();
            },

            renderMainChart() {
                const canvas = document.getElementById('mainPerformanceChart');
                if (!canvas) return;
                if (dhbCharts.main) {
                    dhbCharts.main.destroy();
                    dhbCharts.main = null;
                }

                const ts = this.d.charts.timeseries;
                let datasets = [];
                let yLeftTitle = 'RWF';
                let yRightTitle = 'Orders';

                if (this.mainChartMode === 'revenue') {
                    datasets = [
                        {
                            type: 'bar',
                            label: 'Gross Revenue (RWF)',
                            data: ts.revenue,
                            backgroundColor: 'rgba(17, 19, 21, 0.85)',
                            borderRadius: 4,
                            barPercentage: 0.55,
                            yAxisID: 'y',
                        },
                        {
                            type: 'line',
                            label: 'Paid Revenue (RWF)',
                            data: ts.paid_revenue,
                            borderColor: '#C5A059',
                            backgroundColor: 'rgba(197, 160, 89, 0.14)',
                            borderWidth: 2,
                            tension: 0.35,
                            pointRadius: 2,
                            fill: true,
                            yAxisID: 'y',
                        },
                        {
                            type: 'line',
                            label: 'Orders',
                            data: ts.orders,
                            borderColor: '#2563EB',
                            borderWidth: 2,
                            borderDash: [4, 4],
                            tension: 0.35,
                            pointRadius: 2,
                            yAxisID: 'y1',
                        },
                    ];
                } else if (this.mainChartMode === 'traffic') {
                    yLeftTitle = 'Traffic';
                    datasets = [
                        {
                            type: 'line',
                            label: 'Page Views',
                            data: ts.page_views,
                            borderColor: '#2563EB',
                            backgroundColor: 'rgba(37, 99, 235, 0.10)',
                            borderWidth: 2,
                            tension: 0.35,
                            fill: true,
                            pointRadius: 2,
                            yAxisID: 'y',
                        },
                        {
                            type: 'bar',
                            label: 'Unique Visitors',
                            data: ts.visitors,
                            backgroundColor: 'rgba(197, 160, 89, 0.85)',
                            borderRadius: 4,
                            barPercentage: 0.55,
                            yAxisID: 'y',
                        },
                        {
                            type: 'line',
                            label: 'Orders',
                            data: ts.orders,
                            borderColor: '#059669',
                            borderWidth: 2,
                            tension: 0.35,
                            pointRadius: 2,
                            yAxisID: 'y1',
                        },
                    ];
                } else {
                    yLeftTitle = 'Signups';
                    datasets = [
                        {
                            type: 'bar',
                            label: 'New Customer Signups',
                            data: ts.new_users,
                            backgroundColor: 'rgba(5, 150, 105, 0.82)',
                            borderRadius: 4,
                            barPercentage: 0.55,
                            yAxisID: 'y',
                        },
                        {
                            type: 'line',
                            label: 'Orders Placed',
                            data: ts.orders,
                            borderColor: '#111315',
                            borderWidth: 2,
                            tension: 0.35,
                            pointRadius: 3,
                            yAxisID: 'y1',
                        },
                    ];
                }

                dhbCharts.main = new Chart(canvas, {
                    data: { labels: ts.labels, datasets },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: {
                                position: 'top',
                                align: 'end',
                                labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, font: { size: 11 } },
                            },
                            tooltip: {
                                backgroundColor: '#111315',
                                padding: 10,
                                cornerRadius: 8,
                            },
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                border: { display: false },
                                ticks: { maxTicksLimit: 12, font: { size: 11 } },
                            },
                            y: {
                                beginAtZero: true,
                                border: { display: false },
                                grid: { color: '#F1F0EE' },
                                title: { display: false, text: yLeftTitle },
                                ticks: {
                                    font: { size: 11 },
                                    callback: (val) => this.mainChartMode === 'revenue' ? this.fmtCompact(val) : val,
                                },
                            },
                            y1: {
                                position: 'right',
                                beginAtZero: true,
                                border: { display: false },
                                grid: { drawOnChartArea: false },
                                title: { display: false, text: yRightTitle },
                                ticks: { precision: 0, font: { size: 11 } },
                            },
                        },
                    },
                });
            },

            renderHourlyChart() {
                const canvas = document.getElementById('hourlyTrafficChart');
                if (!canvas) return;
                if (dhbCharts.hourly) {
                    dhbCharts.hourly.destroy();
                    dhbCharts.hourly = null;
                }

                const labels = Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0'));
                const values = this.d.visitors_analytics.hourly_activity || Array(24).fill(0);

                dhbCharts.hourly = new Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Views',
                            data: values,
                            backgroundColor: values.map(v => v > 0 ? '#111315' : '#E7E5E4'),
                            borderRadius: 3,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false }, border: { display: false }, ticks: { maxTicksLimit: 8, font: { size: 10 } } },
                            y: { beginAtZero: true, border: { display: false }, grid: { color: '#F5F5F4' }, ticks: { precision: 0, maxTicksLimit: 4, font: { size: 10 } } },
                        },
                    },
                });
            },

            renderDeviceChart() {
                const canvas = document.getElementById('deviceDoughnutChart');
                if (!canvas) return;
                if (dhbCharts.devices) {
                    dhbCharts.devices.destroy();
                    dhbCharts.devices = null;
                }

                const devs = this.d.visitors_analytics.devices || [];
                const total = devs.reduce((s, x) => s + x.count, 0);

                dhbCharts.devices = new Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: total > 0 ? devs.map(x => x.device) : ['No Data'],
                        datasets: [{
                            data: total > 0 ? devs.map(x => x.count) : [1],
                            backgroundColor: total > 0 ? ['#111315', '#C5A059', '#64748B'] : ['#E7E5E4'],
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '70%',
                        plugins: {
                            legend: { display: false },
                            tooltip: { enabled: total > 0 },
                        },
                    },
                });
            },

            renderCategoryChart() {
                const canvas = document.getElementById('categoryBarChart');
                if (!canvas) return;
                if (dhbCharts.categories) {
                    dhbCharts.categories.destroy();
                    dhbCharts.categories = null;
                }

                const salesCats = this.d.catalog_and_sales.top_categories || [];
                const distCats = this.d.catalog_and_sales.category_distribution || [];
                const hasSales = salesCats.length > 0;

                const labels = hasSales ? salesCats.map(c => c.name) : distCats.map(c => c.name);
                const values = hasSales ? salesCats.map(c => c.revenue) : distCats.map(c => c.products_count);

                dhbCharts.categories = new Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels: labels.length ? labels : ['No Categories'],
                        datasets: [{
                            label: hasSales ? 'Revenue (RWF)' : 'Products',
                            data: values.length ? values : [0],
                            backgroundColor: '#C5A059',
                            borderRadius: 4,
                            barThickness: 14,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: {
                                beginAtZero: true,
                                border: { display: false },
                                grid: { color: '#F5F5F4' },
                                ticks: {
                                    font: { size: 10 },
                                    callback: (val) => hasSales ? this.fmtCompact(val) : val,
                                },
                            },
                            y: {
                                border: { display: false },
                                grid: { display: false },
                                ticks: { font: { size: 11 } },
                            },
                        },
                    },
                });
            },

            sparklinePath(values, width, height) {
                if (!Array.isArray(values) || values.length === 0) {
                    return `M 0 ${height - 2} L ${width} ${height - 2}`;
                }
                const max = Math.max(...values);
                const min = Math.min(...values);
                if (max === min) {
                    const y = max === 0 ? height - 2 : height / 2;
                    return `M 0 ${y} L ${width} ${y}`;
                }
                const step = values.length > 1 ? width / (values.length - 1) : width;
                return values.map((v, i) => {
                    const x = (i * step).toFixed(1);
                    const y = (height - 2 - ((v - min) / (max - min)) * (height - 4)).toFixed(1);
                    return (i === 0 ? 'M' : 'L') + ' ' + x + ' ' + y;
                }).join(' ');
            },

            funnelWidth(count) {
                const max = Math.max(...(this.d.funnel || []).map(f => f.count), 1);
                return Math.round((count / max) * 100);
            },

            pipelineShare(count) {
                const total = (this.d.orders_pipeline || []).reduce((s, p) => s + p.count, 0);
                return total > 0 ? Math.max(2, Math.round((count / total) * 100)) : 0;
            },

            visitorShare(count) {
                const total = this.d.kpis.visitors.unique_visitors || 0;
                return total > 0 ? Math.round((count / total) * 100) : 0;
            },

            stockShare(count) {
                const total = this.d.catalog_and_sales.inventory.total_products || 0;
                return total > 0 ? Math.round((count / total) * 100) : 0;
            },

            reviewStarShare(star) {
                const total = this.d.payments_and_marketing.reviews.total || 0;
                const count = this.d.payments_and_marketing.reviews.breakdown[star] || 0;
                return total > 0 ? Math.round((count / total) * 100) : 0;
            },

            currentOrdersList() {
                return this.ordersTab === 'action'
                    ? (this.d.customers_and_activity.needs_action_orders || [])
                    : (this.d.customers_and_activity.recent_orders || []);
            },

            orderBadgeClass(status) {
                const map = {
                    pending: 'bg-amber-50 text-amber-800 border border-amber-200',
                    pending_payment: 'bg-amber-50 text-amber-800 border border-amber-200',
                    confirmed: 'bg-blue-50 text-blue-700 border border-blue-200',
                    paid: 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                    processing: 'bg-indigo-50 text-indigo-700 border border-indigo-200',
                    shipped: 'bg-violet-50 text-violet-700 border border-violet-200',
                    out_for_delivery: 'bg-orange-50 text-orange-700 border border-orange-200',
                    completed: 'bg-emerald-50 text-emerald-800 border border-emerald-200',
                    delivered: 'bg-emerald-50 text-emerald-800 border border-emerald-200',
                    cancelled: 'bg-rose-50 text-rose-700 border border-rose-200',
                    failed: 'bg-rose-50 text-rose-700 border border-rose-200',
                    refunded: 'bg-stone-100 text-stone-700 border border-stone-200',
                };
                return map[status] || 'bg-stone-100 text-stone-700 border border-stone-200';
            },

            fmtMoney(val) {
                return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(Number(val || 0));
            },

            fmtNum(val) {
                return new Intl.NumberFormat('en-US').format(Number(val || 0));
            },

            fmtCompact(val) {
                const n = Number(val || 0);
                if (n >= 1000000) return (n / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
                if (n >= 1000) return (n / 1000).toFixed(1).replace(/\.0$/, '') + 'k';
                return String(Math.round(n));
            },

            fmtDelta(delta) {
                if (delta === null || delta === undefined) return '—';
                const num = Number(delta);
                const sign = num > 0 ? '+' : '';
                return `${sign}${num}% vs prev`;
            },

            deltaClass(delta) {
                const num = Number(delta || 0);
                if (num > 0) return 'text-emerald-700';
                if (num < 0) return 'text-rose-600';
                return 'text-stone-400';
            },
        };
    }
</script>
@endpush
