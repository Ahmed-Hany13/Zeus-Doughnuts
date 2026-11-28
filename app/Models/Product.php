<?php

namespace App\Models;

use App\Enums\ProductCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image',
        'category',
        'price',
        'stock',
        'is_active',
        'is_featured',
        'is_custom_box',
        'box_size',
        'allowed_categories',
        'allow_duplicates',
    ];

    protected function casts(): array
    {
        return [
            'category' => ProductCategory::class,
            'price' => 'decimal:2',
            'stock' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_custom_box' => 'boolean',
            'box_size' => 'integer',
            'allowed_categories' => 'array',
            'allow_duplicates' => 'boolean',
        ];
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'box_items', 'box_id', 'product_id')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function boxes(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'box_items', 'product_id', 'box_id')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function isBox(): bool
    {
        return $this->category === ProductCategory::Boxes
            || $this->category === ProductCategory::boxes
            || ($this->category instanceof ProductCategory && $this->category->value === 'boxes')
            || $this->category === 'boxes';
    }

    public function isCustomBox(): bool
    {
        return $this->isBox() && (bool) $this->is_custom_box;
    }

    public function isFixedBox(): bool
    {
        return $this->isBox() && ! $this->is_custom_box;
    }

    public function eligibleCustomBoxFlavors()
    {
        $allowed = array_values(array_diff(
            $this->allowed_categories ?? [],
            [ProductCategory::Boxes->value]
        ));

        if (empty($allowed)) {
            return collect();
        }

        return static::query()
            ->active()
            ->whereIn('category', $allowed)
            ->where(function (Builder $query) {
                $query->whereNull('stock')->orWhere('stock', '>', 0);
            })
            ->orderBy('category')
            ->orderBy('name')
            ->get();
    }

    public function availableQuantity(): int
    {
        if ($this->isCustomBox()) {
            $boxSize = (int) ($this->box_size ?? 0);
            if ($boxSize <= 0) {
                return 0;
            }

            $flavors = $this->eligibleCustomBoxFlavors();
            if ($flavors->isEmpty()) {
                return 0;
            }

            if (! $this->allow_duplicates) {
                return $flavors->count() >= $boxSize ? 1 : 0;
            }

            if ($flavors->contains(fn (self $flavor) => is_null($flavor->stock))) {
                return PHP_INT_MAX;
            }

            return (int) floor($flavors->sum('stock') / $boxSize);
        }

        if ($this->isBox()) {
            $items = $this->items;

            if ($items->isEmpty()) {
                return 0;
            }

            $quantities = $items->map(function ($item) {
                $pivotQty = (int) ($item->pivot?->quantity ?? 1);

                if ($pivotQty <= 0) {
                    return 0;
                }

                if (is_null($item->stock)) {
                    return PHP_INT_MAX;
                }

                return (int) floor(((int) $item->stock) / $pivotQty);
            });

            return (int) $quantities->min();
        }

        return is_null($this->stock) ? PHP_INT_MAX : (int) $this->stock;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeCustomBoxes(Builder $query): Builder
    {
        return $query
            ->where('category', ProductCategory::Boxes->value)
            ->where('is_custom_box', true);
    }

    public function scopeExcludingCustomBoxes(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('category', '!=', ProductCategory::Boxes->value)
                ->orWhere('is_custom_box', false)
                ->orWhereNull('is_custom_box');
        });
    }

    public function scopeInCategory(Builder $query, ProductCategory|string $category): Builder
    {
        $value = $category instanceof ProductCategory ? $category->value : $category;

        return $query->where('category', $value);
    }
}
