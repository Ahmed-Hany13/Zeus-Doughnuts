<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\StaffPolicy;
use App\Services\CartService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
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

        // Share cart totals with views
        View::composer(['layouts.storefront', 'welcome', 'cart.index', 'checkout.index', 'products.show'], function ($view) {
            /** @var CartService $cartService */
            $cartService = app(CartService::class);
            $cart = $cartService->getCart();
            $totals = $cartService->getTotals($cart);

            $view->with([
                'cart' => $cart,
                'cartTotals' => $totals,
            ]);
        });
    }
}
