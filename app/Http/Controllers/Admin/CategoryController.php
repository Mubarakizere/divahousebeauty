<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * List categories with product/brand counts, search, sorting, and stats.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $sort = (string) $request->input('sort', 'latest');

        $query = Category::query()
            ->withCount(['products', 'brands'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('slug', 'LIKE', "%{$search}%");
                    if (is_numeric($search)) {
                        $inner->orWhere('id', (int) $search);
                    }
                });
            });

        match ($sort) {
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            'products_desc' => $query->orderBy('products_count', 'desc'),
            'oldest' => $query->orderBy('created_at', 'asc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        $categories = $query->paginate(15)->withQueryString();
        $rowStart = ($categories->currentPage() - 1) * $categories->perPage();

        $allCats = Category::withCount(['products', 'brands'])->get(['id', 'name']);
        $stats = [
            'total' => $allCats->count(),
            'with_products' => $allCats->where('products_count', '>', 0)->count(),
            'empty' => $allCats->where('products_count', 0)->count(),
            'total_brands' => Brand::count(),
        ];

        return view('admin.categories.index', compact('categories', 'search', 'sort', 'rowStart', 'stats'));
    }

    /**
     * Show create form.
     */
    public function create()
    {
        return view('admin.categories.create');
    }

    /**
     * Store new category.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
        ]);

        Category::create($validated);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Category created successfully.');
    }

    /**
     * Show edit form.
     */
    public function edit(Category $category)
    {
        $category->loadCount(['products', 'brands']);

        return view('admin.categories.edit', compact('category'));
    }

    /**
     * Update category.
     */
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
        ]);

        $category->update($validated);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    /**
     * Delete category.
     */
    public function destroy(Category $category)
    {
        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Category deleted successfully.');
    }

    /**
     * Bulk delete selected categories.
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'action' => ['required', 'in:delete'],
        ]);

        $cats = Category::whereIn('id', $validated['category_ids'])->get();
        $count = $cats->count();
        foreach ($cats as $cat) {
            $cat->delete();
        }

        return back()->with('success', "Deleted {$count} category(ies).");
    }
}
