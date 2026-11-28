<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeroSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'slot',
        'product_id',
        'is_auto',
        'badge_text',
    ];

    protected function casts(): array
    {
        return [
            'is_auto' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
