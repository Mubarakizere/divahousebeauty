<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbandonedCart;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\CurrencyRate;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\SiteVisit;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    private const EXCLUDED_ORDER_STATUSES = ['cancelled', 'failed', 'refunded'];
    private const OPEN_ORDER_STATUSES = ['pending', 'pending_payment', 'confirmed', 'paid', 'processing'];
    private const COMPLETED_ORDER_STATUSES = ['completed', 'delivered'];

    public function index(Request $request)
    {
        $range = $this->normalizeRange($request->query('range', '30d'));
        $analytics = $this->buildAnalyticsPayload($range);

        return view('admin.dashboard', [
            'initialRange' => $range,
            'analytics' => $analytics,
        ]);
    }

    /**
     * AJAX endpoint returning full dashboard analytics for the selected period.
     */
    public function analytics(Request $request)
    {
        $range = $this->normalizeRange($request->query('range', '30d'));

        return response()->json($this->buildAnalyticsPayload($range));
    }

    /**
     * Quick search across orders, products, and customers for the top-bar command palette.
     */
    public function quickSearch(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['orders' => [], 'products' => [], 'users' => []]);
        }

        $orders = Order::query()
            ->where(function ($query) use ($q) {
                $query->where('masked_order_id', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%")
                    ->orWhere('customer_email', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%")
                    ->orWhere('id', is_numeric($q) ? (int) $q : -1);
            })
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Order $o) => [
                'id' => $o->id,
                'label' => $o->masked_order_id ?: ('#' . $o->id),
                'sub' => ($o->customer_name ?? 'Guest') . ' · RWF ' . number_format((float) $o->total, 0),
                'status' => $o->status,
                'url' => route('admin.orders.show', $o->id),
            ]);

        $products = Product::query()
            ->with('category')
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%")
                    ->orWhere('id', is_numeric($q) ? (int) $q : -1);
            })
            ->limit(5)
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'label' => $p->name,
                'sub' => ($p->category?->name ?? 'Uncategorized') . ' · Stock: ' . $p->stock . ' · RWF ' . number_format($p->display_price, 0),
                'url' => route('admin.products.edit', $p),
            ]);

        $users = User::query()
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            })
            ->limit(5)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'label' => $u->name,
                'sub' => $u->email . ' · ' . ucfirst($u->role),
                'url' => route('admin.users.edit', $u),
            ]);

        return response()->json([
            'orders' => $orders,
            'products' => $products,
            'users' => $users,
        ]);
    }

    /**
     * One-click creation of site_visits table if deployed via FTP without SSH migrations.
     */
    public function setupVisitorTracking()
    {
        if (!SiteVisit::tableExists()) {
            try {
                Artisan::call('migrate', [
                    '--path' => 'database/migrations/2026_12_28_000001_create_site_visits_table.php',
                    '--force' => true,
                ]);
                if (!SiteVisit::tableExists()) {
                    SiteVisit::ensureTable();
                }
            } catch (\Throwable $e) {
                return back()->with('error', 'Could not initialize visitor tracking table: ' . $e->getMessage());
            }
        }

        return back()->with('success', 'Visitor & page analytics tracking is now active.');
    }

    /**
     * Export current period summary & daily breakdown to CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $range = $this->normalizeRange($request->query('range', '30d'));
        $data = $this->buildAnalyticsPayload($range);
        $filename = 'diva-house-analytics-' . $range . '-' . now()->format('Y-m-d') . '.csv';

        return response()->stream(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Diva House Beauty Analytics Report', $data['period']['label']]);
            fputcsv($out, ['Generated At', now()->toDateTimeString()]);
            fputcsv($out, []);

            fputcsv($out, ['Executive Summary', 'Value']);
            fputcsv($out, ['Gross Revenue (RWF)', $data['kpis']['gross_revenue']['value']]);
            fputcsv($out, ['Collected Revenue (RWF)', $data['kpis']['gross_revenue']['collected']]);
            fputcsv($out, ['Orders Placed', $data['kpis']['orders']['value']]);
            fputcsv($out, ['Average Order Value (RWF)', $data['kpis']['orders']['aov']]);
            fputcsv($out, ['Unique Visitors', $data['kpis']['visitors']['unique_visitors']]);
            fputcsv($out, ['Page Views', $data['kpis']['visitors']['page_views']]);
            fputcsv($out, ['New Customers', $data['kpis']['customers']['new_customers']]);
            fputcsv($out, ['Shipping Collected (RWF)', $data['kpis']['shipping']['collected']]);
            fputcsv($out, []);

            fputcsv($out, ['Period Breakdown', 'Gross Revenue (RWF)', 'Paid Revenue (RWF)', 'Orders', 'Unique Visitors', 'Page Views', 'New Signups']);
            $ts = $data['charts']['timeseries'];
            foreach ($ts['labels'] as $idx => $label) {
                fputcsv($out, [
                    $label,
                    $ts['revenue'][$idx] ?? 0,
                    $ts['paid_revenue'][$idx] ?? 0,
                    $ts['orders'][$idx] ?? 0,
                    $ts['visitors'][$idx] ?? 0,
                    $ts['page_views'][$idx] ?? 0,
                    $ts['new_users'][$idx] ?? 0,
                ]);
            }

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Legacy JSON endpoints (kept compatible and database-driver-agnostic).
     */
    public function getMonthlyRevenue()
    {
        $year = (int) date('Y');
        $orders = Order::whereYear('created_at', $year)
            ->whereNotIn('status', self::EXCLUDED_ORDER_STATUSES)
            ->get(['total', 'created_at']);

        $byMonth = [];
        foreach ($orders as $order) {
            $m = (int) $order->created_at->format('n');
            $byMonth[$m] = ($byMonth[$m] ?? 0) + (float) $order->total;
        }
        ksort($byMonth);

        $result = [];
        foreach ($byMonth as $month => $revenue) {
            $result[] = ['month' => $month, 'revenue' => $revenue];
        }

        return response()->json($result);
    }

    public function getOrderStatusDistribution()
    {
        $statusData = Order::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        return response()->json($statusData);
    }

    public function getTopProducts($limit = 5)
    {
        $topProducts = Product::withCount(['orderItems as total_sold' => function ($query) {
            $query->selectRaw('COALESCE(SUM(quantity), 0)');
        }])
            ->orderBy('total_sold', 'desc')
            ->take((int) $limit)
            ->get();

        return response()->json($topProducts);
    }

    // ------------------------------------------------------------------
    // Core Analytics Engine
    // ------------------------------------------------------------------

    public function buildAnalyticsPayload(string $range): array
    {
        [$start, $end, $prevStart, $prevEnd, $granularity, $label] = $this->resolveWindow($range);

        $periodOrders = Order::query()
            ->when($start, fn ($q) => $q->whereBetween('created_at', [$start, $end]))
            ->get([
                'id', 'user_id', 'masked_order_id', 'customer_name', 'customer_email',
                'total', 'status', 'payment_status', 'payment_method', 'is_paid',
                'shipping_cost', 'shipping_paid', 'created_at',
            ]);

        $prevOrders = $prevStart
            ? Order::whereBetween('created_at', [$prevStart, $prevEnd])->get([
                'id', 'total', 'status', 'is_paid', 'shipping_cost', 'shipping_paid', 'created_at',
            ])
            : collect();

        $validPeriodOrders = $periodOrders->reject(fn ($o) => in_array($o->status, self::EXCLUDED_ORDER_STATUSES, true));
        $validPrevOrders = $prevOrders->reject(fn ($o) => in_array($o->status, self::EXCLUDED_ORDER_STATUSES, true));

        $grossRevenue = (float) $validPeriodOrders->sum('total');
        $prevGrossRevenue = (float) $validPrevOrders->sum('total');

        $collectedRevenue = (float) $periodOrders->where('is_paid', true)->sum('total');
        $outstandingRevenue = (float) $validPeriodOrders->where('is_paid', false)->sum('total');

        $ordersCount = $periodOrders->count();
        $prevOrdersCount = $prevOrders->count();
        $validOrdersCount = $validPeriodOrders->count();
        $aov = $validOrdersCount > 0 ? round($grossRevenue / $validOrdersCount, 0) : 0;

        $openOrdersCount = Order::whereIn('status', self::OPEN_ORDER_STATUSES)->count();
        $completedAllTime = Order::whereIn('status', self::COMPLETED_ORDER_STATUSES)->count();
        $paidOrdersPeriod = $periodOrders->where('is_paid', true)->count();
        $unpaidOrdersAll = Order::where('is_paid', false)->whereNotIn('status', self::EXCLUDED_ORDER_STATUSES)->count();

        $todayRevenue = (float) Order::whereDate('created_at', today())
            ->whereNotIn('status', self::EXCLUDED_ORDER_STATUSES)
            ->sum('total');
        $todayOrders = Order::whereDate('created_at', today())->count();

        // Shipping metrics
        $shippingCollectedPeriod = (float) $periodOrders->where('shipping_paid', true)->sum('shipping_cost');
        $shippingCollectedAll = (float) Order::where('shipping_paid', true)->sum('shipping_cost');
        $shippingPendingOrders = Order::where('shipping_cost', '>', 0)->where('shipping_paid', false)->get(['shipping_cost']);
        $shippingPendingAmount = (float) $shippingPendingOrders->sum(fn ($o) => round((float) $o->shipping_cost * 1.05, 0));

        // Users & Customers
        $totalCustomers = User::where('role', 'customer')->count();
        $newCustomersPeriod = User::where('role', 'customer')
            ->when($start, fn ($q) => $q->whereBetween('created_at', [$start, $end]))
            ->get(['id', 'created_at']);
        $prevNewCustomers = $prevStart
            ? User::where('role', 'customer')->whereBetween('created_at', [$prevStart, $prevEnd])->count()
            : 0;
        $newCustomersToday = User::where('role', 'customer')->whereDate('created_at', today())->count();

        $activeBuyersCount = User::where('role', 'customer')->has('orders')->count();
        $repeatBuyersCount = User::where('role', 'customer')->has('orders', '>=', 2)->count();
        $zeroOrderCustomersCount = max(0, $totalCustomers - $activeBuyersCount);
        $buyerActivationRate = $totalCustomers > 0 ? round(($activeBuyersCount / $totalCustomers) * 100, 1) : 0;

        $newsletterTotal = $this->safeTableExists('newsletter_subscribers') ? NewsletterSubscriber::count() : 0;
        $newsletterNew = $this->safeTableExists('newsletter_subscribers')
            ? NewsletterSubscriber::when($start, fn ($q) => $q->whereBetween('created_at', [$start, $end]))->count()
            : 0;

        // Visitor & Page View Analytics
        $trackingEnabled = SiteVisit::tableExists();
        $periodVisits = collect();
        $prevUniqueVisitors = 0;
        $liveOnline = 0;

        if ($trackingEnabled) {
            $periodVisits = SiteVisit::human()
                ->when($start, fn ($q) => $q->whereBetween('created_at', [$start, $end]))
                ->get([
                    'id', 'visitor_id', 'session_id', 'user_id', 'path', 'route_name', 'page_type',
                    'product_id', 'category_id', 'referrer_domain', 'device_type',
                    'browser', 'os', 'created_at',
                ]);

            if ($prevStart) {
                $prevUniqueVisitors = SiteVisit::human()
                    ->whereBetween('created_at', [$prevStart, $prevEnd])
                    ->distinct('visitor_id')
                    ->count('visitor_id');
            }

            $liveOnline = SiteVisit::human()
                ->where('created_at', '>=', now()->subMinutes(15))
                ->distinct('visitor_id')
                ->count('visitor_id');
        }

        $pageViewsCount = $periodVisits->count();
        $uniqueVisitorsCount = $periodVisits->pluck('visitor_id')->unique()->count();
        $pagesPerVisit = $uniqueVisitorsCount > 0 ? round($pageViewsCount / $uniqueVisitorsCount, 1) : 0;
        $botHitsCount = $trackingEnabled
            ? SiteVisit::where('is_bot', true)->when($start, fn ($q) => $q->whereBetween('created_at', [$start, $end]))->count()
            : 0;

        // Returning vs new visitors
        $returningVisitorsCount = 0;
        if ($trackingEnabled && $uniqueVisitorsCount > 0) {
            if ($start) {
                $visitorIds = $periodVisits->pluck('visitor_id')->unique()->take(2000)->all();
                $returningVisitorsCount = SiteVisit::human()
                    ->whereIn('visitor_id', $visitorIds)
                    ->where('created_at', '<', $start)
                    ->distinct('visitor_id')
                    ->count('visitor_id');
            } else {
                $returningVisitorsCount = $periodVisits->groupBy('visitor_id')
                    ->filter(fn ($g) => $g->pluck('session_id')->filter()->unique()->count() > 1 || $g->map(fn ($v) => $v->created_at?->format('Y-m-d'))->unique()->count() > 1)
                    ->count();
            }
        }
        $newVisitorsCount = max(0, $uniqueVisitorsCount - $returningVisitorsCount);

        // Carts & Abandonment
        $activeCartItems = $this->safeTableExists('carts') ? Cart::sum('quantity') : 0;
        $activeCartValue = $this->safeTableExists('carts')
            ? (float) Cart::selectRaw('COALESCE(SUM(price * quantity), 0) as total')->value('total')
            : 0.0;
        $activeCartUsers = $this->safeTableExists('carts') ? Cart::distinct('users_id')->count('users_id') : 0;
        $abandonedStats = $this->safeTableExists('abandoned_carts') ? AbandonedCart::getStats() : null;

        // Conversion rate
        $visitorToOrderRate = $uniqueVisitorsCount > 0
            ? round(($ordersCount / $uniqueVisitorsCount) * 100, 2)
            : 0.0;
        $paidRate = $ordersCount > 0
            ? round(($paidOrdersPeriod / $ordersCount) * 100, 1)
            : 0.0;

        // Build Time Series Buckets
        $timeseries = $this->buildTimeSeries($start, $end, $granularity, $periodOrders, $periodVisits, $newCustomersPeriod);

        // Funnel
        $productViews = $periodVisits->where('page_type', 'product')->count();
        $cartCheckoutVisits = $periodVisits->whereIn('page_type', ['cart', 'checkout'])->pluck('visitor_id')->unique()->count();
        $fulfilledInPeriod = $periodOrders->whereIn('status', ['shipped', 'out_for_delivery', 'completed', 'delivered'])->count();

        $funnel = [
            ['label' => 'Store Visitors', 'count' => $uniqueVisitorsCount, 'color' => '#111315'],
            ['label' => 'Product Views', 'count' => $productViews, 'color' => '#374151'],
            ['label' => 'Cart / Checkout Intent', 'count' => max($cartCheckoutVisits, $activeCartUsers), 'color' => '#C5A059'],
            ['label' => 'Orders Placed', 'count' => $ordersCount, 'color' => '#2563EB'],
            ['label' => 'Paid Orders', 'count' => $paidOrdersPeriod, 'color' => '#059669'],
            ['label' => 'Shipped / Completed', 'count' => $fulfilledInPeriod, 'color' => '#047857'],
        ];

        // Order status pipeline
        $allOrdersForPipeline = Order::all(['status', 'total']);
        $pipelineGroups = [
            ['key' => 'pending', 'label' => 'Awaiting Payment', 'statuses' => ['pending', 'pending_payment'], 'color' => '#D97706'],
            ['key' => 'confirmed', 'label' => 'Confirmed / Paid', 'statuses' => ['confirmed', 'paid'], 'color' => '#2563EB'],
            ['key' => 'processing', 'label' => 'Processing', 'statuses' => ['processing'], 'color' => '#6366F1'],
            ['key' => 'shipped', 'label' => 'In Transit', 'statuses' => ['shipped', 'out_for_delivery'], 'color' => '#8B5CF6'],
            ['key' => 'completed', 'label' => 'Completed', 'statuses' => ['completed', 'delivered'], 'color' => '#059669'],
            ['key' => 'cancelled', 'label' => 'Cancelled / Failed', 'statuses' => ['cancelled', 'failed', 'refunded'], 'color' => '#E11D48'],
        ];
        $ordersPipeline = collect($pipelineGroups)->map(function ($group) use ($allOrdersForPipeline) {
            $matching = $allOrdersForPipeline->whereIn('status', $group['statuses']);
            return [
                'key' => $group['key'],
                'label' => $group['label'],
                'color' => $group['color'],
                'count' => $matching->count(),
                'amount' => (float) $matching->sum('total'),
            ];
        })->values();

        $visitorsAnalytics = $this->buildVisitorBreakdowns($periodVisits, $trackingEnabled);
        $catalogAndSales = $this->buildCatalogAndSales($start, $end);
        $paymentsAndMarketing = $this->buildPaymentsAndMarketing($start, $end, $periodOrders);
        $customersAndActivity = $this->buildCustomersAndActivity($start, $end);

        return [
            'period' => [
                'range' => $range,
                'label' => $label,
                'granularity' => $granularity,
                'start' => $start?->toDateString(),
                'end' => $end->toDateString(),
            ],
            'kpis' => [
                'gross_revenue' => [
                    'value' => $grossRevenue,
                    'prev' => $prevGrossRevenue,
                    'delta_pct' => $this->calcDelta($grossRevenue, $prevGrossRevenue),
                    'collected' => $collectedRevenue,
                    'outstanding' => $outstandingRevenue,
                    'today' => $todayRevenue,
                    'sparkline' => array_slice($timeseries['revenue'], -12),
                ],
                'orders' => [
                    'value' => $ordersCount,
                    'prev' => $prevOrdersCount,
                    'delta_pct' => $this->calcDelta($ordersCount, $prevOrdersCount),
                    'aov' => $aov,
                    'today' => $todayOrders,
                    'open_all_time' => $openOrdersCount,
                    'completed_all_time' => $completedAllTime,
                    'paid_in_period' => $paidOrdersPeriod,
                    'unpaid_all_time' => $unpaidOrdersAll,
                    'sparkline' => array_slice($timeseries['orders'], -12),
                ],
                'visitors' => [
                    'tracking_enabled' => $trackingEnabled,
                    'unique_visitors' => $uniqueVisitorsCount,
                    'prev' => $prevUniqueVisitors,
                    'delta_pct' => $this->calcDelta($uniqueVisitorsCount, $prevUniqueVisitors),
                    'page_views' => $pageViewsCount,
                    'pages_per_visit' => $pagesPerVisit,
                    'live_online' => $liveOnline,
                    'new_visitors' => $newVisitorsCount,
                    'returning_visitors' => $returningVisitorsCount,
                    'bot_hits' => $botHitsCount,
                    'sparkline' => array_slice($timeseries['visitors'], -12),
                ],
                'conversion' => [
                    'visitor_to_order_rate' => $visitorToOrderRate,
                    'paid_rate' => $paidRate,
                    'buyer_activation_rate' => $buyerActivationRate,
                    'active_cart_items' => (int) $activeCartItems,
                    'active_cart_value' => $activeCartValue,
                    'active_cart_users' => $activeCartUsers,
                    'abandoned' => $abandonedStats,
                ],
                'customers' => [
                    'total' => $totalCustomers,
                    'new_customers' => $newCustomersPeriod->count(),
                    'prev' => $prevNewCustomers,
                    'delta_pct' => $this->calcDelta($newCustomersPeriod->count(), $prevNewCustomers),
                    'new_today' => $newCustomersToday,
                    'active_buyers' => $activeBuyersCount,
                    'repeat_buyers' => $repeatBuyersCount,
                    'zero_order_customers' => $zeroOrderCustomersCount,
                    'newsletter_total' => $newsletterTotal,
                    'newsletter_new' => $newsletterNew,
                    'sparkline' => array_slice($timeseries['new_users'], -12),
                ],
                'shipping' => [
                    'collected' => $shippingCollectedPeriod,
                    'collected_all_time' => $shippingCollectedAll,
                    'pending_amount' => $shippingPendingAmount,
                    'pending_count' => $shippingPendingOrders->count(),
                    'collection_rate' => $grossRevenue > 0 ? round(($collectedRevenue / $grossRevenue) * 100, 1) : 0,
                ],
            ],
            'charts' => [
                'timeseries' => $timeseries,
            ],
            'funnel' => $funnel,
            'orders_pipeline' => $ordersPipeline,
            'visitors_analytics' => $visitorsAnalytics,
            'catalog_and_sales' => $catalogAndSales,
            'payments_and_marketing' => $paymentsAndMarketing,
            'customers_and_activity' => $customersAndActivity,
        ];
    }

    private function normalizeRange(?string $range): string
    {
        return in_array($range, ['today', '7d', '30d', '90d', '12m', 'all'], true) ? $range : '30d';
    }

    private function resolveWindow(string $range): array
    {
        $end = now()->endOfDay();

        return match ($range) {
            'today' => [
                now()->startOfDay(),
                $end,
                now()->subDay()->startOfDay(),
                now()->subDay()->endOfDay(),
                'hour',
                'Today (' . now()->format('M j') . ')',
            ],
            '7d' => [
                now()->subDays(6)->startOfDay(),
                $end,
                now()->subDays(13)->startOfDay(),
                now()->subDays(7)->endOfDay(),
                'day',
                'Last 7 Days',
            ],
            '90d' => [
                now()->subDays(89)->startOfDay(),
                $end,
                now()->subDays(179)->startOfDay(),
                now()->subDays(90)->endOfDay(),
                'day',
                'Last 90 Days',
            ],
            '12m' => [
                now()->subMonths(11)->startOfMonth(),
                $end,
                now()->subMonths(23)->startOfMonth(),
                now()->subMonths(12)->endOfMonth(),
                'month',
                'Last 12 Months',
            ],
            'all' => [
                null,
                $end,
                null,
                null,
                'month',
                'All Time',
            ],
            default => [
                now()->subDays(29)->startOfDay(),
                $end,
                now()->subDays(59)->startOfDay(),
                now()->subDays(30)->endOfDay(),
                'day',
                'Last 30 Days',
            ],
        };
    }

    private function buildTimeSeries(?Carbon $start, Carbon $end, string $granularity, $orders, $visits, $newUsers): array
    {
        $buckets = [];

        if ($granularity === 'hour') {
            for ($h = 0; $h < 24; $h++) {
                $key = sprintf('%02d', $h);
                $buckets[$key] = [
                    'label' => $key . ':00',
                    'revenue' => 0.0,
                    'paid_revenue' => 0.0,
                    'orders' => 0,
                    'visitors' => [],
                    'page_views' => 0,
                    'new_users' => 0,
                ];
            }
            $format = 'H';
        } elseif ($granularity === 'month') {
            $seriesStart = $start ? $start->copy()->startOfMonth() : $this->earliestDate($orders, $visits, $newUsers)->startOfMonth();
            $period = CarbonPeriod::create($seriesStart, '1 month', $end->copy()->startOfMonth());
            foreach ($period as $dt) {
                $key = $dt->format('Y-m');
                $buckets[$key] = [
                    'label' => $dt->format('M Y'),
                    'revenue' => 0.0,
                    'paid_revenue' => 0.0,
                    'orders' => 0,
                    'visitors' => [],
                    'page_views' => 0,
                    'new_users' => 0,
                ];
            }
            $format = 'Y-m';
        } else {
            $seriesStart = ($start ?? now()->subDays(29))->copy()->startOfDay();
            $period = CarbonPeriod::create($seriesStart, '1 day', $end->copy()->startOfDay());
            foreach ($period as $dt) {
                $key = $dt->format('Y-m-d');
                $buckets[$key] = [
                    'label' => $dt->format('M j'),
                    'revenue' => 0.0,
                    'paid_revenue' => 0.0,
                    'orders' => 0,
                    'visitors' => [],
                    'page_views' => 0,
                    'new_users' => 0,
                ];
            }
            $format = 'Y-m-d';
        }

        foreach ($orders as $order) {
            if (!$order->created_at) {
                continue;
            }
            $k = $order->created_at->format($format);
            if (!isset($buckets[$k])) {
                continue;
            }
            $buckets[$k]['orders']++;
            if (!in_array($order->status, self::EXCLUDED_ORDER_STATUSES, true)) {
                $buckets[$k]['revenue'] += (float) $order->total;
            }
            if ($order->is_paid) {
                $buckets[$k]['paid_revenue'] += (float) $order->total;
            }
        }

        foreach ($visits as $visit) {
            if (!$visit->created_at) {
                continue;
            }
            $k = $visit->created_at->format($format);
            if (!isset($buckets[$k])) {
                continue;
            }
            $buckets[$k]['page_views']++;
            $buckets[$k]['visitors'][$visit->visitor_id] = true;
        }

        foreach ($newUsers as $user) {
            if (!$user->created_at) {
                continue;
            }
            $k = $user->created_at->format($format);
            if (isset($buckets[$k])) {
                $buckets[$k]['new_users']++;
            }
        }

        $labels = [];
        $revenue = [];
        $paidRevenue = [];
        $orderCounts = [];
        $visitorCounts = [];
        $pageViewCounts = [];
        $userCounts = [];

        foreach ($buckets as $b) {
            $labels[] = $b['label'];
            $revenue[] = round($b['revenue'], 0);
            $paidRevenue[] = round($b['paid_revenue'], 0);
            $orderCounts[] = $b['orders'];
            $visitorCounts[] = count($b['visitors']);
            $pageViewCounts[] = $b['page_views'];
            $userCounts[] = $b['new_users'];
        }

        return [
            'labels' => $labels,
            'revenue' => $revenue,
            'paid_revenue' => $paidRevenue,
            'orders' => $orderCounts,
            'visitors' => $visitorCounts,
            'page_views' => $pageViewCounts,
            'new_users' => $userCounts,
        ];
    }

    private function earliestDate($orders, $visits, $newUsers): Carbon
    {
        $candidates = array_filter([
            $orders->min('created_at'),
            $visits->min('created_at'),
            $newUsers->min('created_at'),
        ]);

        if (empty($candidates)) {
            return now()->subMonths(5);
        }

        return Carbon::parse(min($candidates));
    }

    private function buildVisitorBreakdowns($visits, bool $trackingEnabled): array
    {
        if (!$trackingEnabled) {
            return [
                'tracking_enabled' => false,
                'top_pages' => [],
                'page_types' => [],
                'top_viewed_products' => [],
                'devices' => [],
                'browsers' => [],
                'operating_systems' => [],
                'referrers' => [],
                'hourly_activity' => array_fill(0, 24, 0),
                'recent_visitors' => [],
            ];
        }

        $totalViews = max(1, $visits->count());

        $topPages = $visits->groupBy('path')
            ->map(function ($group, $path) use ($totalViews) {
                $views = $group->count();
                return [
                    'path' => $path,
                    'page_type' => $group->first()->page_type ?? 'other',
                    'views' => $views,
                    'unique_visitors' => $group->pluck('visitor_id')->unique()->count(),
                    'share_pct' => round(($views / $totalViews) * 100, 1),
                ];
            })
            ->sortByDesc('views')
            ->take(8)
            ->values();

        $pageTypeLabels = [
            'home' => 'Homepage',
            'product' => 'Product Pages',
            'catalog' => 'Categories & Search',
            'brand' => 'Brand Pages',
            'cart' => 'Shopping Cart',
            'checkout' => 'Checkout',
            'info' => 'Deals / Info',
            'auth' => 'Login & Register',
            'other' => 'Other Pages',
        ];
        $pageTypes = $visits->groupBy('page_type')
            ->map(fn ($group, $type) => [
                'type' => $type,
                'label' => $pageTypeLabels[$type] ?? ucfirst($type),
                'views' => $group->count(),
                'share_pct' => round(($group->count() / $totalViews) * 100, 1),
            ])
            ->sortByDesc('views')
            ->values();

        $productViews = $visits->whereNotNull('product_id')->groupBy('product_id');
        $productIds = $productViews->keys()->all();
        $productsMap = !empty($productIds)
            ? Product::with('category')->whereIn('id', $productIds)->get()->keyBy('id')
            : collect();

        $topViewedProducts = $productViews
            ->map(function ($group, $productId) use ($productsMap) {
                $product = $productsMap->get($productId);
                if (!$product) {
                    return null;
                }
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'category' => $product->category?->name ?? 'Uncategorized',
                    'image_url' => $product->first_image_url,
                    'price' => $product->display_price,
                    'stock' => $product->stock,
                    'views' => $group->count(),
                    'unique_viewers' => $group->pluck('visitor_id')->unique()->count(),
                    'edit_url' => route('admin.products.edit', $product),
                ];
            })
            ->filter()
            ->sortByDesc('views')
            ->take(6)
            ->values();

        $devices = collect(['mobile', 'desktop', 'tablet'])->map(function ($type) use ($visits, $totalViews) {
            $count = $visits->where('device_type', $type)->count();
            return [
                'device' => ucfirst($type),
                'count' => $count,
                'pct' => $visits->count() > 0 ? round(($count / $totalViews) * 100, 1) : 0,
            ];
        })->values();

        $browsers = $visits->groupBy('browser')
            ->map(fn ($g, $name) => [
                'name' => $name ?: 'Other',
                'count' => $g->count(),
                'pct' => round(($g->count() / $totalViews) * 100, 1),
            ])
            ->sortByDesc('count')
            ->take(5)
            ->values();

        $operatingSystems = $visits->groupBy('os')
            ->map(fn ($g, $name) => [
                'name' => $name ?: 'Other',
                'count' => $g->count(),
                'pct' => round(($g->count() / $totalViews) * 100, 1),
            ])
            ->sortByDesc('count')
            ->take(5)
            ->values();

        $referrers = $visits->groupBy(fn ($v) => $v->referrer_domain ?: 'Direct / Bookmark')
            ->map(fn ($g, $source) => [
                'source' => $source,
                'views' => $g->count(),
                'unique_visitors' => $g->pluck('visitor_id')->unique()->count(),
                'pct' => round(($g->count() / $totalViews) * 100, 1),
            ])
            ->sortByDesc('views')
            ->take(6)
            ->values();

        $hourlyActivity = array_fill(0, 24, 0);
        foreach ($visits as $v) {
            if ($v->created_at) {
                $hourlyActivity[(int) $v->created_at->format('G')]++;
            }
        }

        $recentVisitors = SiteVisit::human()
            ->with('user:id,name')
            ->latest('created_at')
            ->limit(8)
            ->get()
            ->map(fn (SiteVisit $v) => [
                'visitor_short' => substr($v->visitor_id, 0, 8),
                'user_name' => $v->user?->name ?? 'Guest',
                'path' => $v->path,
                'page_type' => ucfirst($v->page_type),
                'device' => ucfirst($v->device_type),
                'browser' => $v->browser,
                'source' => $v->referrer_domain ?: 'Direct',
                'time_ago' => $v->created_at?->diffForHumans() ?? 'just now',
            ]);

        return [
            'tracking_enabled' => true,
            'top_pages' => $topPages,
            'page_types' => $pageTypes,
            'top_viewed_products' => $topViewedProducts,
            'devices' => $devices,
            'browsers' => $browsers,
            'operating_systems' => $operatingSystems,
            'referrers' => $referrers,
            'hourly_activity' => $hourlyActivity,
            'recent_visitors' => $recentVisitors,
        ];
    }

    private function buildCatalogAndSales(?Carbon $start, Carbon $end): array
    {
        $itemsQuery = OrderItem::with(['product.category', 'order'])
            ->whereHas('order', function ($q) use ($start, $end) {
                $q->whereNotIn('status', self::EXCLUDED_ORDER_STATUSES);
                if ($start) {
                    $q->whereBetween('created_at', [$start, $end]);
                }
            });

        $orderItems = $itemsQuery->get();

        $topProducts = $orderItems->groupBy('product_id')
            ->map(function ($group) {
                $first = $group->first();
                $product = $first->product;
                if (!$product) {
                    return null;
                }
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category?->name ?? 'Uncategorized',
                    'image_url' => $product->first_image_url,
                    'units_sold' => (int) $group->sum('quantity'),
                    'revenue' => (float) $group->sum(fn ($item) => (float) $item->price * (int) $item->quantity),
                    'stock' => (int) $product->stock,
                    'edit_url' => route('admin.products.edit', $product),
                ];
            })
            ->filter()
            ->sortByDesc('units_sold')
            ->take(6)
            ->values();

        if ($topProducts->isEmpty()) {
            $topProducts = Product::with('category')
                ->withCount(['orderItems as total_sold' => function ($query) {
                    $query->selectRaw('COALESCE(SUM(quantity), 0)');
                }])
                ->orderByDesc('total_sold')
                ->limit(6)
                ->get()
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'category' => $p->category?->name ?? 'Uncategorized',
                    'image_url' => $p->first_image_url,
                    'units_sold' => (int) ($p->total_sold ?? 0),
                    'revenue' => 0.0,
                    'stock' => (int) $p->stock,
                    'edit_url' => route('admin.products.edit', $p),
                ]);
        }

        $categoryStats = [];
        foreach ($orderItems as $item) {
            $catName = $item->product?->category?->name ?? 'Uncategorized';
            if (!isset($categoryStats[$catName])) {
                $categoryStats[$catName] = ['name' => $catName, 'revenue' => 0.0, 'units' => 0];
            }
            $categoryStats[$catName]['revenue'] += (float) $item->price * (int) $item->quantity;
            $categoryStats[$catName]['units'] += (int) $item->quantity;
        }
        usort($categoryStats, fn ($a, $b) => $b['revenue'] <=> $a['revenue']);
        $topCategories = array_slice($categoryStats, 0, 6);

        $categoryDistribution = Category::withCount('products')
            ->orderByDesc('products_count')
            ->limit(6)
            ->get()
            ->map(fn (Category $c) => [
                'name' => $c->name,
                'products_count' => $c->products_count,
            ]);

        $allProducts = Product::with('category')->get(['id', 'name', 'slug', 'stock', 'express_price', 'standard_price', 'shipping_type', 'category_id']);
        $totalProducts = $allProducts->count();
        $outOfStock = $allProducts->filter(fn ($p) => (int) $p->stock <= 0);
        $lowStock = $allProducts->filter(fn ($p) => (int) $p->stock >= 1 && (int) $p->stock <= 5);
        $healthyStock = $allProducts->filter(fn ($p) => (int) $p->stock > 5);

        $stockValuation = $allProducts->sum(fn (Product $p) => max(0, (int) $p->stock) * $p->display_price);
        $totalUnits = $allProducts->sum(fn (Product $p) => max(0, (int) $p->stock));

        $attentionProducts = $allProducts
            ->filter(fn ($p) => (int) $p->stock <= 5)
            ->sortBy('stock')
            ->take(6)
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'category' => $p->category?->name ?? 'Uncategorized',
                'stock' => (int) $p->stock,
                'price' => $p->display_price,
                'edit_url' => route('admin.products.edit', $p),
            ])
            ->values();

        return [
            'top_products' => $topProducts,
            'top_categories' => $topCategories,
            'category_distribution' => $categoryDistribution,
            'brands_count' => Brand::count(),
            'categories_count' => Category::count(),
            'inventory' => [
                'total_products' => $totalProducts,
                'healthy_count' => $healthyStock->count(),
                'low_stock_count' => $lowStock->count(),
                'out_of_stock_count' => $outOfStock->count(),
                'total_units' => $totalUnits,
                'stock_valuation' => round($stockValuation, 0),
                'attention_items' => $attentionProducts,
            ],
            'pricing_mix' => [
                'standard_only' => $allProducts->where('shipping_type', 'standard_only')->count(),
                'express_only' => $allProducts->where('shipping_type', 'express_only')->count(),
                'both' => $allProducts->where('shipping_type', 'both')->count(),
            ],
        ];
    }

    private function buildPaymentsAndMarketing(?Carbon $start, Carbon $end, $periodOrders): array
    {
        $paymentMethods = $periodOrders
            ->groupBy(fn ($o) => $o->payment_method ? strtoupper($o->payment_method) : 'Unspecified')
            ->map(fn ($g, $method) => [
                'method' => $method,
                'count' => $g->count(),
                'amount' => (float) $g->sum('total'),
                'paid_count' => $g->where('is_paid', true)->count(),
            ])
            ->sortByDesc('count')
            ->values();

        $gatewaySuccess = 0;
        $gatewayPending = 0;
        $gatewayFailed = 0;
        if ($this->safeTableExists('payments')) {
            $pQuery = Payment::when($start, fn ($q) => $q->whereBetween('created_at', [$start, $end]))->get(['status']);
            $gatewaySuccess = $pQuery->whereIn('status', ['success', 'successful', 'paid'])->count();
            $gatewayPending = $pQuery->where('status', 'pending')->count();
            $gatewayFailed = $pQuery->whereIn('status', ['failed', 'declined', 'cancelled'])->count();
        }

        $activeCoupons = $this->safeTableExists('coupons') ? Coupon::where('is_active', true)->count() : 0;
        $totalCoupons = $this->safeTableExists('coupons') ? Coupon::count() : 0;
        $couponRedemptions = $this->safeTableExists('coupon_usages')
            ? DB::table('coupon_usages')->when($start, fn ($q) => $q->whereBetween('created_at', [$start, $end]))->count()
            : 0;
        $couponDiscountTotal = ($this->safeTableExists('coupon_usages') && Schema::hasColumn('coupon_usages', 'discount_amount'))
            ? (float) DB::table('coupon_usages')->when($start, fn ($q) => $q->whereBetween('created_at', [$start, $end]))->sum('discount_amount')
            : 0.0;

        $reviewStats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'avg_rating' => 0.0, 'breakdown' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]];
        if ($this->safeTableExists('reviews')) {
            $reviews = Review::all(['rating', 'status']);
            $approved = $reviews->where('status', 'approved');
            $reviewStats['total'] = $reviews->count();
            $reviewStats['pending'] = $reviews->where('status', 'pending')->count();
            $reviewStats['approved'] = $approved->count();
            $reviewStats['avg_rating'] = $approved->count() > 0 ? round((float) $approved->avg('rating'), 1) : 0.0;
            for ($star = 5; $star >= 1; $star--) {
                $reviewStats['breakdown'][$star] = $reviews->where('rating', $star)->count();
            }
        }

        $bannersActive = $this->safeTableExists('banners') ? Banner::active()->count() : 0;
        $bannersTotal = $this->safeTableExists('banners') ? Banner::count() : 0;
        $promotionsActive = $this->safeTableExists('promotions')
            ? Promotion::where('end_time', '>=', now())->count()
            : 0;

        $unreadMessages = ($this->safeTableExists('contact_messages') && Schema::hasColumn('contact_messages', 'replied'))
            ? ContactMessage::where('replied', false)->count()
            : 0;

        $fxRates = $this->safeTableExists('currency_rates')
            ? CurrencyRate::where('base_currency', 'RWF')->orderBy('target_currency')->get(['target_currency', 'exchange_rate', 'last_updated'])
                ->map(fn ($r) => [
                    'currency' => $r->target_currency,
                    'rate' => (float) $r->exchange_rate,
                    'inverse' => (float) $r->exchange_rate > 0 ? round(1 / (float) $r->exchange_rate, 0) : 0,
                    'updated' => $r->last_updated ? Carbon::parse($r->last_updated)->diffForHumans() : null,
                ])
            : collect();

        return [
            'payment_methods' => $paymentMethods,
            'gateway' => [
                'success' => $gatewaySuccess,
                'pending' => $gatewayPending,
                'failed' => $gatewayFailed,
            ],
            'coupons' => [
                'active' => $activeCoupons,
                'total' => $totalCoupons,
                'redemptions' => $couponRedemptions,
                'discount_total' => $couponDiscountTotal,
            ],
            'reviews' => $reviewStats,
            'banners' => ['active' => $bannersActive, 'total' => $bannersTotal],
            'promotions_active' => $promotionsActive,
            'unread_messages' => $unreadMessages,
            'fx_rates' => $fxRates,
        ];
    }

    private function buildCustomersAndActivity(?Carbon $start, Carbon $end): array
    {
        $topCustomers = User::where('role', 'customer')
            ->withCount(['orders' => fn ($q) => $q->whereNotIn('status', self::EXCLUDED_ORDER_STATUSES)])
            ->withSum(['orders as total_spent' => fn ($q) => $q->whereNotIn('status', self::EXCLUDED_ORDER_STATUSES)], 'total')
            ->has('orders')
            ->orderByDesc('total_spent')
            ->limit(6)
            ->get(['id', 'name', 'email', 'created_at'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'orders_count' => (int) ($u->orders_count ?? 0),
                'total_spent' => (float) ($u->total_spent ?? 0),
                'edit_url' => route('admin.users.edit', $u),
            ]);

        $recentOrders = Order::with(['user:id,name,email', 'items'])
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Order $o) => $this->formatOrderRow($o));

        $needsActionOrders = Order::with(['user:id,name,email', 'items'])
            ->where(function ($q) {
                $q->whereIn('status', ['pending', 'pending_payment', 'confirmed', 'processing'])
                    ->orWhere(function ($qq) {
                        $qq->where('shipping_cost', '>', 0)->where('shipping_paid', false);
                    });
            })
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Order $o) => $this->formatOrderRow($o));

        $activities = collect();

        if ($this->safeTableExists('order_status_histories')) {
            OrderStatusHistory::with(['order:id,masked_order_id', 'updatedBy:id,name'])
                ->latest()
                ->limit(6)
                ->get()
                ->each(function (OrderStatusHistory $h) use ($activities) {
                    $orderRef = $h->order?->masked_order_id ?? ('#' . $h->order_id);
                    $activities->push([
                        'type' => 'order_status',
                        'icon' => 'fa-receipt',
                        'tone' => 'indigo',
                        'title' => "Order {$orderRef} → " . ucfirst(str_replace('_', ' ', (string) $h->status_to)),
                        'subtitle' => $h->notes ?: ('Updated by ' . ($h->updatedBy?->name ?? 'System')),
                        'url' => route('admin.orders.show', $h->order_id),
                        'timestamp' => $h->created_at?->timestamp ?? 0,
                        'time_ago' => $h->created_at?->diffForHumans() ?? '',
                    ]);
                });
        }

        User::where('role', 'customer')
            ->latest()
            ->limit(4)
            ->get(['id', 'name', 'email', 'created_at'])
            ->each(function (User $u) use ($activities) {
                $activities->push([
                    'type' => 'signup',
                    'icon' => 'fa-user-plus',
                    'tone' => 'emerald',
                    'title' => "New customer: {$u->name}",
                    'subtitle' => $u->email,
                    'url' => route('admin.users.edit', $u),
                    'timestamp' => $u->created_at?->timestamp ?? 0,
                    'time_ago' => $u->created_at?->diffForHumans() ?? '',
                ]);
            });

        if ($this->safeTableExists('reviews')) {
            Review::with(['user:id,name', 'product:id,name'])
                ->latest()
                ->limit(4)
                ->get()
                ->each(function (Review $r) use ($activities) {
                    $activities->push([
                        'type' => 'review',
                        'icon' => 'fa-star',
                        'tone' => 'amber',
                        'title' => "{$r->rating}★ review on " . ($r->product?->name ?? 'Product'),
                        'subtitle' => ($r->user?->name ?? 'Customer') . ' · ' . ucfirst($r->status),
                        'url' => route('admin.reviews.index', ['status' => $r->status]),
                        'timestamp' => $r->created_at?->timestamp ?? 0,
                        'time_ago' => $r->created_at?->diffForHumans() ?? '',
                    ]);
                });
        }

        $recentActivity = $activities->sortByDesc('timestamp')->take(10)->values();

        return [
            'top_customers' => $topCustomers,
            'recent_orders' => $recentOrders,
            'needs_action_orders' => $needsActionOrders,
            'recent_activity' => $recentActivity,
        ];
    }

    private function formatOrderRow(Order $o): array
    {
        return [
            'id' => $o->id,
            'display_id' => $o->masked_order_id ?: ('#' . $o->id),
            'customer_name' => $o->customer_name ?? $o->user?->name ?? 'Guest Customer',
            'customer_email' => $o->customer_email ?? $o->user?->email ?? '',
            'status' => $o->status ?? 'pending',
            'status_label' => ucwords(str_replace('_', ' ', (string) ($o->status ?? 'pending'))),
            'is_paid' => (bool) $o->is_paid,
            'total' => (float) $o->total,
            'shipping_cost' => (float) ($o->shipping_cost ?? 0),
            'shipping_paid' => (bool) $o->shipping_paid,
            'items_count' => $o->items->sum('quantity'),
            'date' => $o->created_at?->format('M j, Y') ?? '—',
            'time_ago' => $o->created_at?->diffForHumans() ?? '',
            'url' => route('admin.orders.show', $o->id),
        ];
    }

    private function calcDelta(float|int $current, float|int $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function safeTableExists(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
