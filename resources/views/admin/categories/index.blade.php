@extends('layouts.dashboard')

@section('title', 'Categories')

@section('content')
<div x-data="categoriesIndex({{ $categories->pluck('id')->toJson() }})"
     @keydown.window.escape="closeDelete()"
     class="space-y-6 pb-8">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Categories</h1>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                    {{ number_format($categories->total()) }} matching
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">Organize catalog taxonomy, storefront navigation, and brand groupings.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.brands.index') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-layer-group text-[11px] text-stone-400"></i>
                <span>Manage Brands</span>
            </a>
            <a href="{{ route('admin.categories.create') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-plus text-[11px] text-[#C5A059]"></i>
                <span>Add Category</span>
            </a>
        </div>
    </div>

    {{-- Flash --}}
    @if(session('success'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">
            <div class="flex items-center gap-2"><i class="fas fa-circle-check text-emerald-600"></i><span>{{ session('success') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800"><i class="fas fa-times"></i></button>
        </div>
    @endif

    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Categories</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['total']) }}</div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Active (With SKUs)</div>
            <div class="mt-1.5 text-xl font-display font-bold text-emerald-700 tabular-nums">{{ number_format($stats['with_products']) }}</div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Empty Categories</div>
            <div class="mt-1.5 text-xl font-display font-bold text-amber-600 tabular-nums">{{ number_format($stats['empty']) }}</div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Linked Brands</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['total_brands']) }}</div>
        </div>
    </div>

    {{-- Search & Sort --}}
    <div class="bg-white border border-stone-200/90 rounded-xl p-4">
        <form method="GET" action="{{ route('admin.categories.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-7">
                <div class="relative">
                    <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-stone-400 text-xs"></i>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search categories by name, slug, or ID..."
                           class="w-full h-9 pl-9 pr-3 text-xs border border-stone-200 rounded-lg bg-stone-50/60 focus:bg-white focus:outline-none focus:border-[#C5A059]">
                </div>
            </div>
            <div class="md:col-span-3">
                <select name="sort" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                    <option value="latest" @selected($sort === 'latest')>Newest First</option>
                    <option value="name_asc" @selected($sort === 'name_asc')>Name A–Z</option>
                    <option value="name_desc" @selected($sort === 'name_desc')>Name Z–A</option>
                    <option value="products_desc" @selected($sort === 'products_desc')>Most Products</option>
                    <option value="oldest" @selected($sort === 'oldest')>Oldest First</option>
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 h-9 px-3 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium">Apply</button>
                @if($search !== '' || $sort !== 'latest')
                    <a href="{{ route('admin.categories.index') }}" class="h-9 px-2.5 inline-flex items-center rounded-lg border border-stone-200 hover:bg-stone-50 text-stone-600 text-xs" title="Reset">
                        <i class="fas fa-times"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Bulk Toolbar --}}
    <div x-show="selectedIds.length > 0" x-cloak
         class="flex items-center justify-between gap-3 bg-[#111315] text-white rounded-xl px-4 py-3 shadow-lg">
        <div class="flex items-center gap-3 text-xs">
            <span class="px-2 py-0.5 rounded bg-[#C5A059] text-[#111315] font-bold tabular-nums" x-text="selectedIds.length"></span>
            <span>category(ies) selected</span>
            <button type="button" @click="selectedIds = []" class="text-zinc-400 hover:text-white underline text-[11px]">Clear</button>
        </div>

        <form action="{{ route('admin.categories.bulk') }}" method="POST"
              onsubmit="return confirm('Delete selected categories? Associated products may be removed by cascade.');">
            @csrf
            <input type="hidden" name="action" value="delete">
            <template x-for="id in selectedIds" :key="'bc-' + id">
                <input type="hidden" name="category_ids[]" :value="id">
            </template>
            <button type="submit" class="h-8 px-3.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                Delete Selected
            </button>
        </form>
    </div>

    {{-- Table / Mobile Cards --}}
    @if($categories->count())
        <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/80 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="py-3 pl-4 pr-2 w-10 text-center">
                                <input type="checkbox" @change="toggleAll($event.target.checked)"
                                       :checked="pageIds.length > 0 && selectedIds.length === pageIds.length"
                                       class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                            </th>
                            <th class="py-3 px-3 text-left">Category</th>
                            <th class="py-3 px-3 text-center">Brands</th>
                            <th class="py-3 px-3 text-center">Products</th>
                            <th class="py-3 px-3 text-left">Updated</th>
                            <th class="py-3 pl-3 pr-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($categories as $category)
                            <tr class="hover:bg-stone-50/70 transition-colors">
                                <td class="py-3.5 pl-4 pr-2 text-center">
                                    <input type="checkbox" value="{{ $category->id }}" x-model.number="selectedIds"
                                           class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                                </td>
                                <td class="py-3.5 px-3">
                                    <a href="{{ route('admin.categories.edit', $category->id) }}" class="font-semibold text-[#111315] hover:text-[#A98643]">
                                        {{ $category->name }}
                                    </a>
                                    <div class="text-[10px] text-stone-400 font-mono mt-0.5">
                                        #{{ $category->id }} · /category/{{ $category->slug }}
                                        <a href="{{ route('category.show', $category->slug) }}" target="_blank" class="ml-1 text-[#A98643] hover:underline">View ↗</a>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 text-center tabular-nums">
                                    <span class="px-2 py-0.5 rounded-md bg-stone-100 text-stone-700 font-medium">{{ $category->brands_count }}</span>
                                </td>
                                <td class="py-3.5 px-3 text-center tabular-nums">
                                    <a href="{{ route('admin.products.index', ['category_id' => $category->id]) }}"
                                       class="inline-flex items-center px-2.5 py-0.5 rounded-md font-semibold {{ $category->products_count > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-stone-100 text-stone-400' }}">
                                        {{ $category->products_count }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-3 text-stone-500 tabular-nums">
                                    <div>{{ $category->created_at?->format('M j, Y') ?? '—' }}</div>
                                    <div class="text-[10px] text-stone-400">{{ $category->updated_at?->diffForHumans() ?? '' }}</div>
                                </td>
                                <td class="py-3.5 pl-3 pr-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('admin.categories.edit', $category->id) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-stone-100 hover:bg-[#111315] text-[#111315] hover:text-white text-[11px] font-medium transition-colors">
                                            Edit
                                        </a>
                                        <button type="button"
                                                @click="openDelete('{{ route('admin.categories.destroy', $category->id) }}', '{{ addslashes($category->name) }}')"
                                                class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                title="Delete">
                                            <i class="fas fa-trash text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-stone-100">
                @foreach($categories as $category)
                    <div class="p-4 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <input type="checkbox" value="{{ $category->id }}" x-model.number="selectedIds" class="rounded border-stone-300">
                            <div class="min-w-0">
                                <a href="{{ route('admin.categories.edit', $category->id) }}" class="text-sm font-semibold text-[#111315] truncate block">{{ $category->name }}</a>
                                <div class="text-[11px] text-stone-500 tabular-nums">{{ $category->products_count }} products · {{ $category->brands_count }} brands</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <a href="{{ route('admin.categories.edit', $category->id) }}" class="px-2.5 py-1 rounded-lg bg-[#111315] text-white text-xs">Edit</a>
                            <button type="button" @click="openDelete('{{ route('admin.categories.destroy', $category->id) }}', '{{ addslashes($category->name) }}')" class="px-2 py-1 rounded-lg border border-rose-200 text-rose-600 text-xs">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if($categories->hasPages())
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white border border-stone-200/90 rounded-xl px-4 py-3 text-xs">
                <div class="text-stone-500 tabular-nums">
                    Showing <strong class="text-[#111315]">{{ $categories->firstItem() }}</strong>–<strong class="text-[#111315]">{{ $categories->lastItem() }}</strong> of <strong class="text-[#111315]">{{ $categories->total() }}</strong>
                </div>
                <div>{{ $categories->links() }}</div>
            </div>
        @endif
    @else
        <div class="bg-white border border-stone-200/90 rounded-xl p-12 text-center">
            <div class="w-12 h-12 rounded-full bg-stone-100 text-stone-400 flex items-center justify-center mx-auto mb-3"><i class="fas fa-tags"></i></div>
            <h3 class="text-sm font-display font-semibold text-[#111315]">No categories found</h3>
            <p class="text-xs text-stone-500 mt-1 mb-4">Create your first category to start organizing products.</p>
            <a href="{{ route('admin.categories.create') }}" class="inline-flex px-4 py-2 rounded-lg bg-[#111315] text-white text-xs font-medium">Add Category</a>
        </div>
    @endif

    {{-- Delete Modal --}}
    <div x-show="del.show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-[2px] p-4" @click.self="closeDelete()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm border border-stone-200 p-6">
            <h3 class="text-sm font-display font-bold text-[#111315]">Delete Category</h3>
            <p class="text-xs text-stone-600 mt-2">Are you sure you want to delete <strong class="text-[#111315]" x-text="del.name"></strong>? Products in this category may also be deleted.</p>
            <form :action="del.action" method="POST" x-ref="delForm" class="hidden">@csrf @method('DELETE')</form>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="closeDelete()" class="px-4 py-2 rounded-lg border border-stone-200 text-xs font-medium text-stone-700">Cancel</button>
                <button type="button" @click="$refs.delForm.submit()" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Delete</button>
            </div>
        </div>
    </div>
</div>

<script>
    function categoriesIndex(pageIds) {
        return {
            pageIds: pageIds || [],
            selectedIds: [],
            del: { show: false, name: '', action: '' },
            toggleAll(checked) { this.selectedIds = checked ? [...this.pageIds] : []; },
            openDelete(action, name) { this.del = { show: true, action, name }; },
            closeDelete() { this.del.show = false; }
        };
    }
</script>
@endsection
