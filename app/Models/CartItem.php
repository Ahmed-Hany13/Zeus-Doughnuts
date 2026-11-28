<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id',
        'product_id',
        'quantity',
        'selection_hash',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function selections(): HasMany
    {
        return $this->hasMany(CartItemSelection::class);
    }

    /**
     * Compute a deterministic hash for a map of [product_id => quantity].
     */
    public static function computeSelectionHash(array $selections): string
    {
        $normalized = [];
        foreach ($selections as $productId => $qty) {
            $pid = (int) $productId;
            $q = (int) $qty;
            if ($pid > 0 && $q > 0) {
                $normalized[$pid] = $q;
            }
        }

        if (empty($normalized)) {
            return '';
        }

        ksort($normalized);

        return hash('sha256', json_encode($normalized));
    }
}
