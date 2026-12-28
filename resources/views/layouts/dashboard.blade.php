<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Admin') — Diva House Beauty</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Favicon --}}
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/icons/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/images/icons/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/images/icons/apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        display: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
                    },
                    colors: {
                        'diva-gold': '#C5A059',
                        'diva-gold-dark': '#A98643',
                        'obsidian': '#0F1115',
                        'alabaster': '#F7F7F5',
                    }
                }
            }
        }
    </script>

    {{-- Alpine.js --}}
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <style>
        [x-cloak] { display: none !important; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.12); border-radius: 9999px; }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.22); }
    </style>

    @stack('head')
    @stack('styles')
</head>

@php
    $user = auth()->user();
    $isAdmin = $user && $user->role === 'admin';
    $badges = $adminBadges ?? [
        'open_orders' => 0,
        'low_stock' => 0,
        'pending_reviews' => 0,
        'unread_messages' => 0,
        'live_visitors' => 0,
        'total_alerts' => 0,
    ];

    $navGroups = [];
    if ($isAdmin) {
        $navGroups = [
            [
                'heading' => 'Overview',
                'items' => [
                    [
                        'label' => 'Executive Dashboard',
                        'short' => 'Dashboard',
                        'icon' => 'fa-chart-line',
                        'url' => route('admin.dashboard'),
                        'active' => request()->routeIs('admin.dashboard') || request()->routeIs('dashboard'),
                    ],
                ],
            ],
            [
                'heading' => 'Sales & Audience',
                'items' => [
                    [
                        'label' => 'Orders',
                        'icon' => 'fa-bag-shopping',
                        'url' => route('admin.orders.index'),
                        'active' => request()->routeIs('admin.orders.*'),
                        'badge' => $badges['open_orders'] > 0 ? $badges['open_orders'] : null,
                        'badgeTone' => 'amber',
                    ],
                    [
                        'label' => 'Users & Customers',
                        'icon' => 'fa-users',
                        'url' => route('admin.users.index'),
                        'active' => request()->routeIs('admin.users.*'),
                    ],
                    [
                        'label' => 'Reviews',
                        'icon' => 'fa-star',
                        'url' => route('admin.reviews.index'),
                        'active' => request()->routeIs('admin.reviews.*'),
                        'badge' => $badges['pending_reviews'] > 0 ? $badges['pending_reviews'] : null,
                        'badgeTone' => 'gold',
                    ],
                ],
            ],
            [
                'heading' => 'Finance & Payouts',
                'items' => [
                    [
                        'label' => 'Wallet Withdraw',
                        'icon' => 'fa-wallet',
                        'url' => \Illuminate\Support\Facades\Route::has('admin.withdraw.index')
                            ? route('admin.withdraw.index')
                            : url('/admin/withdraw'),
                        'active' => request()->routeIs('admin.withdraw.*'),
                    ],
                ],
            ],
            [
                'heading' => 'Catalog & Inventory',
                'items' => [
                    [
                        'label' => 'Products',
                        'icon' => 'fa-box-open',
                        'url' => route('admin.products.index'),
                        'active' => request()->routeIs('admin.products.*') && !request()->routeIs('admin.products.import*'),
                        'badge' => $badges['low_stock'] > 0 ? $badges['low_stock'] : null,
                        'badgeTone' => 'rose',
                    ],
                    [
                        'label' => 'Categories',
                        'icon' => 'fa-tags',
                        'url' => route('admin.categories.index'),
                        'active' => request()->routeIs('admin.categories.*'),
                    ],
                    [
                        'label' => 'Brands',
                        'icon' => 'fa-layer-group',
                        'url' => route('admin.brands.index'),
                        'active' => request()->routeIs('admin.brands.*'),
                    ],
                    [
                        'label' => 'Bulk Image OCR',
                        'icon' => 'fa-wand-magic-sparkles',
                        'url' => route('admin.bulk-import.index'),
                        'active' => request()->routeIs('admin.bulk-import.*'),
                    ],
                    [
                        'label' => 'CSV / Excel Import',
                        'icon' => 'fa-file-csv',
                        'url' => route('admin.products.import'),
                        'active' => request()->routeIs('admin.products.import*'),
                    ],
                ],
            ],
            [
                'heading' => 'Growth & Storefront',
                'items' => [
                    [
                        'label' => 'Coupons & Discounts',
                        'icon' => 'fa-ticket',
                        'url' => route('admin.coupons.index'),
                        'active' => request()->routeIs('admin.coupons.*'),
                    ],
                    [
                        'label' => 'Ad Banners',
                        'icon' => 'fa-panorama',
                        'url' => route('admin.banners.index'),
                        'active' => request()->routeIs('admin.banners.*'),
                    ],
                    [
                        'label' => 'Newsletter',
                        'icon' => 'fa-paper-plane',
                        'url' => route('admin.newsletter.index'),
                        'active' => request()->routeIs('admin.newsletter.*'),
                    ],
                ],
            ],
        ];
    } else {
        $navGroups = [
            [
                'heading' => 'Account',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'fa-house',
                        'url' => route('dashboard'),
                        'active' => request()->routeIs('dashboard'),
                    ],
                    [
                        'label' => 'My Orders',
                        'icon' => 'fa-bag-shopping',
                        'url' => route('orders.index'),
                        'active' => request()->routeIs('orders.*'),
                    ],
                    [
                        'label' => 'My Addresses',
                        'icon' => 'fa-location-dot',
                        'url' => route('address.index'),
                        'active' => request()->routeIs('address.*'),
                    ],
                ],
            ],
        ];
    }

    $initials = collect(explode(' ', trim((string) ($user->name ?? 'AD'))))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp

