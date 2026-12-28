<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Category;
use App\Models\Product;
use App\Models\Cart;
use App\Models\Promotion;
use App\Models\Brand;

class HomeController extends Controller
{
    // Redirect users based on role
    public function redirect()
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $usertype = Auth::user()->role;
    
    if ($usertype == 'admin') {
        return redirect()->route('filament.pages');
    } else {
        $user = auth()->user();

        // Fetch the cart count and cart items for the user
        $count = Cart::where('users_id', $user->id)->count();
        $cartItems = Cart::where('users_id', $user->id)
                          ->with('product')
                          ->get();

        return view('home', compact('count', 'cartItems'));
    }
}


    // Load home page with categories, showcase tiles, banners, and curated collections
    public function index()
    {
        $categories = Category::with(['brands.children'])
            ->withCount('products')
            ->orderByDesc('products_count')
            ->orderBy('name')
            ->get();

        // Single batch lookup for representative category product thumbnails (no N+1)
        $categoryProductSamples = Product::whereIn('category_id', $categories->pluck('id'))
            ->latest()
            ->get(['id', 'category_id', 'name', 'slug', 'images'])
            ->groupBy('category_id');

        $showcaseTiles = collect();

        foreach ($categories as $cat) {
            $samples = $categoryProductSamples->get($cat->id, collect());
            $chosen = $samples->first(fn ($p) => !empty($p->imagesArray())) ?? $samples->first();

            $showcaseTiles->push([
                'title' => $cat->name,
                'meta' => $cat->products_count > 0 ? $cat->products_count . ' items' : 'Explore',
                'url' => route('category.show', $cat->slug),
                'image' => $chosen ? $chosen->first_image_url : asset(\App\Models\Product::DEFAULT_IMAGE),
                'is_brand' => false,
            ]);
        }

        // Fill remaining SHEIN-style showcase slots with top featured brands that have products
        $featuredBrands = Brand::with(['latestProduct'])
            ->withCount('products')
            ->has('latestProduct')
            ->orderByDesc('products_count')
            ->take(16)
            ->get();

        foreach ($featuredBrands as $brand) {
            if ($showcaseTiles->count() >= 24) {
                break;
            }
            $latest = $brand->latestProduct;
            $showcaseTiles->push([
                'title' => $brand->name,
                'meta' => $brand->products_count . ' items',
                'url' => route('brand.show', $brand->slug),
                'image' => $latest ? $latest->first_image_url : asset(\App\Models\Product::DEFAULT_IMAGE),
                'is_brand' => true,
            ]);
        }

        // Active banners by slot
        $heroBanners = \App\Models\Banner::active()->position('hero_main')->ordered()->get();
        $heroSideBanners = \App\Models\Banner::active()->position('hero_side')->ordered()->get();
        $categoryTopBanners = \App\Models\Banner::active()->position('category_top')->ordered()->get();
        $midPageBanners = \App\Models\Banner::active()->position('mid_page')->ordered()->get();
        $footerAboveBanners = \App\Models\Banner::active()->position('footer_above')->ordered()->get();

        // Featured curated sections
        $bestSellers = Product::with(['category', 'promotion'])
            ->withCount('reviews')
            ->orderByDesc('reviews_count')
            ->limit(8)
            ->get();

        $newArrivals = Product::with(['category', 'promotion'])
            ->latest()
            ->limit(8)
            ->get();

        $onSale = Product::with(['category', 'promotion'])
            ->whereHas('promotion', function ($q) {
                $q->where('end_time', '>=', now());
            })
            ->limit(8)
            ->get();

        // Newest product per brand (All + top curated groups)
        $brandLatestAll = Brand::with([
                'category',
                'latestProduct' => fn ($q) => $q->with('category'),
            ])
            ->has('latestProduct')
            ->get()
            ->sortByDesc(fn ($b) => optional($b->latestProduct)->created_at)
            ->values()
            ->take(12);

        $brandLatest5 = Brand::with([
                'category',
                'latestProduct' => fn ($q) => $q->with('category')->where('category_id', 5),
            ])
            ->where('category_id', 5)
            ->has('latestProduct')
            ->get()
            ->sortByDesc(fn ($b) => optional($b->latestProduct)->created_at)
            ->values()
            ->take(12);

        $brandLatest15 = Brand::with([
                'category',
                'latestProduct' => fn ($q) => $q->with('category')->where('category_id', 15),
            ])
            ->where('category_id', 15)
            ->has('latestProduct')
            ->get()
            ->sortByDesc(fn ($b) => optional($b->latestProduct)->created_at)
            ->values()
            ->take(12);

        $cat5 = $categories->firstWhere('id', 5);
        $cat15 = $categories->firstWhere('id', 15);

        $count = 0;
        $cartItems = collect();
        if (Auth::check()) {
            $user = auth()->user();
            $count = Cart::where('users_id', $user->id)->count();
            $cartItems = Cart::where('users_id', $user->id)->with('product')->get();
        }

        $seo = \App\Helpers\SEOHelper::homeMeta();

        return view('home', compact(
            'categories',
            'showcaseTiles',
            'count',
            'cartItems',
            'heroBanners',
            'heroSideBanners',
            'categoryTopBanners',
            'midPageBanners',
            'footerAboveBanners',
            'bestSellers',
            'newArrivals',
            'onSale',
            'brandLatestAll',
            'brandLatest5',
            'brandLatest15',
            'cat5',
            'cat15',
            'seo'
        ));
    }
    // Show login page
    public function login()
    {
        $categories = Category::all(); // Fetch all categories
        return view('login', compact('categories'));
    }

    // Add product to cart
    public function addcart(Request $request, $id)
    {
        if (Auth::check()) {
            $user = auth()->user();
            $product = Product::find($id);

            if (!$product) {
                return redirect()->back()->with('error', 'Product not found');
            }

            // Get shipping type from request (default to 'standard')
            $shippingType = $request->input('shipping_type', 'standard');
            
            // Validate shipping type against product's available options
            if ($shippingType === 'express' && !$product->has_express) {
                $shippingType = 'standard';
            } elseif ($shippingType === 'standard' && !$product->has_standard) {
                $shippingType = 'express';
            }

            // Get the base price based on shipping type
            $basePrice = $product->getEffectivePrice($shippingType);

            // Check for active promotions (apply to the selected price)
            $promotion = $product->promotion()
                ->where('end_time', '>=', now())
                ->first();

            $discountedPrice = $promotion
                ? $basePrice * (1 - $promotion->discount_percentage / 100)
                : $basePrice;

            // Log applied price for debugging
            \Log::info('Applied Price:', [
                'price' => $discountedPrice, 
                'shipping_type' => $shippingType,
                'base_price' => $basePrice
            ]);

            // Create new cart entry
            $cart = new Cart;
            $cart->users_id = $user->id;
            $cart->product_id = $product->id;
            $cart->product_title = $product->name;
            $cart->price = $discountedPrice;
            $cart->shipping_type = $shippingType;
            $cart->quantity = $request->quantity ?? 1;
            $cart->image = json_encode($product->images);
            $cart->save();

            return redirect()->back()->with('message', 'Product Added Successfully');
        } else {
            // Instead of redirecting to the login route, set the error message in the session
            return redirect()->back()->with('error', 'You must log in first to add items to the cart');
        }
    }
    // Show product details
    public function showProduct($id)
    {
        $product = Product::with('category')->findOrFail($id);
        $categories = Category::with('brands')->get();
        $promotions = Promotion::where('product_id', $id)->get();
        $relatedProducts = Product::where('category_id', $product->category_id)
                                  ->where('id', '!=', $product->id)
                                  ->limit(4)
                                  ->get();

        $count = 0;
        $cartItems = collect();

        if (Auth::check()) {
            $user = auth()->user();
            $count = Cart::where('users_id', $user->id)->count();
            $cartItems = Cart::where('users_id', $user->id)
                             ->with('product')
                             ->get();
        }

        return view('product', compact('product', 'categories', 'promotions', 'relatedProducts', 'count', 'cartItems'));
    }
}
