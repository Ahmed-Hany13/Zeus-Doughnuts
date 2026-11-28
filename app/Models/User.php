<?php

namespace App\Models;

use App\Notifications\StaffVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * role, is_active, email_verified_at, and must_change_password are
     * deliberately excluded — they must be set explicitly.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * Send the email verification notification.
     *
     * Staff accounts receive a notification with a longer-lived signed link.
     */
    public function sendEmailVerificationNotification(): void
    {
        if ($this->isStaff()) {
            $this->notify(new StaffVerifyEmail);
        } else {
            $this->notify(new VerifyEmail);
        }
    }

    /**
     * Scope: users eligible to receive new-order notifications.
     *
     * Criteria: role is admin or cashier, account is active, email is verified,
     * and an email address is present.
     */
    public function scopeOrderNotifiable(Builder $query): Builder
    {
        return $query->whereIn('role', ['admin', 'cashier'])
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->whereNotNull('email');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCashier(): bool
    {
        return $this->role === 'cashier';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'cashier'], true);
    }

    public function isClient(): bool
    {
        return $this->role === 'client';
    }

    public function panelLabel(): string
    {
        return $this->isCashier() ? 'Orders & Products' : 'Dashboard & Orders';
    }

    public function panelUrl(): string
    {
        if ($this->isAdmin()) {
            return route('admin.dashboard');
        }

        if ($this->isCashier()) {
            return route('admin.orders.index');
        }

        return route('client.dashboard');
    }

    public function postVerificationUrl(): string
    {
        if ($this->isClient()) {
            return route('home', absolute: false);
        }

        if ($this->must_change_password) {
            return route('staff.force-change-password', absolute: false);
        }

        return parse_url($this->panelUrl(), PHP_URL_PATH) ?: '/';
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }
}