<body class="h-full bg-[#F7F7F5] text-[#111315] antialiased selection:bg-[#C5A059]/20 selection:text-[#111315]"
      x-data="adminShell()"
      @keydown.window.ctrl.k.prevent="openSearch()"
      @keydown.window.meta.k.prevent="openSearch()"
      @keydown.window.escape="searchOpen = false; notifOpen = false; userMenuOpen = false">

<div class="flex min-h-screen">

    {{-- Desktop Sidebar --}}
    <aside class="hidden lg:flex lg:flex-shrink-0 transition-all duration-200 ease-out"
           :class="sidebarCollapsed ? 'w-[74px]' : 'w-64'">
        <div class="fixed inset-y-0 left-0 z-30 flex flex-col bg-[#0F1115] text-zinc-300 border-r border-zinc-800/80 transition-all duration-200 ease-out"
             :class="sidebarCollapsed ? 'w-[74px]' : 'w-64'">

            {{-- Brand Header --}}
            <div class="flex items-center justify-between h-16 px-4 border-b border-zinc-800/80 shrink-0">
                <a href="{{ $isAdmin ? route('admin.dashboard') : route('dashboard') }}"
                   class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-[#181B22] border border-[#C5A059]/40 flex items-center justify-center shrink-0 overflow-hidden">
                        <img src="{{ asset('assets/images/logo-icon.png') }}"
                             alt="Diva House"
                             class="w-6 h-6 object-contain"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <span class="hidden text-xs font-display font-bold text-[#C5A059] tracking-tight">DH</span>
                    </div>
                    <div class="min-w-0" x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms>
                        <div class="text-sm font-display font-semibold text-white tracking-tight truncate">Diva House</div>
                        <div class="text-[11px] font-medium text-[#C5A059] tracking-wide uppercase">
                            {{ $isAdmin ? 'Commerce Suite' : 'Client Portal' }}
                        </div>
                    </div>
                </a>

                <button type="button"
                        @click="toggleCollapse()"
                        x-show="!sidebarCollapsed"
                        class="p-1.5 rounded-md text-zinc-500 hover:text-white hover:bg-zinc-800/80 transition-colors"
                        title="Collapse sidebar">
                    <i class="fas fa-angles-left text-xs"></i>
                </button>
            </div>

            {{-- Live Store Status Pill (Admin) --}}
            @if($isAdmin)
                <div class="px-3 pt-3 pb-1 shrink-0" x-show="!sidebarCollapsed">
                    <a href="{{ url('/') }}" target="_blank"
                       class="flex items-center justify-between px-3 py-2 rounded-lg bg-[#161920] border border-zinc-800/90 hover:border-[#C5A059]/40 transition-colors group">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="relative flex h-2 w-2 shrink-0">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                            </span>
                            <span class="text-xs font-medium text-zinc-300 group-hover:text-white truncate">Live Storefront</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[11px] text-zinc-400 shrink-0">
                            @if($badges['live_visitors'] > 0)
                                <span class="font-mono text-emerald-400 tabular-nums">{{ $badges['live_visitors'] }}</span>
                            @endif
                            <i class="fas fa-arrow-up-right-from-square text-[10px] text-zinc-500 group-hover:text-[#C5A059]"></i>
                        </div>
                    </a>
                </div>
            @endif

            {{-- Navigation Groups --}}
            <nav class="flex-1 overflow-y-auto sidebar-scroll px-3 py-3 space-y-5">
                @foreach($navGroups as $group)
                    <div>
                        <div x-show="!sidebarCollapsed"
                             class="px-2.5 mb-1.5 text-[10px] font-semibold uppercase tracking-[0.12em] text-zinc-500">
                            {{ $group['heading'] }}
                        </div>
                        <div x-show="sidebarCollapsed" class="my-2 border-t border-zinc-800/80"></div>

                        <div class="space-y-0.5">
                            @foreach($group['items'] as $item)
                                @php
                                    $isActive = $item['active'] ?? false;
                                    $badgeToneClass = match($item['badgeTone'] ?? 'zinc') {
                                        'amber' => 'bg-amber-500/15 text-amber-300 border border-amber-500/30',
                                        'rose' => 'bg-rose-500/15 text-rose-300 border border-rose-500/30',
                                        'gold' => 'bg-[#C5A059]/20 text-[#E5C687] border border-[#C5A059]/30',
                                        default => 'bg-zinc-700 text-zinc-200',
                                    };
                                @endphp
                                <a href="{{ $item['url'] }}"
                                   title="{{ $item['label'] }}"
                                   class="relative flex items-center rounded-lg px-2.5 py-2 text-[13px] font-medium transition-colors group
                                          {{ $isActive
                                                ? 'bg-[#1A1D24] text-white border border-zinc-700/70'
                                                : 'text-zinc-400 hover:text-zinc-100 hover:bg-[#161920] border border-transparent' }}"
                                   :class="sidebarCollapsed ? 'justify-center px-0' : 'gap-3'">

                                    @if($isActive)
                                        <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r-full bg-[#C5A059]"></span>
                                    @endif

                                    <i class="fas {{ $item['icon'] }} w-4 text-center text-[13px] shrink-0
                                              {{ $isActive ? 'text-[#C5A059]' : 'text-zinc-500 group-hover:text-zinc-300' }}"></i>

                                    <span x-show="!sidebarCollapsed" class="truncate flex-1">
                                        {{ $item['label'] }}
                                    </span>

                                    @if(!empty($item['badge']))
                                        <span x-show="!sidebarCollapsed"
                                              class="ml-auto px-1.5 py-0.5 text-[10px] font-semibold rounded-md tabular-nums {{ $badgeToneClass }}">
                                            {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                                        </span>
                                        <span x-show="sidebarCollapsed"
                                              class="absolute top-1.5 right-2 w-1.5 h-1.5 rounded-full bg-[#C5A059]"></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            {{-- Expand button when collapsed --}}
            <div class="px-3 py-2 border-t border-zinc-800/80" x-show="sidebarCollapsed">
                <button type="button"
                        @click="toggleCollapse()"
                        class="w-full flex items-center justify-center py-2 rounded-lg text-zinc-400 hover:text-white hover:bg-zinc-800/80 transition-colors"
                        title="Expand sidebar">
                    <i class="fas fa-angles-right text-xs"></i>
                </button>
            </div>

            {{-- User Footer --}}
            <div class="border-t border-zinc-800/80 p-3 shrink-0 bg-[#0C0D11]">
                <div class="flex items-center gap-2.5" :class="sidebarCollapsed ? 'justify-center' : ''">
                    <div class="w-8 h-8 rounded-full bg-[#1C2029] border border-[#C5A059]/40 flex items-center justify-center text-xs font-semibold text-[#E5C687] shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0 flex-1" x-show="!sidebarCollapsed">
                        <div class="text-xs font-semibold text-white truncate">{{ $user->name }}</div>
                        <div class="text-[11px] text-zinc-500 truncate">{{ $user->email }}</div>
                    </div>
                    <a x-show="!sidebarCollapsed"
                       href="{{ route('logout') }}"
                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                       class="p-1.5 rounded-md text-zinc-500 hover:text-rose-400 hover:bg-zinc-800/70 transition-colors"
                       title="Log out">
                        <i class="fas fa-right-from-bracket text-xs"></i>
                    </a>
                </div>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">@csrf</form>
            </div>
        </div>
    </aside>

    {{-- Mobile Sidebar Drawer --}}
    <div class="lg:hidden relative z-50" x-show="sidebarOpen" x-cloak>
        <div class="fixed inset-0 bg-black/50 backdrop-blur-[2px]"
             @click="sidebarOpen = false"
             x-show="sidebarOpen"
             x-transition.opacity.duration.200ms></div>

        <div class="fixed inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-[#0F1115] text-zinc-300 border-r border-zinc-800 shadow-2xl"
             x-show="sidebarOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="-translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="-translate-x-full">

            <div class="flex items-center justify-between h-16 px-4 border-b border-zinc-800/80">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-[#181B22] border border-[#C5A059]/40 flex items-center justify-center">
                        <span class="text-xs font-display font-bold text-[#C5A059]">DH</span>
                    </div>
                    <div>
                        <div class="text-sm font-display font-semibold text-white">Diva House</div>
                        <div class="text-[10px] text-[#C5A059] uppercase tracking-wider">{{ $isAdmin ? 'Commerce Suite' : 'Client Portal' }}</div>
                    </div>
                </div>
                <button type="button" @click="sidebarOpen = false" class="p-2 text-zinc-400 hover:text-white" aria-label="Close sidebar">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto sidebar-scroll px-3 py-4 space-y-5">
                @if($isAdmin)
                    <a href="{{ url('/') }}" target="_blank"
                       class="flex items-center justify-between px-3 py-2 rounded-lg bg-[#161920] border border-zinc-800 text-xs font-medium text-zinc-200">
                        <span class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            View Live Storefront
                        </span>
                        <i class="fas fa-arrow-up-right-from-square text-[10px] text-zinc-500"></i>
                    </a>
                @endif

                @foreach($navGroups as $group)
                    <div>
                        <div class="px-2.5 mb-1.5 text-[10px] font-semibold uppercase tracking-[0.12em] text-zinc-500">
                            {{ $group['heading'] }}
                        </div>
                        <div class="space-y-0.5">
                            @foreach($group['items'] as $item)
                                @php
                                    $isActive = $item['active'] ?? false;
                                @endphp
                                <a href="{{ $item['url'] }}"
                                   class="flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] font-medium transition-colors
                                          {{ $isActive ? 'bg-[#1A1D24] text-white border border-zinc-700/70' : 'text-zinc-400 hover:text-white hover:bg-[#161920]' }}">
                                    <i class="fas {{ $item['icon'] }} w-4 text-center {{ $isActive ? 'text-[#C5A059]' : 'text-zinc-500' }}"></i>
                                    <span class="flex-1 truncate">{{ $item['label'] }}</span>
                                    @if(!empty($item['badge']))
                                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-[#C5A059]/20 text-[#E5C687] tabular-nums">
                                            {{ $item['badge'] }}
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-zinc-800/80 p-3">
                <a href="{{ route('logout') }}"
                   onclick="event.preventDefault(); document.getElementById('logout-form-mobile').submit();"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-zinc-400 hover:text-rose-400 hover:bg-zinc-800/60">
                    <i class="fas fa-right-from-bracket w-4 text-center"></i>
                    <span>Log out ({{ $user->name }})</span>
                </a>
                <form id="logout-form-mobile" action="{{ route('logout') }}" method="POST" class="hidden">@csrf</form>
            </div>
        </div>
    </div>

    {{-- Main Workspace --}}
    <div class="flex flex-col flex-1 min-w-0">

        {{-- Top Command Header --}}
        <header class="sticky top-0 z-20 h-16 bg-white/95 backdrop-blur border-b border-stone-200/80">
            <div class="h-full px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4 max-w-[1600px] mx-auto">

                {{-- Left: Hamburger + Breadcrumb --}}
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            @click="sidebarOpen = true"
                            class="lg:hidden p-2 -ml-2 rounded-lg text-stone-500 hover:text-stone-900 hover:bg-stone-100"
                            aria-label="Open menu">
                        <i class="fas fa-bars"></i>
                    </button>

                    <div class="flex items-center gap-2 text-sm min-w-0">
                        <a href="{{ $isAdmin ? route('admin.dashboard') : route('dashboard') }}"
                           class="hidden sm:inline text-stone-400 hover:text-stone-700 font-medium">
                            {{ $isAdmin ? 'Admin' : 'Account' }}
                        </a>
                        <span class="hidden sm:inline text-stone-300">/</span>
                        <span class="font-display font-semibold text-[#111315] truncate">@yield('title', 'Dashboard')</span>
                    </div>
                </div>

                {{-- Center/Right: Command Search + Alerts + Actions + Profile --}}
                <div class="flex items-center gap-2 sm:gap-3">

                    @if($isAdmin)
                        {{-- Quick Search Trigger --}}
                        <div class="relative">
                            <button type="button"
                                    @click="openSearch()"
                                    class="flex items-center gap-2.5 h-9 px-3 rounded-lg border border-stone-200 bg-stone-50/80 hover:bg-white hover:border-stone-300 text-xs text-stone-500 transition-colors">
                                <i class="fas fa-magnifying-glass text-[11px] text-stone-400"></i>
                                <span class="hidden md:inline">Jump to order, product, customer...</span>
                                <span class="md:hidden">Search</span>
                                <kbd class="hidden sm:inline-flex items-center px-1.5 py-0.5 text-[10px] font-mono bg-white border border-stone-200 rounded text-stone-400">Ctrl K</kbd>
                            </button>
                        </div>

                        {{-- Alerts Popover --}}
                        <div class="relative">
                            <button type="button"
                                    @click="notifOpen = !notifOpen; userMenuOpen = false"
                                    class="relative flex items-center justify-center w-9 h-9 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-stone-600 transition-colors"
                                    aria-label="Operational notifications">
                                <i class="fas fa-bell text-sm"></i>
                                @if($badges['total_alerts'] > 0)
                                    <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center tabular-nums">
                                        {{ $badges['total_alerts'] > 99 ? '99+' : $badges['total_alerts'] }}
                                    </span>
                                @endif
                            </button>

                            <div x-show="notifOpen"
                                 x-cloak
                                 @click.away="notifOpen = false"
                                 x-transition.origin.top.right
                                 class="absolute right-0 mt-2 w-72 rounded-xl bg-white border border-stone-200 shadow-lg py-2 z-40">
                                <div class="px-3.5 py-2 border-b border-stone-100 flex items-center justify-between">
                                    <span class="text-xs font-semibold text-[#111315]">Store Alerts</span>
                                    <span class="text-[11px] text-stone-400 tabular-nums">{{ $badges['total_alerts'] }} items</span>
                                </div>

                                <div class="divide-y divide-stone-100 text-xs">
                                    <a href="{{ route('admin.orders.index') }}" class="flex items-center justify-between px-3.5 py-2.5 hover:bg-stone-50">
                                        <span class="flex items-center gap-2.5 text-stone-700">
                                            <span class="w-2 h-2 rounded-full {{ $badges['open_orders'] > 0 ? 'bg-amber-500' : 'bg-stone-300' }}"></span>
                                            Open / Pending Orders
                                        </span>
                                        <span class="font-semibold text-[#111315] tabular-nums">{{ $badges['open_orders'] }}</span>
                                    </a>
                                    <a href="{{ route('admin.products.index', ['stock_status' => 'low_stock']) }}" class="flex items-center justify-between px-3.5 py-2.5 hover:bg-stone-50">
                                        <span class="flex items-center gap-2.5 text-stone-700">
                                            <span class="w-2 h-2 rounded-full {{ $badges['low_stock'] > 0 ? 'bg-rose-500' : 'bg-stone-300' }}"></span>
                                            Low / Out of Stock Products
                                        </span>
                                        <span class="font-semibold text-[#111315] tabular-nums">{{ $badges['low_stock'] }}</span>
                                    </a>
                                    <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="flex items-center justify-between px-3.5 py-2.5 hover:bg-stone-50">
                                        <span class="flex items-center gap-2.5 text-stone-700">
                                            <span class="w-2 h-2 rounded-full {{ $badges['pending_reviews'] > 0 ? 'bg-[#C5A059]' : 'bg-stone-300' }}"></span>
                                            Reviews Pending Approval
                                        </span>
                                        <span class="font-semibold text-[#111315] tabular-nums">{{ $badges['pending_reviews'] }}</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('admin.products.create') }}"
                           class="hidden sm:inline-flex items-center gap-1.5 h-9 px-3 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                            <i class="fas fa-plus text-[10px] text-[#C5A059]"></i>
                            <span>New Product</span>
                        </a>
                    @endif

                    {{-- User Dropdown --}}
                    <div class="relative">
                        <button type="button"
                                @click="userMenuOpen = !userMenuOpen; notifOpen = false"
                                class="flex items-center gap-2.5 pl-1.5 pr-2.5 py-1 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 transition-colors">
                            <div class="w-7 h-7 rounded-md bg-[#111315] text-[#E5C687] flex items-center justify-center text-[11px] font-semibold">
                                {{ $initials }}
                            </div>
                            <div class="hidden sm:block text-left leading-tight">
                                <div class="text-xs font-semibold text-[#111315] max-w-[110px] truncate">{{ $user->name }}</div>
                                <div class="text-[10px] text-stone-400 capitalize">{{ $user->role }}</div>
                            </div>
                            <i class="fas fa-chevron-down text-[10px] text-stone-400"></i>
                        </button>

                        <div x-show="userMenuOpen"
                             x-cloak
                             @click.away="userMenuOpen = false"
                             x-transition.origin.top.right
                             class="absolute right-0 mt-2 w-48 rounded-xl bg-white border border-stone-200 shadow-lg py-1.5 z-40 text-xs">
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-3.5 py-2 text-stone-700 hover:bg-stone-50">
                                <i class="fas fa-user-gear text-stone-400 w-3.5"></i>
                                Profile Settings
                            </a>
                            <a href="{{ url('/') }}" target="_blank" class="flex items-center gap-2.5 px-3.5 py-2 text-stone-700 hover:bg-stone-50">
                                <i class="fas fa-store text-stone-400 w-3.5"></i>
                                Visit Storefront
                            </a>
                            <div class="my-1 border-t border-stone-100"></div>
                            <a href="{{ route('logout') }}"
                               onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                               class="flex items-center gap-2.5 px-3.5 py-2 text-rose-600 hover:bg-rose-50">
                                <i class="fas fa-right-from-bracket w-3.5"></i>
                                Sign Out
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Page Body --}}
        <main class="flex-1">
            <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-[1600px] mx-auto w-full">
                @yield('content')
            </div>
        </main>
    </div>
</div>

@if($isAdmin)
    {{-- Quick Command Search Modal --}}
    <div x-show="searchOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-start justify-center pt-20 px-4 bg-black/40 backdrop-blur-[2px]"
         @click.self="searchOpen = false">
        <div class="w-full max-w-xl bg-white rounded-2xl border border-stone-200 shadow-2xl overflow-hidden"
             x-transition.scale.origin.top>
            <div class="flex items-center gap-3 px-4 py-3 border-b border-stone-100">
                <i class="fas fa-magnifying-glass text-stone-400 text-sm"></i>
                <input type="text"
                       x-ref="commandSearchInput"
                       x-model="searchQuery"
                       @input.debounce.200ms="runSearch()"
                       placeholder="Search orders (#ORD, phone, email), products, or customers..."
                       class="w-full text-sm text-[#111315] placeholder-stone-400 focus:outline-none bg-transparent">
                <span x-show="searchLoading" class="text-xs text-stone-400">
                    <i class="fas fa-spinner fa-spin"></i>
                </span>
                <button type="button" @click="searchOpen = false" class="text-[11px] font-mono px-1.5 py-0.5 rounded bg-stone-100 text-stone-500">ESC</button>
            </div>

            <div class="max-h-96 overflow-y-auto divide-y divide-stone-100">
                {{-- Empty query: Quick Links --}}
                <div x-show="searchQuery.trim() === ''" class="p-3">
                    <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-stone-400">Quick Navigation</div>
                    <div class="grid grid-cols-2 gap-1.5 mt-1 text-xs">
                        <a href="{{ route('admin.orders.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg hover:bg-stone-50 text-stone-700">
                            <i class="fas fa-bag-shopping text-stone-400 w-4"></i> Manage Orders
                        </a>
                        <a href="{{ route('admin.products.create') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg hover:bg-stone-50 text-stone-700">
                            <i class="fas fa-plus text-stone-400 w-4"></i> Add Product
                        </a>
                        <a href="{{ route('admin.products.index', ['stock_status' => 'low_stock']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg hover:bg-stone-50 text-stone-700">
                            <i class="fas fa-triangle-exclamation text-amber-500 w-4"></i> Low Stock Items
                        </a>
                        <a href="{{ route('admin.coupons.create') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg hover:bg-stone-50 text-stone-700">
                            <i class="fas fa-ticket text-stone-400 w-4"></i> Create Coupon
                        </a>
                        <a href="{{ route('admin.bulk-import.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg hover:bg-stone-50 text-stone-700">
                            <i class="fas fa-wand-magic-sparkles text-stone-400 w-4"></i> Bulk Image OCR
                        </a>
                        <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg hover:bg-stone-50 text-stone-700">
                            <i class="fas fa-star text-stone-400 w-4"></i> Pending Reviews
                        </a>
                    </div>
                </div>

                {{-- Search Results --}}
                <template x-if="searchQuery.trim() !== ''">
                    <div>
                        <template x-if="searchResults.orders.length > 0">
                            <div class="p-2">
                                <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-stone-400">Orders</div>
                                <template x-for="item in searchResults.orders" :key="'o-' + item.id">
                                    <a :href="item.url" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-stone-50">
                                        <div>
                                            <div class="text-xs font-semibold text-[#111315]" x-text="item.label"></div>
                                            <div class="text-[11px] text-stone-500" x-text="item.sub"></div>
                                        </div>
                                        <span class="text-[10px] font-medium uppercase px-2 py-0.5 rounded bg-stone-100 text-stone-600" x-text="item.status"></span>
                                    </a>
                                </template>
                            </div>
                        </template>

                        <template x-if="searchResults.products.length > 0">
                            <div class="p-2 border-t border-stone-100">
                                <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-stone-400">Products</div>
                                <template x-for="item in searchResults.products" :key="'p-' + item.id">
                                    <a :href="item.url" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-stone-50">
                                        <div>
                                            <div class="text-xs font-semibold text-[#111315]" x-text="item.label"></div>
                                            <div class="text-[11px] text-stone-500" x-text="item.sub"></div>
                                        </div>
                                        <i class="fas fa-arrow-right text-[10px] text-stone-400"></i>
                                    </a>
                                </template>
                            </div>
                        </template>

                        <template x-if="searchResults.users.length > 0">
                            <div class="p-2 border-t border-stone-100">
                                <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-stone-400">Customers & Users</div>
                                <template x-for="item in searchResults.users" :key="'u-' + item.id">
                                    <a :href="item.url" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-stone-50">
                                        <div>
                                            <div class="text-xs font-semibold text-[#111315]" x-text="item.label"></div>
                                            <div class="text-[11px] text-stone-500" x-text="item.sub"></div>
                                        </div>
                                        <i class="fas fa-arrow-right text-[10px] text-stone-400"></i>
                                    </a>
                                </template>
                            </div>
                        </template>

                        <template x-if="!searchLoading && searchResults.orders.length === 0 && searchResults.products.length === 0 && searchResults.users.length === 0">
                            <div class="p-8 text-center text-xs text-stone-500">
                                No matching orders, products, or customers found.
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endif

<script>
    function adminShell() {
        return {
            sidebarOpen: false,
            sidebarCollapsed: localStorage.getItem('dhb_sidebar_collapsed') === '1',
            notifOpen: false,
            userMenuOpen: false,
            searchOpen: false,
            searchQuery: '',
            searchLoading: false,
            searchResults: { orders: [], products: [], users: [] },

            toggleCollapse() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('dhb_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
            },
            openSearch() {
                this.searchOpen = true;
                this.notifOpen = false;
                this.userMenuOpen = false;
                this.$nextTick(() => {
                    this.$refs.commandSearchInput?.focus();
                });
            },
            async runSearch() {
                const q = this.searchQuery.trim();
                if (!q) {
                    this.searchResults = { orders: [], products: [], users: [] };
                    return;
                }
                this.searchLoading = true;
                try {
                    const res = await fetch(`{{ route('admin.api.quick-search') }}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        this.searchResults = await res.json();
                    }
                } catch (e) {
                    console.error('Quick search failed:', e);
                } finally {
                    this.searchLoading = false;
                }
            }
        };
    }
</script>

@stack('scripts')
</body>
</html>
