# Zeus Donuts - Project Summary

## Overview
Zeus Donuts is a Laravel 12 e-commerce web application for a donut shop. It provides a public storefront, guest/authenticated cart and checkout flow, customer account features, and an admin back office for managing catalog, orders, customers, coupons, reviews, and homepage hero slots.

The repository is currently a working Laravel application (not a fresh skeleton), but `README.md` still contains the default Laravel template content.

## Tech Stack
- **Backend:** PHP 8.2+, Laravel 12
- **Auth scaffolding:** Laravel Breeze
- **Frontend:** Blade templates, Tailwind CSS 3, Alpine.js, Axios, Vite 7
- **Database:** Laravel migrations/schema for relational data (Laravel default setup; project includes standard cache/jobs migrations)
- **Testing:** Pest 4 + PHPUnit, Laravel testing utilities
- **Dev tooling:** Laravel Pint, Laravel Sail config present in composer, Pail, Concurrently dev script

## Core Domain Model
- **User** (`users`): name, email, password, phone, role (`admin`/`client`), email verification timestamps. Relations: orders, addresses, reviews, cart. Role helpers: `isAdmin()`, `isClient()`.
- **Product** (`products`): name, slug, description, image, category, price, nullable stock, active/featured flags. Categories are backed by `App\Enums\ProductCategory`: `classic`, `filled`, `cookies`, `boxes`.
- **Box Items** (`box_items`): pivot-style table linking box products to component products with quantities; unique per box/product pair.
- **Cart / CartItem** (`carts`, `cart_items`): supports authenticated user carts and guest carts via `session_token`; cart items are unique per cart/product.
- **Coupon** (`coupons`): percent/fixed coupons with value, min order amount, max uses, used count, start/expiry, active flag.
- **Order / OrderDetail** (`orders`, `order_details`): order stores customer snapshot, fulfillment type (`delivery`/`pickup`), delivery fields, status, payment method/status, subtotal/discount/total, notes; details store product snapshot (`product_name`, `unit_price`, `quantity`, `line_total`) with nullable product FK.
- **Address** (`addresses`): saved customer addresses with label, recipient, phone, city, address line, notes, default flag.
- **Review** (`reviews`): one review per user/product, rating, optional comment, `is_approved` moderation flag.
- **HeroSlot** (`hero_slots`): homepage showcase slots (`special_left`, `best_seller`, `special_right`) with optional product, auto mode, and badge text.

## Main Application Areas

### Public Storefront
- **Home/Menu** (`/`, `/menu`, `ProductController@index`): lists active products with category/search filtering; AJAX requests return rendered product grid HTML. Also prepares featured products, hero slots, pre-built boxes, and approved testimonials (rating >= 4).
- **Product detail** (`/products/{slug}`, `ProductController@show`): shows active product, approved reviews, average rating/review count, and related products from same category.
- **Hero showcase**: Admin-configurable slots with fallback logic. Best-seller slot can use auto mode based on top-selling non-box active product from non-cancelled order details; falls back to featured/active products.

### Cart
- **CartService** is the central cart/business logic service, registered as singleton and shared with storefront/cart/checkout/product views.
- Supports guest carts by session token and user carts by user ID; merges guest cart into user cart on login (`MergeGuestCart` listener) and also during `CartService::getCart()`.
- Cart operations: view cart, add item, update quantity, remove item, apply/remove coupon, summary JSON endpoint.
- Inventory-aware quantity checks, including box availability calculated from component item stock and pivot quantities.
- Coupon validation checks active state, dates, max uses, and minimum subtotal; applied coupon is stored in session.

### Checkout & Orders
- **Checkout** (`CheckoutController`): requires non-empty cart; validates customer/fulfillment/payment fields; supports pickup or delivery (delivery city currently configured as `Suez` in `config/shop.php`).
- Creates `Order` + `OrderDetail` records in a DB transaction, snapshots product name/price, recalculates totals, handles coupon usage increment, decrements stock for simple products, clears cart/coupon session.
- Includes oversell/stock validation and handles race-condition/order creation failures with user-facing redirects.
- **Order confirmation/tracking** (`/orders/{order_number}`, `OrderController@show`): order can be viewed by owner or guest session order token (`last_order_number`); unauthorized access is blocked.

