<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'session_token',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }


    public static function current(): self
    {
        if (Auth::check()) {
            return self::firstOrCreate(['user_id' => Auth::id()]);
        }

        $token = session('cart_token');

        if (! $token) {
            $token = (string) Str::uuid();
            session(['cart_token' => $token]);
        }

        return self::firstOrCreate(['session_token' => $token]);
}
}
