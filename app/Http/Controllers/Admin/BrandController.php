<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        $search     = trim((string) $request->input('search'));
        $categoryId = $request->input('category_id');
        $hierarchy  = (string) $request->input('hierarchy');
        $sort       = (string) $request->input('sort', 'name_asc');

        $stats = [
            'total'         => Brand::count(),
            'top_level'     => Brand::whereNull('parent_id')->count(),
            'sub_brands'    => Brand::whereNotNull('parent_id')->count(),
            'with_products' => Brand::has('products')->count(),
        ];

        $categories = Category::orderBy('name')->get();

        $query = Brand::with(['category', 'parent'])
            ->withCount(['products', 'children'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', '%' . $search . '%')
                        ->orWhere('slug', 'like', '%' . $search . '%')
                        ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', '%' . $search . '%'))
                        ->orWhereHas('parent', fn ($pq) => $pq->where('name', 'like', '%' . $search . '%'));

                    if (ctype_digit($search)) {
                        $sub->orWhere('id', (int) $search);
                    }
                });
            })
            ->when(!empty($categoryId), fn ($q) => $q->where('category_id', (int) $categoryId))
            ->when($hierarchy === 'top_level', fn ($q) => $q->whereNull('parent_id'))
            ->when($hierarchy === 'sub_brand', fn ($q) => $q->whereNotNull('parent_id'));

        switch ($sort) {
            case 'name_desc':
                $query->orderByDesc('name');
                break;
            case 'products_desc':
                $query->orderByDesc('products_count')->orderBy('name');
                break;
            case 'children_desc':
                $query->orderByDesc('children_count')->orderBy('name');
                break;
            case 'latest':
                $query->latest();
                break;
            case 'oldest':
                $query->oldest();
                break;
            case 'name_asc':
            default:
                $query->orderBy('name');
                break;
        }

        /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $brands */
        $brands = $query->paginate(15)->withQueryString();
        $rowStart = ($brands->currentPage() - 1) * $brands->perPage();

        return view('admin.brands.index', compact(
            'brands',
            'categories',
            'stats',
            'search',
            'categoryId',
            'hierarchy',
            'sort',
            'rowStart'
        ));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        // For parent select: only top-level brands
        $brands = Brand::with('category')
            ->topLevel()
            ->orderBy('name')
            ->get();

        return view('admin.brands.create', compact('categories', 'brands'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'parent_id'   => ['nullable', 'exists:brands,id'],
        ]);

        // If a parent is selected, force the child to use the parent's category
        if (!empty($data['parent_id'])) {
            $parent = Brand::findOrFail($data['parent_id']);
            $data['category_id'] = $parent->category_id;
        }

        Brand::create($data);

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'Brand created successfully.');
    }

    public function edit(Brand $brand)
    {
        $brand->loadCount(['products', 'children']);
        $categories = Category::orderBy('name')->get();

        // Possible parents: top-level brands (any category), except itself
        $possibleParents = Brand::with('category')
            ->topLevel()
            ->where('id', '!=', $brand->id)
            ->orderBy('name')
            ->get();

        return view('admin.brands.edit', [
            'brand'           => $brand,
            'categories'      => $categories,
            'possibleParents' => $possibleParents,
        ]);
    }

    public function update(Request $request, Brand $brand)
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'parent_id'   => ['nullable', 'exists:brands,id'],
        ]);

        // Prevent setting itself as parent
        if (!empty($data['parent_id']) && (int) $data['parent_id'] === $brand->id) {
            return back()
                ->withInput()
                ->withErrors([
                    'parent_id' => 'A brand cannot be its own parent.',
                ]);
        }

        // If a parent is selected, force the child to use the parent's category
        if (!empty($data['parent_id'])) {
            $parent = Brand::findOrFail($data['parent_id']);
            $data['category_id'] = $parent->category_id;
        }

        $brand->update($data);

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'Brand updated successfully.');
    }

    public function destroy(Brand $brand)
    {
        // Detach children from this parent before delete
        $brand->children()->update(['parent_id' => null]);

        $brand->delete();

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'Brand deleted successfully.');
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:delete'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer', 'exists:brands,id'],
        ]);

        $brands = Brand::whereIn('id', $validated['ids'])->get();
        $brandIds = $brands->pluck('id')->all();

        // Detach any sub-brands referencing brands being deleted
        Brand::whereIn('parent_id', $brandIds)->update(['parent_id' => null]);

        $deleted = 0;
        foreach ($brands as $brand) {
            $brand->delete();
            $deleted++;
        }

        return redirect()
            ->route('admin.brands.index')
            ->with('success', "{$deleted} brand(s) deleted successfully.");
    }
}