### Customer Features
- **Auth:** Breeze-style routes for registration, login, password reset/forgot, email verification, password confirmation/update, logout.
- **Role-based dashboards:** `/dashboard` redirects admins to admin dashboard and clients to client dashboard.
- **Client area** (`/client/...`, role `client`): dashboard stats/recent orders, full order history, address create/default/delete.
- **Profile:** profile edit/update/delete via Breeze profile controller/request.

### Reviews
- Authenticated users can submit product reviews (`POST /products/{slug}/reviews`).
- Reviews are stored with `is_approved = false` by default and require admin moderation before appearing publicly.

### Admin Back Office
All admin routes are under `/admin` and protected by `auth`, `verified`, and `role:admin`.

- **Dashboard:** metrics and charts for revenue/orders/customers/products/low stock/recent orders; supports period filter (`7/30/90/365` days).
- **Orders:** list/filter/show orders, update order status, mark order as paid.
- **Products:** full CRUD with admin product request validation; supports box/composed product management.
- **Hero Slots:** edit/update homepage hero slot assignments, auto mode, and badge text.
- **Coupons:** CRUD (except show) for promo codes.
- **Customers:** list/search customers and view customer details/order history; non-client users are not shown as client records.
- **Reviews:** list reviews, toggle approval, delete reviews.

## Routes / Entry Points
Primary routes are defined in [routes/web.php](routes/web.php) and [routes/auth.php](routes/auth.php). Key entry points:
- Storefront: `/`, `/menu`, `/products/{product:slug}`
- Cart: `/cart`, `/cart/add`, `/cart/items/{id}`, `/cart/coupon`, `/cart/summary`
- Checkout: `/checkout`
- Order tracking: `/orders/{order_number}`
- Client: `/client/dashboard`, `/client/orders`, address endpoints
- Admin: `/admin`, `/admin/orders`, `/admin/products`, `/admin/hero`, `/admin/coupons`, `/admin/customers`, `/admin/reviews`
- Auth/profile: Breeze auth routes, `/profile`

## Frontend / Views
Blade views are organized under [resources/views](resources/views) into storefront, product, cart, checkout, orders, auth, profile, client, admin, components, layouts, and partials. The project includes a custom storefront experience (`welcome.blade.php`, storefront layout/components) and admin screens for all back-office resources.

## Database & Seed Data
Migrations cover users/auth/cache/jobs, role/phone additions, products, box items, coupons, addresses, orders/order details, carts/cart items, reviews, hero slots, and a status-update migration (`preparing` -> `confirmed`).

Seeders/factories include:
- `DatabaseSeeder`: creates default admin (`zeyad@admin.com`) and demo client (`client@zeusdonuts.com`), then calls `ProductSeeder`.
- `ProductSeeder`: seeds sample classic/filled/box products, images/assets generation, and related catalog data (file includes additional seeding logic beyond the initial portion inspected).
- Factories for `User`, `Product`, `Order`, and `Coupon`.

## Tests Present
Feature and unit tests exist under [tests](tests), including:
- Storefront/cart/checkout/review/profile/dashboard behavior
- Auth flows (registration, login, password reset/confirmation/update, email verification)
- Admin access/control and CRUD/management tests for products, orders, coupons, customers, reviews, hero slots, dashboard
- Specific regression/behavior tests such as checkout oversell, new address checkout, and storefront header

## Notable Implementation Details
- **Currency:** centralized EGP formatting via `App\Support\Currency` and `format_currency()` helper; Blade `@currency` directive registered.
- **Cart merge:** guest cart is merged on login and also handled defensively in cart retrieval.
- **Box inventory:** box availability is derived from component product stock and required quantities.
- **Order snapshots:** order details persist product name/unit price/line total at purchase time.
- **Access control:** custom `RoleMiddleware` aliased as `role`; admin/client areas separated by middleware and route groups.
- **Review moderation:** public product/testimonial display uses approved reviews only.

## Current State / Observations
- The codebase has a substantial e-commerce foundation already implemented (catalog, cart, checkout, orders, admin, auth, reviews, coupons, hero slots).
- `README.md` is still the default Laravel README and does not describe Zeus Donuts specifically.
- This summary is based on source inspection of routes, models, controllers, services, migrations, views structure, seeders/factories, and tests present in the workspace.
