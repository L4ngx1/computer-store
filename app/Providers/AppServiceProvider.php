<?php

namespace App\Providers;

use App\Models\CartItem;
use App\Models\ContactMessage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by(
                $request->user()?->getAuthIdentifier() ?: $request->ip()
            );
        });

        Paginator::useBootstrapFive();

        View::composer('layouts.site', function ($view) {
            if (Auth::check()) {
                $cartCount = CartItem::query()
                    ->where('user_id', Auth::id())
                    ->whereHas('product', fn ($q) => $q->where('is_active', true))
                    ->sum('quantity');
                $wishlistedIds = Auth::user()->wishlist()->pluck('product_id')->map(fn ($id) => (int) $id)->toArray();
            } else {
                $cartCount = array_sum(session('cart', []));
                $wishlistedIds = [];
            }

            $compareIds = array_values(array_unique(array_map('intval', (array) session('compare_ids', []))));

            $view->with('cartCount', (int) $cartCount);
            $view->with('wishlistedIds', $wishlistedIds);
            $view->with('compareIds', $compareIds);
            $view->with('compareCount', count($compareIds));
        });

        View::composer('admin.master', function ($view) {
            $unreadContactsCount = 0;
            try {
                if (Schema::hasTable('contact_messages') && Schema::hasColumn('contact_messages', 'status')) {
                    $unreadContactsCount = ContactMessage::query()->where('status', 'new')->count();
                }
            } catch (\Throwable $e) {
                $unreadContactsCount = 0;
            }

            $view->with('unreadContactsCount', $unreadContactsCount);
        });
    }
}
