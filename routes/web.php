<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

use App\Http\Controllers\{
    CategoryController,
    BrandController,
    GoogleAuthController,
    HomeController,
    ProductController,
    CartController,
    PromotionController,
    OrderController,
    DashboardController,
    ContactController,
    PaymentController,
    AddressController,
    NewsletterController,
    PageController,
    ReviewController,
    CheckoutController,
    CouponController,
    WeflexfyWebhookController
};

use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;


// =========================
// 🔐 Authentication Routes
// =========================
Auth::routes();

// =========================
// 🌐 Public Routes
// =========================
Route::get('/', [HomeController::class, 'index'])->name('home');

// PWA Offline Page
Route::view('/offline', 'offline')->name('offline');

// SEO: Sitemap for search engines
Route::get('/sitemap.xml', [App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

// Currency Conversion API
Route::get('/api/currency/rates', [App\Http\Controllers\CurrencyController::class, 'getRates'])->name('currency.rates');
Route::get('/api/currency/convert', [App\Http\Controllers\CurrencyController::class, 'convert'])->name('currency.convert');

Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
    ->name('newsletter.subscribe');

Route::get('/about', [PageController::class, 'about'])->name('about');

// External Booking / Ihuriro Link
Route::get('/booking', function () {
    return redirect()->away('https://ihuriro.divahousebeauty.com/');
})->name('booking.create');

// Products
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');

// Search / Category listing
Route::get('/search', [CategoryController::class, 'show'])->name('search');

// Canonical slug routes
Route::get('/category', [CategoryController::class, 'show'])
    ->name('category'); // index/search (no param)

Route::get('/category/{category:slug}', [CategoryController::class, 'show'])
    ->name('category.show'); // single category

Route::get('/brand/{brand:slug}', [BrandController::class, 'show'])
    ->name('brand.show');

// Legacy numeric ID redirects (keep old links alive)
Route::get('/category/{id}', function ($id) {
    $c = \App\Models\Category::findOrFail($id);
    return redirect()->route('category.show', ['category' => $c->slug], 301);
})->whereNumber('id');

Route::get('/brand/{id}', function ($id) {
    $b = \App\Models\Brand::findOrFail($id);
    return redirect()->route('brand.show', ['brand' => $b->slug], 301);
})->whereNumber('id');

// Promotions
Route::get('/deals', [PromotionController::class, 'index'])->name('deals');

// Contact
Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')   // up to 5 messages/minute
    ->name('contact.store');

// Google OAuth
Route::get('auth/google', [GoogleAuthController::class, 'redirect'])->name('google-auth');
Route::get('auth/google/call-back', [GoogleAuthController::class, 'callbackGoogle']);

// Legacy /home → /
Route::redirect('/home', '/');

// Test page: only top bar + auth modal
Route::view('/home2', 'home2')->name('home2');

Route::view('/currency-test', 'currency-test')->name('currency.test');
Route::view('/offline', 'offline')->name('offline');

// =========================
// 🧪 DEBUG / DIAGNOSTIC ROUTES
// (keep or remove as needed)
// =========================
Route::any('/payment/webhook-test', function(Request $request) {
    Log::info('🧪 Webhook test endpoint hit', [
        'method'  => $request->method(),
        'headers' => $request->headers->all(),
        'body'    => $request->all(),
    ]);

    return response()->json([
        'status'    => 'webhook_accessible',
        'timestamp' => now(),
        'method'    => $request->method(),
    ]);
});

Route::get('/webhook-config-check', function() {
    return response()->json([
        'weflexfy_config' => [
            'access_key'      => config('services.weflexfy.access_key') ? 'SET' : 'MISSING',
            'secret_key'      => config('services.weflexfy.secret_key') ? 'SET' : 'MISSING',
            'business_number' => config('services.weflexfy.business_number'),
        ],
        'webhook_url' => url('/payment/webhook'),
        'app_url'     => config('app.url'),
    ]);
});

Route::get('/test-order-lookup/{token}', function($token) {
    $order = \App\Models\Order::where('payment_token', $token)->first();

    if ($order) {
        return response()->json([
            'found'   => true,
            'order'   => $order,
            'status'  => $order->status,
            'is_paid' => $order->is_paid,
        ]);
    }

    return response()->json([
        'found'         => false,
        'token_searched'=> $token,
        'all_orders'    => \App\Models\Order::select('id', 'payment_token', 'status')
                                ->latest()->take(5)->get(),
    ]);
});

// =========================
// 💳 Payment & Webhook Routes
// =========================
Route::group(['prefix' => 'payment'], function () {
    // Payment initiation
    Route::post('/initiate', [PaymentController::class, 'initiate'])->name('payment.public.initiate');

    // Payment iframe display
    Route::get('/iframe', [PaymentController::class, 'showIframe'])->name('payment.iframe');

    // Payment status polling (AJAX)
    Route::get('/status/{id}', [PaymentController::class, 'checkOrderStatus'])->name('payment.status');

    // Payment success/failure pages (supports both path parameter and query string)
    Route::get('/success/{order?}', [PaymentController::class, 'success'])->name('payment.public.success');
    Route::get('/failed/{order?}', [PaymentController::class, 'failed'])->name('payment.public.failed');

    // Payment retry
    Route::get('/retry/{order}', [PaymentController::class, 'retryPayment'])->name('payment.retry');
});

// IMPORTANT: Webhook endpoint (must be accessible without CSRF protection)
Route::post('/payment/webhook', [PaymentController::class, 'handleWebhook'])->name('payment.webhook');

// Weflexfy Payment & Withdrawal Webhooks
Route::post('/webhooks/weflexfy', [App\Http\Controllers\WeflexfyWebhookController::class, 'handle'])->name('webhooks.weflexfy');
Route::post('/webhooks/weflexfy/withdrawal', [App\Http\Controllers\WeflexfyWebhookController::class, 'handle'])->name('webhooks.weflexfy.withdrawal');


// =========================
// 🔐 Authenticated User Routes
// =========================
Route::middleware(['auth'])->group(function () {

    // Shared dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Dashboard API Routes (for AJAX calls)
    Route::prefix('dashboard/api')->group(function () {
        Route::get('/monthly-revenue', [DashboardController::class, 'getMonthlyRevenue'])->name('dashboard.api.monthly-revenue');
        Route::get('/order-status', [DashboardController::class, 'getOrderStatusDistribution'])->name('dashboard.api.order-status');
        Route::get('/top-products/{limit?}', [DashboardController::class, 'getTopProducts'])->name('dashboard.api.top-products');
        Route::get('/recent-activity', [DashboardController::class, 'getRecentActivity'])->name('dashboard.api.recent-activity');
    });

    // Orders & Payment (customer / checkout side)
    Route::post('/place-order', [OrderController::class, 'placeOrder'])->name('order.place');
    Route::get('/order-payment/{order}', [OrderController::class, 'paymentPage'])->name('order.payment');

    // Cart
    Route::post('/addcart/{id}', [HomeController::class, 'addcart']);
    Route::get('/cart', [CartController::class, 'cart'])->name('cart');
    Route::get('/cart-items', [CartController::class, 'getCartItems']);
    Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/apply-coupon', [CartController::class, 'applyCoupon'])->name('cart.applyCoupon');
    Route::post('/cart/remove-coupon', [CartController::class, 'removeCoupon'])->name('cart.removeCoupon');

    // Wishlist
    Route::get('/wishlist', [App\Http\Controllers\WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/add/{product}', [App\Http\Controllers\WishlistController::class, 'add'])->name('wishlist.add');
    Route::delete('/wishlist/remove/{product}', [App\Http\Controllers\WishlistController::class, 'remove'])->name('wishlist.remove');
    Route::post('/wishlist/move-to-cart/{product}', [App\Http\Controllers\WishlistController::class, 'moveToCart'])->name('wishlist.moveToCart');
    Route::get('/wishlist/count', [App\Http\Controllers\WishlistController::class, 'getCount'])->name('wishlist.count');
    
    // Checkout
    Route::get('/checkout', [App\Http\Controllers\CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout/process', [App\Http\Controllers\CheckoutController::class, 'process'])->name('checkout.process');
    
    // Coupons
    Route::post('/coupon/apply', [App\Http\Controllers\CouponController::class, 'apply'])->name('coupon.apply');
    Route::delete('/coupon/remove', [App\Http\Controllers\CouponController::class, 'remove'])->name('coupon.remove');
    
    // Reviews
    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('/reviews/{review}/edit', [ReviewController::class, 'edit'])->name('reviews.edit');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    
    // Orders (Customer)
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    
    // Payment
    Route::post('/payment/initiate', [App\Http\Controllers\PaymentController::class, 'initiateCheckout'])->name('payment.initiate');
    Route::get('/payment/success/{order?}', [App\Http\Controllers\PaymentController::class, 'success'])->name('payment.success');
    Route::get('/payment/failed/{order?}', [App\Http\Controllers\PaymentController::class, 'failed'])->name('payment.failed');

    // Shipping Payment
    Route::post('/shipping/pay', [App\Http\Controllers\PaymentController::class, 'initiateShippingPayment'])->name('shipping.pay');
    Route::get('/shipping/success', [App\Http\Controllers\PaymentController::class, 'shippingPaymentSuccess'])->name('shipping.payment.success');


    // Address management routes
    Route::resource('my-addresses', AddressController::class)->names([
        'index'   => 'address.index',
        'create'  => 'address.create',
        'store'   => 'address.store',
        'edit'    => 'address.edit',
        'update'  => 'address.update',
        'destroy' => 'address.destroy',
    ])->except('show')->parameters([
        'my-addresses' => 'address',
    ]);

    // Additional address routes
    Route::patch('my-addresses/{address}/set-default', [AddressController::class, 'setAsDefault'])
        ->name('address.set-default');

    // Reviews
    Route::post('/products/{product}/reviews', [ReviewController::class, 'store'])->name('reviews.product.store');
    Route::get('/products/{product}/can-review', [ReviewController::class, 'canReview'])->name('reviews.canReview');

    // Profile Management
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
});

// =========================
// 🛠 Admin Routes (Role Protected)
// =========================
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->group(function () {

        // Admin main dashboard
        Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])
            ->name('admin.dashboard');

        // Admin Products (slug-based, names admin.products.*)
        Route::get('/products/export', [AdminProductController::class, 'exportCsv'])->name('admin.products.export');
        Route::post('/products/bulk', [AdminProductController::class, 'bulkAction'])->name('admin.products.bulk');
        Route::resource('products', AdminProductController::class)
            ->scoped(['product' => 'slug'])
            ->names('admin.products');

        // Extra product actions & image management
        Route::patch('/products/{product}/stock', [AdminProductController::class, 'updateStock'])
            ->name('admin.products.updateStock');
        Route::post('/products/{product}/duplicate', [AdminProductController::class, 'duplicate'])
            ->name('admin.products.duplicate');
        Route::put('/products/{product}/images/{index}/main', [AdminProductController::class, 'setMainImage'])
            ->name('admin.products.setMainImage');
        Route::delete('/products/{product}/images/{index}', [AdminProductController::class, 'deleteImage'])
            ->name('admin.products.deleteImage');

        // Product Import Routes
        Route::get('/products-import', [\App\Http\Controllers\Admin\ProductImportController::class, 'showForm'])
            ->name('admin.products.import');
        Route::post('/products-import', [\App\Http\Controllers\Admin\ProductImportController::class, 'import'])
            ->name('admin.products.import.process');
        Route::get('/products-import/template', [\App\Http\Controllers\Admin\ProductImportController::class, 'downloadTemplate'])
            ->name('admin.products.import.template');

        // Bulk Image Import Routes
        Route::prefix('bulk-import')->name('admin.bulk-import.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\BulkImageImportController::class, 'index'])->name('index');
            Route::post('/upload', [\App\Http\Controllers\Admin\BulkImageImportController::class, 'upload'])->name('upload');
            Route::get('/{batch}/crop', [\App\Http\Controllers\Admin\BulkImageImportController::class, 'cropPage'])->name('crop');
            Route::post('/crop/save', [\App\Http\Controllers\Admin\BulkImageImportController::class, 'saveCrop'])->name('crop.save');
            Route::post('/crop/auto', [\App\Http\Controllers\Admin\BulkImageImportController::class, 'cropAllAuto'])->name('crop.auto');
            Route::get('/{batch}/preview', [\App\Http\Controllers\Admin\BulkImageImportController::class, 'preview'])->name('preview');
            Route::patch('/items/{item}', [\App\Http\Controllers\Admin\BulkImageImportController::class, 'updateItem'])->name('items.update');
            Route::delete('/items/{item}', [\App\Http\Controllers\Admin\BulkImageImportController::class, 'destroyItem'])->name('items.destroy');
            Route::get('/{batch}/progress', [\App\Http\Controllers\Admin\BulkImageImportController::class, 'batchProgress'])->name('progress');
            Route::post('/{batch}/insert', [\App\Http\Controllers\Admin\BulkImageImportController::class, 'insertAll'])->name('insert');
            Route::delete('/{batch}', [\App\Http\Controllers\Admin\BulkImageImportController::class, 'destroy'])->name('destroy');
        });

        // Admin Brands (slug-based, no show)
        Route::post('/brands/bulk', [AdminBrandController::class, 'bulkAction'])->name('admin.brands.bulk');
        Route::resource('brands', AdminBrandController::class)
            ->scoped(['brand' => 'slug'])
            ->except(['show'])
            ->names('admin.brands');

        // Admin Categories CRUD
        Route::post('/categories/bulk', [\App\Http\Controllers\Admin\CategoryController::class, 'bulkAction'])->name('admin.categories.bulk');
        Route::resource('categories', \App\Http\Controllers\Admin\CategoryController::class)
            ->except(['show'])
            ->names('admin.categories');

        // Admin Coupons
        Route::post('/coupons/bulk', [\App\Http\Controllers\Admin\CouponController::class, 'bulkAction'])->name('admin.coupons.bulk');
        Route::post('/coupons/{coupon}/toggle', [\App\Http\Controllers\Admin\CouponController::class, 'toggle'])->name('admin.coupons.toggle');
        Route::resource('coupons', \App\Http\Controllers\Admin\CouponController::class)
            ->except(['show'])
            ->names('admin.coupons');
        
        // Admin Banners
        Route::post('/banners/bulk', [\App\Http\Controllers\Admin\BannerController::class, 'bulkAction'])->name('admin.banners.bulk');
        Route::post('/banners/{banner}/toggle', [\App\Http\Controllers\Admin\BannerController::class, 'toggle'])->name('admin.banners.toggle');
        Route::resource('banners', \App\Http\Controllers\Admin\BannerController::class)
            ->except(['show'])
            ->names('admin.banners');

        // Admin User Management
        Route::get('/users/export', [\App\Http\Controllers\Admin\UserController::class, 'exportCsv'])->name('admin.users.export');
        Route::post('/users/bulk', [\App\Http\Controllers\Admin\UserController::class, 'bulkAction'])->name('admin.users.bulk');
        Route::resource('users', \App\Http\Controllers\Admin\UserController::class)
            ->names('admin.users');

        // Admin Newsletter
        Route::get('/newsletter', [\App\Http\Controllers\Admin\NewsletterController::class, 'index'])->name('admin.newsletter.index');
        Route::post('/newsletter/subscribers', [\App\Http\Controllers\Admin\NewsletterController::class, 'store'])->name('admin.newsletter.store');
        Route::get('/newsletter/export', [\App\Http\Controllers\Admin\NewsletterController::class, 'exportCsv'])->name('admin.newsletter.export');
        Route::post('/newsletter/bulk', [\App\Http\Controllers\Admin\NewsletterController::class, 'bulkAction'])->name('admin.newsletter.bulk');
        Route::get('/newsletter/send', [\App\Http\Controllers\Admin\NewsletterController::class, 'create'])->name('admin.newsletter.create');
        Route::post('/newsletter/send', [\App\Http\Controllers\Admin\NewsletterController::class, 'send'])->name('admin.newsletter.send');
        Route::delete('/newsletter/{id}', [\App\Http\Controllers\Admin\NewsletterController::class, 'destroy'])->name('admin.newsletter.destroy');

        // Admin Orders Routes (names admin.orders.*)
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('admin.orders.index');
        Route::get('/orders/export', [AdminOrderController::class, 'exportCsv'])->name('admin.orders.export');
        Route::post('/orders/bulk', [AdminOrderController::class, 'bulkAction'])->name('admin.orders.bulk');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('admin.orders.show');
        Route::get('/orders/{order}/invoice', [AdminOrderController::class, 'invoice'])->name('admin.orders.invoice');
        Route::put('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('admin.orders.updateStatus');
        Route::put('/orders/{order}/mark-paid', [AdminOrderController::class, 'markPaid'])->name('admin.orders.markPaid');
        Route::put('/orders/{order}/shipping', [AdminOrderController::class, 'updateShippingCost'])->name('admin.orders.updateShipping');
        Route::put('/orders/{order}/shipping-paid', [AdminOrderController::class, 'markShippingPaid'])->name('admin.orders.markShippingPaid');
        Route::post('/orders/{order}/notes', [AdminOrderController::class, 'addNote'])->name('admin.orders.addNote');
        Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])->name('admin.orders.destroy');

        // Admin Wallet & Withdrawals
        Route::get('/withdraw', [\App\Http\Controllers\Admin\WithdrawController::class, 'index'])->name('admin.withdraw.index');
        Route::get('/withdraw/balance', [\App\Http\Controllers\Admin\WithdrawController::class, 'balance'])->name('admin.withdraw.balance');
        Route::post('/withdraw', [\App\Http\Controllers\Admin\WithdrawController::class, 'store'])->name('admin.withdraw.store');
        Route::post('/withdraw/{withdrawal}/retry', [\App\Http\Controllers\Admin\WithdrawController::class, 'retry'])->name('admin.withdraw.retry');

        // Admin Dashboard API & Analytics Routes (for admin panel charts & command bar)
        Route::prefix('api')->group(function () {
            Route::get('/analytics', [\App\Http\Controllers\Admin\DashboardController::class, 'analytics'])->name('admin.api.analytics');
            Route::get('/quick-search', [\App\Http\Controllers\Admin\DashboardController::class, 'quickSearch'])->name('admin.api.quick-search');
            Route::get('/monthly-revenue', [\App\Http\Controllers\Admin\DashboardController::class, 'getMonthlyRevenue'])->name('admin.api.monthly-revenue');
            Route::get('/order-status-distribution', [\App\Http\Controllers\Admin\DashboardController::class, 'getOrderStatusDistribution'])->name('admin.api.order-status');
            Route::get('/top-products/{limit?}', [\App\Http\Controllers\Admin\DashboardController::class, 'getTopProducts'])->name('admin.api.top-products');

            Route::get('/customers-overview', function () {
                if (!auth()->user() || auth()->user()->role !== 'admin') {
                    abort(403);
                }

                $totalCustomers = \App\Models\User::where('role', 'customer')->count();
                $newCustomersToday = \App\Models\User::where('role', 'customer')->whereDate('created_at', today())->count();
                $activeCustomers = \App\Models\User::where('role', 'customer')->whereHas('orders')->count();

                return response()->json([
                    'total_customers'  => $totalCustomers,
                    'new_today'        => $newCustomersToday,
                    'active_customers' => $activeCustomers,
                ]);
            })->name('admin.api.customers-overview');
        });

        Route::get('/analytics/export', [\App\Http\Controllers\Admin\DashboardController::class, 'exportCsv'])->name('admin.analytics.export');
        Route::post('/analytics/setup', [\App\Http\Controllers\Admin\DashboardController::class, 'setupVisitorTracking'])->name('admin.analytics.setup');

        // Admin Reviews
        Route::get('/reviews', [\App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('admin.reviews.index');
        Route::post('/reviews/bulk', [\App\Http\Controllers\Admin\ReviewController::class, 'bulkAction'])->name('admin.reviews.bulk');
        Route::post('/reviews/{review}/approve', [\App\Http\Controllers\Admin\ReviewController::class, 'approve'])->name('admin.reviews.approve');
        Route::post('/reviews/{review}/reject', [\App\Http\Controllers\Admin\ReviewController::class, 'reject'])->name('admin.reviews.reject');
        Route::delete('/reviews/{review}', [\App\Http\Controllers\Admin\ReviewController::class, 'destroy'])->name('admin.reviews.destroy');
    });

// =========================
// 🧪 Testing Routes
// =========================
Route::get('/admin/test-auth', function () {
    return '✅ You are allowed';
})->middleware(['auth', 'role:admin']);
