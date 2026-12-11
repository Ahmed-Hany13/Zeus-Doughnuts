<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ProductCategories
{
    public const BOXES = 'boxes';

    public const MAX_LENGTH = 40;

    public const SLUG_PATTERN = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    /**
     * Priority order for leading storefront/admin category tabs.
     *
     * @var list<string>
     */
    public const PRIORITY_ORDER = ['classic', 'filled', 'cookies'];

    /**
     * Normalize a raw category input into a lowercase slug.
     */
    public static function normalize(string $value): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($value)) ?? '';

        return Str::slug($collapsed);
    }

    /**
     * Determine whether a string is a valid normalized category slug.
     */
    public static function isValidSlug(string $slug): bool
    {
        return $slug !== ''
            && mb_strlen($slug) <= self::MAX_LENGTH
            && preg_match(self::SLUG_PATTERN, $slug) === 1;
    }

    /**
     * Derive the human-readable display label from a category slug.
     */
    public static function label(string $slug): string
    {
        return Str::headline($slug);
    }

    /**
     * Slugs reserved by boxes, query keywords, or top-level routes.
     *
     * @return list<string>
     */
    public static function reserved(): array
    {
        return [
            self::BOXES,
            'all',
            'custom',
            'custom-boxes',
            'category',
            'search',
            'status',
            'page',
            'sort',
            'filter',
            'home',
            'menu',
            'products',
            'cart',
            'checkout',
            'orders',
            'dashboard',
            'staff',
            'admin',
            'profile',
            'reviews',
            'login',
            'register',
            'logout',
            'password',
            'verify-email',
            'forgot-password',
            'reset-password',
        ];
    }

    /**
     * Distinct categories across all products (active and inactive), ordered for display.
     *
     * @return list<string>
     */
    public static function available(): array
    {
        $categories = Product::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->all();

        return self::sort($categories);
    }

    /**
     * Distinct non-box categories across all products, ordered for display.
     *
     * @return list<string>
     */
    public static function availableNonBox(): array
    {
        return array_values(array_filter(
            self::available(),
            fn (string $category): bool => $category !== self::BOXES
        ));
    }

    /**
     * Distinct categories of active products shown in the storefront menu (excluding custom boxes).
     *
     * @return list<string>
     */
    public static function availableForMenu(): array
    {
        return Cache::remember('storefront.menu_categories', 300, function (): array {
            $categories = Product::query()
                ->active()
                ->excludingCustomBoxes()
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->pluck('category')
                ->all();

            return self::sort($categories);
        });
    }

    /**
     * Sort category slugs with classic, filled, cookies first, then alphabetically.
     *
     * @param  iterable<int, string>  $categories
     * @return list<string>
     */
    public static function sort(iterable $categories): array
    {
        $unique = [];
        foreach ($categories as $category) {
            if (is_string($category) && $category !== '') {
                $unique[$category] = true;
            }
        }

        $ordered = [];
        foreach (self::PRIORITY_ORDER as $priority) {
            if (isset($unique[$priority])) {
                $ordered[] = $priority;
                unset($unique[$priority]);
            }
        }

        $remaining = array_keys($unique);
        sort($remaining, SORT_STRING);

        return array_values(array_merge($ordered, $remaining));
    }
}
