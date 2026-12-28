@extends('layouts.dashboard')

@section('title', 'Users & Customers')

@section('content')
<div x-data="usersIndex({{ $users->where('id', '!=', auth()->id())->pluck('id')->values()->toJson() }})"
     @keydown.window.escape="closeDelete()"
     class="space-y-6 pb-8">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Users &amp; Customers</h1>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                    {{ number_format($users->total()) }} matching
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">Inspect customer lifetime spend, manage roles, and clean up inactive zero-order signups.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.users.export', request()->query()) }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-download text-[11px] text-stone-400"></i>
                <span>Export CSV</span>
            </a>
            <a href="{{ route('admin.users.create') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-user-plus text-[11px] text-[#C5A059]"></i>
                <span>Add User</span>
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

    {{-- KPI Summary Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Accounts</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['total_users']) }}</span>
                <span class="text-[11px] text-emerald-700 font-medium tabular-nums">+{{ $stats['new_this_month'] }} mo</span>
            </div>
        </div>

        <a href="{{ route('admin.users.index', ['filter' => 'buyers']) }}" class="bg-white border border-stone-200/90 hover:border-emerald-300 rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Active Buyers</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-emerald-700 tabular-nums">{{ number_format($stats['active_buyers']) }}</span>
                <span class="text-[11px] text-stone-400">with orders →</span>
            </div>
        </a>

        <a href="{{ route('admin.users.index', ['filter' => 'no_orders']) }}" class="bg-white border border-stone-200/90 hover:border-amber-300 rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Zero Orders</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-amber-600 tabular-nums">{{ number_format($stats['zero_orders']) }}</span>
                <span class="text-[11px] text-stone-400">inactive →</span>
            </div>
        </a>

        <a href="{{ route('admin.users.index', ['filter' => 'google']) }}" class="bg-white border border-stone-200/90 hover:border-blue-300 rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Google Sign-In</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['google_users']) }}</span>
                <span class="text-[11px] text-stone-400">OAuth users</span>
            </div>
        </a>

        <a href="{{ route('admin.users.index', ['filter' => 'admins']) }}" class="col-span-2 lg:col-span-1 bg-white border border-stone-200/90 hover:border-[#C5A059] rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Team Admins</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['admins']) }}</span>
                <span class="text-[11px] text-stone-400">staff</span>
            </div>
        </a>
    </div>

    {{-- Segment Tabs & Search/Filter Controls --}}
    <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
        @php
            $tabs = [
                'all' => 'All Users',
                'buyers' => 'Active Buyers',
                'no_orders' => 'Zero Orders (Inactive)',
                'google' => 'Google OAuth',
                'admins' => 'Admins',
            ];
            $currentTab = $filters['filter'] ?: 'all';
        @endphp

        <div class="border-b border-stone-100 px-4 pt-2 flex items-center gap-1 overflow-x-auto no-scrollbar">
            @foreach($tabs as $tabKey => $tabLabel)
                @php
                    $isActiveTab = $currentTab === $tabKey;
                    $tabUrl = route('admin.users.index', array_merge(request()->except(['page', 'filter']), ['filter' => $tabKey]));
                @endphp
                <a href="{{ $tabUrl }}"
                   class="inline-flex items-center gap-2 px-3 py-2.5 text-xs font-medium border-b-2 whitespace-nowrap transition-colors
                          {{ $isActiveTab ? 'border-[#C5A059] text-[#111315] font-semibold' : 'border-transparent text-stone-500 hover:text-[#111315]' }}">
                    <span>{{ $tabLabel }}</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] tabular-nums {{ $isActiveTab ? 'bg-[#111315] text-white' : 'bg-stone-100 text-stone-600' }}">
                        {{ $tabCounts[$tabKey] ?? 0 }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="p-4">
            <input type="hidden" name="filter" value="{{ $currentTab }}">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-6">
                    <div class="relative">
                        <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-stone-400 text-xs"></i>
                        <input type="text"
                               name="search"
                               value="{{ $filters['search'] }}"
                               placeholder="Search by name, email, phone, or user ID..."
                               class="w-full h-9 pl-9 pr-3 text-xs border border-stone-200 rounded-lg bg-stone-50/60 focus:bg-white focus:outline-none focus:border-[#C5A059]">
                    </div>
                </div>

                <div class="md:col-span-2">
                    <select name="role" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="">Role: All</option>
                        <option value="customer" @selected($filters['role'] === 'customer')>Customers</option>
                        <option value="admin" @selected($filters['role'] === 'admin')>Admins</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <select name="sort" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="latest" @selected($filters['sort'] === 'latest')>Newest Joined</option>
                        <option value="oldest" @selected($filters['sort'] === 'oldest')>Oldest Joined</option>
                        <option value="orders_desc" @selected($filters['sort'] === 'orders_desc')>Most Orders</option>
                        <option value="spend_desc" @selected($filters['sort'] === 'spend_desc')>Highest Spend</option>
                        <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Name A–Z</option>
                    </select>
                </div>

                <div class="md:col-span-2 flex items-center gap-2">
                    <button type="submit" class="flex-1 h-9 px-3 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                        Apply
                    </button>
                    @if($filters['search'] !== '' || $filters['role'] !== '' || $currentTab !== 'all' || $filters['sort'] !== 'latest')
                        <a href="{{ route('admin.users.index') }}"
                           class="h-9 px-2.5 inline-flex items-center rounded-lg border border-stone-200 hover:bg-stone-50 text-stone-600 text-xs"
                           title="Reset filters">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- Inactive Warning Strip when viewing no_orders --}}
    @if($currentTab === 'no_orders')
        <div class="flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs text-amber-900">
            <i class="fas fa-triangle-exclamation text-amber-600"></i>
            <span>Showing customer accounts with <strong>0 orders</strong>. You can select inactive or spam accounts below and bulk-delete them safely (admin accounts are always protected).</span>
        </div>
    @endif

    {{-- Bulk Action Bar --}}
    <div x-show="selectedIds.length > 0"
         x-cloak
         class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-[#111315] text-white rounded-xl px-4 py-3 shadow-lg">
        <div class="flex items-center gap-3 text-xs">
            <span class="px-2 py-0.5 rounded bg-[#C5A059] text-[#111315] font-bold tabular-nums" x-text="selectedIds.length"></span>
            <span class="font-medium">user(s) selected</span>
            <button type="button" @click="selectedIds = []" class="text-zinc-400 hover:text-white underline text-[11px]">Clear</button>
        </div>

        <form action="{{ route('admin.users.bulk') }}" method="POST" class="flex flex-wrap items-center gap-2"
              onsubmit="return this.action.value !== 'delete' || confirm('Delete selected customer accounts? This cannot be undone.');">
            @csrf
            <template x-for="id in selectedIds" :key="'bu-' + id">
                <input type="hidden" name="user_ids[]" :value="id">
            </template>

            <select name="action" required class="h-8 px-2.5 rounded-lg bg-zinc-800 border border-zinc-700 text-xs text-white focus:outline-none focus:border-[#C5A059]">
                <option value="">Choose bulk action...</option>
                <option value="export">Export Selected CSV</option>
                <option value="delete">Delete Selected Customers</option>
            </select>

            <button type="submit" class="h-8 px-3.5 rounded-lg bg-[#C5A059] hover:bg-[#A98643] text-[#111315] text-xs font-semibold transition-colors">
                Apply
            </button>
        </form>
    </div>

    {{-- Users Table / Mobile Cards --}}
    @if($users->count())
        <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/80 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="py-3 pl-4 pr-2 w-10 text-center">
                                <input type="checkbox"
                                       @change="toggleAll($event.target.checked)"
                                       :checked="pageIds.length > 0 && selectedIds.length === pageIds.length"
                                       class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                            </th>
                            <th class="py-3 px-3 text-left">User</th>
                            <th class="py-3 px-3 text-left">Role &amp; Auth</th>
                            <th class="py-3 px-3 text-center">Orders</th>
                            <th class="py-3 px-3 text-right">Lifetime Spend</th>
                            <th class="py-3 px-3 text-left">Joined</th>
                            <th class="py-3 pl-3 pr-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($users as $user)
                            @php
                                $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn($p) => strtoupper(substr($p, 0, 1)))->implode('');
                            @endphp
                            <tr class="hover:bg-stone-50/70 transition-colors">
                                <td class="py-3.5 pl-4 pr-2 text-center">
                                    @if(auth()->id() !== $user->id)
                                        <input type="checkbox" value="{{ $user->id }}" x-model.number="selectedIds"
                                               class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                                    @endif
                                </td>

                                {{-- User --}}
                                <td class="py-3.5 px-3">
                                    <a href="{{ route('admin.users.show', $user) }}" class="flex items-center gap-3 group">
                                        @if($user->avatar)
                                            <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="w-9 h-9 rounded-full object-cover border border-stone-200 shrink-0">
                                        @else
                                            <div class="w-9 h-9 rounded-full bg-[#111315] text-[#E5C687] flex items-center justify-center text-[11px] font-semibold shrink-0">
                                                {{ $initials ?: 'U' }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-semibold text-[#111315] group-hover:text-[#A98643] truncate max-w-[220px] transition-colors">
                                                {{ $user->name }}
                                                @if(auth()->id() === $user->id)
                                                    <span class="ml-1 text-[10px] font-normal text-stone-400">(You)</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-stone-500 truncate max-w-[240px]">{{ $user->email }}</div>
                                        </div>
                                    </a>
                                </td>

                                {{-- Role & Auth --}}
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wide border
                                            {{ $user->role === 'admin' ? 'bg-[#111315] text-[#E5C687] border-zinc-800' : 'bg-stone-100 text-stone-700 border-stone-200' }}">
                                            {{ $user->role }}
                                        </span>
                                        @if($user->google_id)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-medium" title="Google OAuth Account">
                                                <i class="fab fa-google text-[9px]"></i> Google
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Orders Count --}}
                                <td class="py-3.5 px-3 text-center tabular-nums">
                                    @if($user->orders_count > 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-semibold">
                                            {{ $user->orders_count }}
                                        </span>
                                    @else
                                        <span class="text-stone-400">0</span>
                                    @endif
                                </td>

                                {{-- Spend --}}
                                <td class="py-3.5 px-3 text-right whitespace-nowrap tabular-nums">
                                    @if(($user->total_spent ?? 0) > 0)
                                        <span class="font-semibold text-[#111315]">{{ number_format((float) $user->total_spent, 0) }}</span>
                                        <span class="text-[10px] text-stone-400">RWF</span>
                                    @else
                                        <span class="text-stone-400">—</span>
                                    @endif
                                </td>

                                {{-- Joined --}}
                                <td class="py-3.5 px-3 whitespace-nowrap text-stone-500 tabular-nums">
                                    <div>{{ $user->created_at?->format('M j, Y') ?? '—' }}</div>
                                    <div class="text-[10px] text-stone-400">{{ $user->created_at?->diffForHumans() ?? '' }}</div>
                                </td>

                                {{-- Actions --}}
                                <td class="py-3.5 pl-3 pr-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('admin.users.show', $user) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-stone-100 hover:bg-[#111315] text-[#111315] hover:text-white text-[11px] font-medium transition-colors"
                                           title="View Profile">
                                            <span>Profile</span>
                                        </a>
                                        <a href="{{ route('admin.users.edit', $user) }}"
                                           class="p-1.5 rounded-lg text-stone-500 hover:text-[#111315] hover:bg-stone-100 transition-colors"
                                           title="Edit User">
                                            <i class="fas fa-pen text-xs"></i>
                                        </a>
                                        @if(auth()->id() !== $user->id)
                                            <button type="button"
                                                    @click="confirmDelete('{{ route('admin.users.destroy', $user) }}', '{{ addslashes($user->name) }}')"
                                                    class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                    title="Delete User">
                                                <i class="fas fa-trash text-xs"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-stone-100">
                @foreach($users as $user)
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-2.5 min-w-0">
                                @if(auth()->id() !== $user->id)
                                    <input type="checkbox" value="{{ $user->id }}" x-model.number="selectedIds" class="mt-1 rounded border-stone-300">
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('admin.users.show', $user) }}" class="text-sm font-semibold text-[#111315] block truncate">{{ $user->name }}</a>
                                    <div class="text-xs text-stone-500 truncate">{{ $user->email }}</div>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold uppercase {{ $user->role === 'admin' ? 'bg-[#111315] text-[#E5C687]' : 'bg-stone-100 text-stone-700' }}">
                                {{ $user->role }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs pt-2 border-t border-stone-100">
                            <span class="text-stone-500 tabular-nums">
                                {{ $user->orders_count }} orders · {{ number_format((float) ($user->total_spent ?? 0), 0) }} RWF
                            </span>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.users.show', $user) }}" class="px-2.5 py-1 rounded-lg bg-[#111315] text-white text-xs font-medium">Profile</a>
                                <a href="{{ route('admin.users.edit', $user) }}" class="px-2.5 py-1 rounded-lg border border-stone-200 text-xs text-stone-700">Edit</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Pagination --}}
        @if($users->hasPages())
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white border border-stone-200/90 rounded-xl px-4 py-3 text-xs">
                <div class="text-stone-500 tabular-nums">
                    Showing <strong class="text-[#111315]">{{ $users->firstItem() }}</strong>–<strong class="text-[#111315]">{{ $users->lastItem() }}</strong> of <strong class="text-[#111315]">{{ $users->total() }}</strong> users
                </div>
                <div>{{ $users->links() }}</div>
            </div>
        @endif
    @else
        <div class="bg-white border border-stone-200/90 rounded-xl p-12 text-center">
            <div class="w-12 h-12 rounded-full bg-stone-100 text-stone-400 flex items-center justify-center mx-auto mb-3">
                <i class="fas fa-users"></i>
            </div>
            <h3 class="text-sm font-display font-semibold text-[#111315]">No users found</h3>
            <p class="text-xs text-stone-500 mt-1 mb-4">No accounts match your current search or filter tab.</p>
            <a href="{{ route('admin.users.index') }}" class="inline-flex px-4 py-2 rounded-lg bg-[#111315] text-white text-xs font-medium">Reset Filters</a>
        </div>
    @endif

    {{-- Delete Modal --}}
    <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-[2px] p-4" @click.self="closeDelete()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm border border-stone-200 p-6">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 class="text-sm font-display font-bold text-[#111315]">Delete User</h3>
                    <p class="text-xs text-stone-500">Permanent removal</p>
                </div>
            </div>
            <p class="text-xs text-stone-600 leading-relaxed">
                Are you sure you want to delete <strong class="text-[#111315]" x-text="userName"></strong>? This action cannot be undone.
            </p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="closeDelete()" class="px-4 py-2 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">Cancel</button>
                <form :action="deleteUrl" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Delete User</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function usersIndex(pageIds) {
        return {
            pageIds: pageIds || [],
            selectedIds: [],
            deleteModalOpen: false,
            deleteUrl: '',
            userName: '',

            toggleAll(checked) {
                this.selectedIds = checked ? [...this.pageIds] : [];
            },
            confirmDelete(url, name) {
                this.deleteUrl = url;
                this.userName = name;
                this.deleteModalOpen = true;
            },
            closeDelete() {
                this.deleteModalOpen = false;
            }
        };
    }
</script>
@endsection
