<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\Category;
use Illuminate\Mail\MailManager;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use App\Mail\Transports\BrevoTransport;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Bind mail manager and register custom brevo mailer
        $this->app->bind('mail.manager', function ($app) {
            return new \Illuminate\Mail\MailManager($app);
        });

        $this->app->afterResolving(MailManager::class, function ($mailManager) {
            $mailManager->extend('brevo', function () {
                return new BrevoTransport(
                    app(HttpClientInterface::class),
                    config('services.brevo.api_key')
                );
            });
        });
    }

    public function boot()
    {
        View::composer('*', function ($view) {
            if (array_key_exists('categories', $view->getData())) {
                return;
            }

            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('categories')) {
                    $categories = Category::all();
                    $view->with('categories', $categories);
                }
            } catch (\Throwable $e) {
                // Prevent boot failures when running artisan or early setup commands
            }
        });

        View::composer('layouts.dashboard', function ($view) {
            $badges = [
                'open_orders' => 0,
                'low_stock' => 0,
                'pending_reviews' => 0,
                'unread_messages' => 0,
                'live_visitors' => 0,
                'total_alerts' => 0,
            ];

            try {
                if (auth()->check() && auth()->user()->role === 'admin') {
                    if (\Illuminate\Support\Facades\Schema::hasTable('orders')) {
                        $badges['open_orders'] = \App\Models\Order::whereIn('status', ['pending', 'pending_payment', 'confirmed', 'paid', 'processing'])->count();
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('products')) {
                        $badges['low_stock'] = \App\Models\Product::where('stock', '<=', 5)->count();
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('reviews')) {
                        $badges['pending_reviews'] = \App\Models\Review::where('status', 'pending')->count();
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('contact_messages') && \Illuminate\Support\Facades\Schema::hasColumn('contact_messages', 'replied')) {
                        $badges['unread_messages'] = \App\Models\ContactMessage::where('replied', false)->count();
                    }
                    if (\App\Models\SiteVisit::tableExists()) {
                        $badges['live_visitors'] = \App\Models\SiteVisit::human()
                            ->where('created_at', '>=', now()->subMinutes(15))
                            ->distinct('visitor_id')
                            ->count('visitor_id');
                    }
                    $badges['total_alerts'] = $badges['open_orders'] + $badges['low_stock'] + $badges['pending_reviews'] + $badges['unread_messages'];
                }
            } catch (\Throwable $e) {
                // Keep layout resilient if any optional table is unavailable
            }

            $view->with('adminBadges', $badges);
        });
    }
}
