<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## Notifications

Zeus Donuts sends email and dashboard notifications (`App\Notifications\NewOrderPlaced`) to all verified, active staff (`admin` and `cashier` users with `email_verified_at` set, via `User::notifiable()`) whenever a new order is placed.

### Creating an Admin Account (Tinker)
Admins are created manually via Artisan Tinker and marked verified immediately.
Use a real inbox you control (domains like `example.com` cannot receive mail).

```bash
php artisan tinker
```

```php
$user = new \App\Models\User([
    'name' => 'Store Admin',
    'email' => 'you@your-real-domain.com',
    'password' => \Illuminate\Support\Facades\Hash::make('ChangeThisStrongPassword123!'),
]);
$user->role = 'admin';
$user->is_active = true;
$user->email_verified_at = now();
$user->must_change_password = false;
$user->save();
```

> **Security Warning:** Tinker stores typed commands (including plain-text passwords) in its history file (`~/.psysh/psysh_history` on Linux/macOS or `%APPDATA%\PsySH\psysh_history` on Windows). Clear or delete that history file immediately after creating the admin account.

### 1. Creating a Gmail App Password
1. Enable **2-Step Verification** on your Google Account (`myaccount.google.com/security`).
2. Go to **Security → App passwords** (or search "App passwords" in Google Account settings).
3. Create a new app password (e.g. "Zeus Donuts") and copy the 16-character password.

### 2. Configuring `.env`
Set the following mail and queue variables in your `.env` file:

```dotenv
QUEUE_CONNECTION=sync

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-16-char-app-password
MAIL_FROM_ADDRESS="your-email@gmail.com"
MAIL_FROM_NAME="${APP_NAME}"
```

### 3. Switching to Background Queues Later
`NewOrderPlaced` implements `ShouldQueue`, so no code changes are required to send emails asynchronously:
1. Update `.env`:
   ```dotenv
   QUEUE_CONNECTION=database
   ```
2. Run the queue worker:
   ```bash
   php artisan queue:work
   ```

## Security & Production Hardening

### Trusted Proxies (Cloudflare / Load Balancers)
By default, `TRUSTED_PROXIES` is empty (no proxies trusted). If you deploy behind a reverse proxy such as Nginx or Cloudflare, set `TRUSTED_PROXIES` in `.env` to a comma-separated list of your proxy IPs or CIDR ranges so client IPs (used for rate limiting and audit logs) and HTTPS detection (`X-Forwarded-Proto`) are accurate. Never use `*` in production.

Example for Cloudflare (verify current ranges at `https://www.cloudflare.com/ips/`):

```dotenv
TRUSTED_PROXIES=173.245.48.0/20,103.21.244.0/22,103.22.200.0/22,103.31.4.0/22,141.101.64.0/18,108.162.192.0/18,190.93.240.0/20,188.114.96.0/20,197.234.240.0/22,198.41.128.0/17,162.158.0.0/15,104.16.0.0/13,104.24.0.0/14,172.64.0.0/13,131.0.72.0/22,2400:cb00::/32,2606:4700::/32,2803:f800::/32,2405:b500::/32,2405:8100::/32,2a06:98c0::/29,2c0f:f248::/32
```

### HSTS
`Strict-Transport-Security` is sent on HTTPS requests outside `local` using:
```dotenv
HSTS_MAX_AGE=300
HSTS_INCLUDE_SUBDOMAINS=false
```
Start with `300` seconds to verify HTTPS works cleanly across all endpoints before increasing to `31536000`.

### Production Deployment Checklist
See [docs/PRODUCTION_CHECKLIST.md](docs/PRODUCTION_CHECKLIST.md) and `scripts/prod-check.sh`.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
