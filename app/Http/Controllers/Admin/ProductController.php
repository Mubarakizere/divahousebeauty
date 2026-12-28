<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    /**
     * List products with KPI summary, tabs, filters, sorting, and sales counts.
     */
    public function index(Request $request)
    {
        $query = $this->buildFilteredQuery($request);
        $products = $query->paginate(15)->withQueryString();

        $allProducts = Product::all(['id', 'stock', 'express_price', 'standard_price', 'shipping_type', 'images']);

        $inStockCount = $allProducts->filter(fn ($p) => (int) $p->stock > 5)->count();
        $lowStockCount = $allProducts->filter(fn ($p) => (int) $p->stock >= 1 && (int) $p->stock <= 5)->count();
        $outOfStockCount = $allProducts->filter(fn ($p) => (int) $p->stock <= 0)->count();
        $noImagesCount = $allProducts->filter(fn ($p) => !$this->hasRealImages($p))->count();
        $totalUnits = $allProducts->sum(fn ($p) => max(0, (int) $p->stock));
        $catalogValuation = $allProducts->sum(fn (Product $p) => max(0, (int) $p->stock) * $p->display_price);

        $stats = [
            'total_products' => $allProducts->count(),
            'in_stock' => $inStockCount,
            'low_stock' => $lowStockCount,
            'out_of_stock' => $outOfStockCount,
            'no_images' => $noImagesCount,
            'total_units' => $totalUnits,
            'stock_valuation' => round($catalogValuation, 0),
        ];

        $tabCounts = [
            'all' => $allProducts->count(),
            'in_stock' => $allProducts->filter(fn ($p) => (int) $p->stock > 0)->count(),
            'low_stock' => $lowStockCount,
            'out_of_stock' => $outOfStockCount,
            'no_images' => $noImagesCount,
        ];

        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('admin.products.index', [
            'products' => $products,
            'stats' => $stats,
            'tabCounts' => $tabCounts,
            'categories' => $categories,
            'brands' => $brands,
            'filters' => [
                'search' => trim((string) $request->input('search', '')),
                'shipping_type' => (string) $request->input('shipping_type', ''),
                'category_id' => (string) $request->input('category_id', ''),
                'brand_id' => (string) $request->input('brand_id', ''),
                'stock_status' => (string) $request->input('stock_status', ''),
                'sort' => (string) $request->input('sort', 'latest'),
            ],
        ]);
    }

    /**
     * Redirect show route cleanly to edit form.
     */
    public function show(Product $product)
    {
        return redirect()->route('admin.products.edit', $product);
    }

    /**
     * Show create form.
     */
    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $brands = Brand::with('category')->orderBy('name')->get();

        return view('admin.products.create', compact('categories', 'brands'));
    }

    /**
     * Store new product.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'express_price' => ['nullable', 'numeric', 'min:0'],
            'standard_price' => ['nullable', 'numeric', 'min:0'],
            'shipping_type' => ['required', 'in:both,express_only,standard_only'],
            'stock' => ['required', 'integer', 'min:0'],
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'description' => ['nullable', 'string'],
            'images.*' => ['nullable', 'image', 'max:30720'],
        ]);

        if (in_array($validated['shipping_type'], ['both', 'standard_only'], true) && empty($validated['standard_price'])) {
            return back()
                ->withInput()
                ->withErrors(['standard_price' => 'Standard price is required for this shipping type.']);
        }

        if (!empty($validated['brand_id'])) {
            $brand = Brand::find($validated['brand_id']);
            if ($brand && $brand->category_id && (int) $brand->category_id !== (int) $validated['category_id']) {
                return back()
                    ->withInput()
                    ->withErrors(['brand_id' => 'Selected brand belongs to a different category.']);
            }
        }

        $images = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $img) {
                if ($img->isValid()) {
                    $images[] = $img->store('products', 'public');
                }
            }
        }

        $validated['slug'] = Str::slug($validated['name']) . '-' . uniqid();
        $validated['images'] = $images;

        Product::create($validated);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product created successfully!');
    }

    /**
     * Show edit form.
     */
    public function edit(Product $product)
    {
        if (Gate::denies('update', $product)) {
            abort(403, 'Blocked by policy check');
        }

        $product->loadCount(['orderItems as units_sold' => function ($q) {
            $q->selectRaw('COALESCE(SUM(quantity), 0)');
        }, 'reviews']);

        $categories = Category::orderBy('name')->get();
        $brands = Brand::with('category')->orderBy('name')->get();

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => $categories,
            'brands' => $brands,
        ]);
    }

    /**
     * Update product (and preserve inline image removal support).
     */
    public function update(Request $request, Product $product)
    {
        $images = $this->rawImagesArray($product);

        if ($request->filled('remove_image')) {
            $index = (int) $request->input('remove_image');
            if (isset($images[$index])) {
                Storage::disk('public')->delete($images[$index]);
                unset($images[$index]);
                $product->images = array_values($images);
                $product->save();

                return back()->with('success', 'Image removed successfully.');
            }

            return back()->with('error', 'Image not found.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'express_price' => ['nullable', 'numeric', 'min:0'],
            'standard_price' => ['nullable', 'numeric', 'min:0'],
            'shipping_type' => ['required', 'in:both,express_only,standard_only'],
            'stock' => ['required', 'integer', 'min:0'],
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'description' => ['nullable', 'string'],
            'images.*' => ['nullable', 'image', 'max:30720'],
        ]);

        if (in_array($validated['shipping_type'], ['both', 'standard_only'], true) && empty($validated['standard_price'])) {
            return back()
                ->withInput()
                ->withErrors(['standard_price' => 'Standard price is required for this shipping type.']);
        }

        if (!empty($validated['brand_id'])) {
            $brand = Brand::find($validated['brand_id']);
            if ($brand && $brand->category_id && (int) $brand->category_id !== (int) $validated['category_id']) {
                return back()
                    ->withInput()
                    ->withErrors(['brand_id' => 'Selected brand belongs to a different category.']);
            }
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $img) {
                if ($img->isValid()) {
                    $images[] = $img->store('products', 'public');
                }
            }
        }

        $validated['images'] = $images;

        $product->update($validated);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product updated successfully!');
    }

    /**
     * Inline quick stock adjustment (AJAX or form).
     */
    public function updateStock(Request $request, Product $product)
    {
        $validated = $request->validate([
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        $product->stock = (int) $validated['stock'];
        $product->save();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'stock' => $product->stock,
                'message' => 'Stock updated.',
            ]);
        }

        return back()->with('success', "Stock for \"{$product->name}\" updated to {$product->stock}.");
    }

    /**
     * Duplicate an existing product for fast variant creation.
     */
    public function duplicate(Product $product)
    {
        $copyImages = [];
        foreach ($this->rawImagesArray($product) as $path) {
            if (Storage::disk('public')->exists($path)) {
                $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';
                $newPath = 'products/' . Str::uuid() . '.' . $ext;
                Storage::disk('public')->copy($path, $newPath);
                $copyImages[] = $newPath;
            }
        }

        $clone = Product::create([
            'name' => $product->name . ' (Copy)',
            'slug' => Str::slug($product->name . '-copy') . '-' . uniqid(),
            'description' => $product->description,
            'express_price' => $product->express_price,
            'standard_price' => $product->standard_price,
            'shipping_type' => $product->shipping_type,
            'stock' => $product->stock,
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'images' => $copyImages,
        ]);

        return redirect()
            ->route('admin.products.edit', $clone)
            ->with('success', 'Product duplicated. Adjust name, pricing, or stock below.');
    }

    /**
     * Promote a gallery image to index 0 (Main cover photo).
     */
    public function setMainImage(Product $product, int $index)
    {
        $images = $this->rawImagesArray($product);
        if (!isset($images[$index])) {
            return back()->with('error', 'Image not found.');
        }

        $selected = $images[$index];
        unset($images[$index]);
        array_unshift($images, $selected);
        $product->images = array_values($images);
        $product->save();

        return back()->with('success', 'Main product image updated.');
    }

    /**
     * Delete a single product image via dedicated DELETE route.
     */
    public function deleteImage(Product $product, int $index)
    {
        $images = $this->rawImagesArray($product);
        if (!isset($images[$index])) {
            return back()->with('error', 'Image not found.');
        }

        Storage::disk('public')->delete($images[$index]);
        unset($images[$index]);
        $product->images = array_values($images);
        $product->save();

        return back()->with('success', 'Image deleted successfully.');
    }

    /**
     * Bulk actions on selected products.
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'action' => ['required', 'in:delete,export,set_stock,move_category'],
            'bulk_stock' => ['nullable', 'integer', 'min:0'],
            'bulk_category_id' => ['nullable', 'exists:categories,id'],
        ]);

        $ids = $validated['product_ids'];
        $action = $validated['action'];

        if ($action === 'export') {
            return $this->exportCsv($request, $ids);
        }

        $products = Product::whereIn('id', $ids)->get();

        if ($action === 'set_stock') {
            $request->validate(['bulk_stock' => ['required', 'integer', 'min:0']]);
            $stock = (int) $request->input('bulk_stock');
            Product::whereIn('id', $ids)->update(['stock' => $stock]);
            return back()->with('success', "Updated stock to {$stock} for {$products->count()} product(s).");
        }

        if ($action === 'move_category') {
            $request->validate(['bulk_category_id' => ['required', 'exists:categories,id']]);
            $catId = (int) $request->input('bulk_category_id');
            foreach ($products as $p) {
                $p->category_id = $catId;
                // Clear brand if it belongs to a different category
                if ($p->brand_id && $p->brand && $p->brand->category_id && (int) $p->brand->category_id !== $catId) {
                    $p->brand_id = null;
                }
                $p->save();
            }
            return back()->with('success', "Moved {$products->count()} product(s) to the selected category.");
        }

        foreach ($products as $p) {
            foreach ($this->rawImagesArray($p) as $path) {
                Storage::disk('public')->delete($path);
            }
            $p->delete();
        }

        return back()->with('success', "Deleted {$products->count()} product(s).");
    }

    /**
     * Export filtered or selected products to CSV.
     */
    public function exportCsv(Request $request, ?array $selectedIds = null): StreamedResponse
    {
        $query = $this->buildFilteredQuery($request);
        if (!empty($selectedIds)) {
            $query->whereIn('id', $selectedIds);
        }
        $products = $query->get();

        $filename = 'diva-house-products-' . now()->format('Y-m-d-His') . '.csv';

        return response()->stream(function () use ($products) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'ID', 'Name', 'Slug', 'Category', 'Brand', 'Shipping Type',
                'Standard Price (RWF)', 'Express Price (RWF)', 'Display Price (RWF)',
                'Stock', 'Units Sold', 'Images Count', 'Created At',
            ]);

            foreach ($products as $p) {
                fputcsv($out, [
                    $p->id,
                    $p->name,
                    $p->slug,
                    $p->category?->name ?? '',
                    $p->brand?->name ?? '',
                    $p->shipping_type,
                    $p->standard_price ?? '',
                    $p->express_price ?? '',
                    $p->display_price,
                    $p->stock,
                    (int) ($p->units_sold ?? 0),
                    count($this->rawImagesArray($p)),
                    $p->created_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Delete product (and all its images).
     */
    public function destroy(Product $product)
    {
        foreach ($this->rawImagesArray($product) as $path) {
            Storage::disk('public')->delete($path);
        }

        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function buildFilteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->input('search', ''));
        $shippingType = (string) $request->input('shipping_type', '');
        $categoryId = (string) $request->input('category_id', '');
        $brandId = (string) $request->input('brand_id', '');
        $stockStatus = (string) $request->input('stock_status', '');
        $sortBy = (string) $request->input('sort', 'latest');

        $query = Product::with(['category', 'brand'])
            ->withCount(['orderItems as units_sold' => function ($q) {
                $q->selectRaw('COALESCE(SUM(quantity), 0)');
            }]);

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('brand', fn ($qb) => $qb->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('category', fn ($qc) => $qc->where('name', 'like', "%{$search}%"));

                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        if ($shippingType && in_array($shippingType, ['express_only', 'standard_only', 'both'], true)) {
            $query->where('shipping_type', $shippingType);
        }

        if ($categoryId !== '') {
            $query->where('category_id', $categoryId);
        }

        if ($brandId !== '') {
            $query->where('brand_id', $brandId);
        }

        if ($stockStatus === 'in_stock') {
            $query->where('stock', '>', 0);
        } elseif ($stockStatus === 'out_of_stock') {
            $query->where('stock', '<=', 0);
        } elseif ($stockStatus === 'low_stock') {
            $query->whereBetween('stock', [1, 5]);
        } elseif ($stockStatus === 'no_images') {
            $query->where(function (Builder $q) {
                $q->whereNull('images')
                    ->orWhere('images', '[]')
                    ->orWhere('images', '');
            });
        }

        switch ($sortBy) {
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'price_asc':
                $query->orderByRaw("CASE WHEN shipping_type IN ('both', 'standard_only') AND standard_price > 0 THEN standard_price ELSE COALESCE(express_price, 0) END ASC");
                break;
            case 'price_desc':
                $query->orderByRaw("CASE WHEN shipping_type IN ('both', 'standard_only') AND standard_price > 0 THEN standard_price ELSE COALESCE(express_price, 0) END DESC");
                break;
            case 'stock_asc':
                $query->orderBy('stock', 'asc');
                break;
            case 'stock_desc':
                $query->orderBy('stock', 'desc');
                break;
            case 'best_selling':
                $query->orderBy('units_sold', 'desc');
                break;
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            default:
                $query->latest();
        }

        return $query;
    }

    private function rawImagesArray(Product $product): array
    {
        $imgs = $product->images;
        if (is_array($imgs)) {
            return array_values(array_filter(array_map(fn ($s) => trim((string) $s), $imgs)));
        }

        if (is_string($imgs) && $imgs !== '') {
            $decoded = json_decode($imgs, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map(fn ($s) => trim((string) $s), $decoded)));
            }
        }

        return [];
    }

    private function hasRealImages(Product $product): bool
    {
        return count($this->rawImagesArray($product)) > 0;
    }
}
