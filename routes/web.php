<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HeroSlotController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StaffPasswordChangeController;
use Illuminate\Support\Facades\Route;

// Public Storefront & Menu
Route::get('/', [ProductController::class, 'index'])->name('home');
Route::get('/menu', [ProductController::class, 'index'])->name('menu');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::post('/products/{product:slug}/reviews', [ReviewController::class, 'store'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('reviews.store');

// Cart (Guest & Authenticated)
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/items/{id}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{id}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])
    ->middleware('throttle:15,1')
    ->name('cart.coupon.apply');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
Route::get('/cart/summary', [CartController::class, 'summary'])->name('cart.summary');

// Checkout (Guest & Authenticated)
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('checkout.store');

// Order Confirmation & Live Tracking
Route::get('/orders/{order_number}', [OrderController::class, 'show'])->name('orders.show');

// Breeze's default dashboard route redirects by role
Route::get('/dashboard', function () {
    return redirect()->to(auth()->user()->panelUrl());
})->middleware(['auth', 'verified'])->name('dashboard');

// Staff forced password change (must be accessible before "verified")
Route::middleware(['auth'])->group(function () {
    Route::get('/staff/change-password', [StaffPasswordChangeController::class, 'show'])
        ->name('staff.force-change-password');
    Route::post('/staff/change-password', [StaffPasswordChangeController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('staff.force-change-password.update');
});

// Staff Routes (Admin & Cashier)
Route::middleware(['auth', 'verified', 'active', 'role:admin,cashier'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Orders
        Route::get('/orders', [App\Http\Controllers\Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [App\Http\Controllers\Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [App\Http\Controllers\Admin\OrderController::class, 'updateStatus'])
            ->middleware('throttle:30,1')
            ->name('orders.update-status');
        Route::patch('/orders/{order}/pay', [App\Http\Controllers\Admin\OrderController::class, 'markAsPaid'])
            ->middleware('throttle:30,1')
            ->name('orders.mark-paid');

        // Products (cashier view + limited stock/availability update)
        Route::get('/products', [App\Http\Controllers\Admin\ProductController::class, 'index'])->name('products.index');
        Route::patch('/products/{product}/cashier', [App\Http\Controllers\Admin\ProductController::class, 'cashierUpdate'])
            ->middleware('throttle:30,1')
            ->name('products.cashier-update');
    });

// Admin-Only Protected Routes
Route::middleware(['auth', 'verified', 'active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Products CRUD (full management, excluding index which is shared with cashiers)
        Route::resource('products', App\Http\Controllers\Admin\ProductController::class)->except(['index', 'show']);

        // Homepage Hero Showcase
        Route::get('/hero', [HeroSlotController::class, 'edit'])->name('hero');
        Route::get('/hero/edit', [HeroSlotController::class, 'edit'])->name('hero.edit');
        Route::match(['put', 'patch'], '/hero', [HeroSlotController::class, 'update'])->name('hero.update');

        // Coupons CRUD
        Route::resource('coupons', CouponController::class)->except(['show']);

        // Customers
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{user}', [CustomerController::class, 'show'])->name('customers.show');

        // Staff (Cashiers only)
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('staff.store');
        Route::match(['put', 'patch'], '/staff/{staff}', [StaffController::class, 'update'])
            ->middleware('throttle:20,1')
            ->name('staff.update');
        Route::patch('/staff/{staff}/toggle-active', [StaffController::class, 'toggleActive'])
            ->middleware('throttle:20,1')
            ->name('staff.toggle-active');
        Route::patch('/staff/{staff}/reset-password', [StaffController::class, 'resetPassword'])
            ->middleware('throttle:20,1')
            ->name('staff.reset-password');
        Route::post('/staff/{staff}/resend-verification', [StaffController::class, 'resendVerification'])
            ->middleware('throttle:staff-verification-resend')
            ->name('staff.resend-verification');
        Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])
            ->middleware('throttle:20,1')
            ->name('staff.destroy');

        // Reviews
        Route::get('/reviews', [App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('/reviews/{review}/toggle-approval', [App\Http\Controllers\Admin\ReviewController::class, 'toggleApproval'])->name('reviews.toggle-approval');
        Route::delete('/reviews/{review}', [App\Http\Controllers\Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

        // Audit Logs (read-only)
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

// Client
Route::middleware(['auth', 'verified', 'role:client'])
    ->prefix('client')
    ->name('client.')
    ->group(function () {
        Route::get('/dashboard', [ClientController::class, 'index'])->name('dashboard');
        Route::get('/orders', [ClientController::class, 'orders'])->name('orders');
        Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
        Route::patch('/addresses/{address}/default', [AddressController::class, 'setDefault'])->name('addresses.default');
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    });

// Profile Management (shared)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
