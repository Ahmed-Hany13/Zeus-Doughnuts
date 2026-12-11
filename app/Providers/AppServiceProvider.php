<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;
use App\Policies\StaffPolicy;
use App\Services\CartService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

require_once app_path('helpers.php');

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CartService::class, function () {
            return new CartService;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(8)->letters()->numbers()->mixedCase());

        RateLimiter::for('staff-verification-resend', function (Request $request) {
            return Limit::perMinute(6)->by('staff-resend|'.($request->user()?->id ?: $request->ip()));
        });

        Gate::define('access-admin-only', fn (User $user): bool => $user->isAdmin());
        Gate::policy(User::class, StaffPolicy::class);

        Blade::directive('currency', function ($expression) {
            return "<?php echo \App\Support\Currency::format({$expression}); ?>";
        });

        // Cache invalidation hooks
        $forgetOrderCaches = static function (): void {
            Cache::forget('admin.pending_orders_count');
            Cache::forget('storefront.top_selling_product_id');
        };
        Order::saved($forgetOrderCaches);
        Order::deleted($forgetOrderCaches);
        OrderDetail::created(static function (): void {
            Cache::forget('storefront.top_selling_product_id');
        });

        $forgetProductCaches = static function (): void {
            Cache::forget('storefront.menu_categories');
            Cache::forget('storefront.top_selling_product_id');
        };
        Product::saved($forgetProductCaches);
        Product::deleted($forgetProductCaches);

        // Share cart totals with views
        View::composer(['layouts.storefront', 'welcome', 'cart.index', 'checkout.index', 'products.show'], function ($view) {
            /** @var CartService $cartService */
            $cartService = app(CartService::class);
            $cart = $cartService->peekCart();
            $totals = $cartService->getTotals($cart);

            $view->with([
                'cart' => $cart,
                'cartTotals' => $totals,
            ]);
        });
    }
}
