<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\Product;
use App\Models\SiteVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackVisitorMiddleware
{
    private const COOKIE_NAME = 'dhb_vid';

    /**
     * Handle an incoming request and record non-admin HTML page views.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($this->shouldSkip($request, $response)) {
                return $response;
            }

            if (!SiteVisit::tableExists()) {
                return $response;
            }

            $visitorId = $request->cookie(self::COOKIE_NAME);
            if (!$visitorId || strlen($visitorId) > 64) {
                $visitorId = Str::random(32);
                Cookie::queue(self::COOKIE_NAME, $visitorId, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'Lax');
            }

            $userAgent = (string) $request->userAgent();
            $routeName = $request->route()?->getName();
            $path = '/' . ltrim($request->path(), '/');
            if ($path !== '/') {
                $path = rtrim($path, '/');
            }

            [$productId, $categoryId] = $this->resolveCatalogContext($request, $routeName);
            $referrer = $request->headers->get('referer');
            $referrerDomain = $this->extractExternalDomain($referrer, $request->getHost());

            SiteVisit::create([
                'visitor_id' => $visitorId,
                'session_id' => $request->hasSession() ? $request->session()->getId() : null,
                'user_id' => auth()->id(),
                'ip_hash' => hash('sha256', ($request->ip() ?? '0.0.0.0') . '|' . config('app.key')),
                'path' => Str::limit($path, 500, ''),
                'route_name' => $routeName ? Str::limit($routeName, 120, '') : null,
                'page_type' => $this->resolvePageType($routeName, $path),
                'product_id' => $productId,
                'category_id' => $categoryId,
                'referrer' => $referrer ? Str::limit($referrer, 500, '') : null,
                'referrer_domain' => $referrerDomain,
                'device_type' => $this->detectDevice($userAgent),
                'browser' => $this->detectBrowser($userAgent),
                'os' => $this->detectOs($userAgent),
                'is_bot' => $this->isBot($userAgent),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Never allow analytics tracking to interrupt storefront navigation
        }

        return $response;
    }

    private function shouldSkip(Request $request, Response $response): bool
    {
        if (!$request->isMethod('GET')) {
            return true;
        }

        if ($request->ajax() || $request->expectsJson()) {
            return true;
        }

        if ($request->header('Purpose') === 'prefetch' || $request->header('Sec-Purpose') === 'prefetch') {
            return true;
        }

        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 400) {
            return true;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type'));
        if ($contentType !== '' && !str_contains($contentType, 'text/html')) {
            return true;
        }

        $path = ltrim($request->path(), '/');
        $excludedPrefixes = [
            'admin', 'api', 'dashboard', 'storage', 'assets', 'css', 'js',
            'images', 'build', 'vendor', 'payment', 'webhooks', 'shipping',
            '_debugbar', 'livewire', 'sanctum',
        ];
        foreach ($excludedPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        if (preg_match('/\.(css|js|png|jpg|jpeg|gif|webp|svg|ico|woff2?|ttf|map|xml|txt|json)$/i', $path)) {
            return true;
        }

        return false;
    }

    private function resolveCatalogContext(Request $request, ?string $routeName): array
    {
        $productId = null;
        $categoryId = null;

        if ($routeName === 'product') {
            $slug = $request->route('slug');
            if ($slug) {
                $productId = Product::where('slug', $slug)->value('id');
            }
        } elseif ($routeName === 'category.show') {
            $category = $request->route('category');
            if ($category instanceof Category) {
                $categoryId = $category->id;
            } elseif (is_numeric($category)) {
                $categoryId = (int) $category;
            }
        } elseif ($routeName === 'category' && $request->filled('category')) {
            $catParam = $request->query('category');
            if (is_numeric($catParam)) {
                $categoryId = (int) $catParam;
            }
        }

        return [$productId, $categoryId];
    }

    private function resolvePageType(?string $routeName, string $path): string
    {
        if ($routeName === 'home' || $path === '/') {
            return 'home';
        }
        if ($routeName === 'product' || str_starts_with($path, '/product/')) {
            return 'product';
        }
        if (in_array($routeName, ['products.index', 'category', 'category.show', 'search'], true) || str_starts_with($path, '/category')) {
            return 'catalog';
        }
        if ($routeName === 'brand.show' || str_starts_with($path, '/brand/')) {
            return 'brand';
        }
        if ($routeName === 'cart' || $path === '/cart') {
            return 'cart';
        }
        if ($routeName === 'checkout' || str_starts_with($path, '/checkout')) {
            return 'checkout';
        }
        if (in_array($routeName, ['deals', 'about', 'contact'], true)) {
            return 'info';
        }
        if (in_array($routeName, ['login', 'register', 'password.request'], true)) {
            return 'auth';
        }

        return 'other';
    }

    private function extractExternalDomain(?string $referrer, string $currentHost): ?string
    {
        if (!$referrer) {
            return null;
        }

        $host = parse_url($referrer, PHP_URL_HOST);
        if (!$host) {
            return null;
        }

        $host = strtolower(preg_replace('/^www\./', '', $host));
        $self = strtolower(preg_replace('/^www\./', '', $currentHost));

        return $host === $self ? null : Str::limit($host, 150, '');
    }

    private function detectDevice(string $ua): string
    {
        if (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobile))/i', $ua)) {
            return 'tablet';
        }
        if (preg_match('/mobile|iphone|ipod|android|blackberry|opera mini|iemobile|wpdesktop/i', $ua)) {
            return 'mobile';
        }

        return 'desktop';
    }

    private function detectBrowser(string $ua): string
    {
        if (str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/')) {
            return 'Edge';
        }
        if (str_contains($ua, 'OPR/') || str_contains($ua, 'Opera')) {
            return 'Opera';
        }
        if (str_contains($ua, 'Chrome/') && !str_contains($ua, 'Chromium')) {
            return 'Chrome';
        }
        if (str_contains($ua, 'Firefox/')) {
            return 'Firefox';
        }
        if (str_contains($ua, 'Safari/') && !str_contains($ua, 'Chrome')) {
            return 'Safari';
        }

        return 'Other';
    }

    private function detectOs(string $ua): string
    {
        if (preg_match('/iphone|ipad|ipod/i', $ua)) {
            return 'iOS';
        }
        if (stripos($ua, 'Android') !== false) {
            return 'Android';
        }
        if (stripos($ua, 'Windows') !== false) {
            return 'Windows';
        }
        if (stripos($ua, 'Macintosh') !== false || stripos($ua, 'Mac OS') !== false) {
            return 'macOS';
        }
        if (stripos($ua, 'Linux') !== false) {
            return 'Linux';
        }

        return 'Other';
    }

    private function isBot(string $ua): bool
    {
        if ($ua === '') {
            return true;
        }

        return (bool) preg_match('/bot|crawl|spider|slurp|mediapartners|lighthouse|pagespeed|headless|curl|wget|python|postman|insomnia|uptime|pingdom|ahrefs|semrush/i', $ua);
    }
}
