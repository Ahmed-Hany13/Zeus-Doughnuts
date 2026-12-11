<?php

namespace App\Http\Controllers;

use App\Models\HeroSlot;
use App\Models\Product;
use App\Models\Review;
use App\Support\CustomBoxReturnUrl;
use App\Support\ProductCategories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * Display the main storefront / menu.
     */
    public function index(Request $request)
    {
        $categories = ProductCategories::availableForMenu();
        $rawCategory = $request->query('category');
        $selectedCategory = is_string($rawCategory) ? $rawCategory : null;
        $search = $request->query('search');

        if (
            $selectedCategory === null
            || ! ProductCategories::isValidSlug($selectedCategory)
            || ! in_array($selectedCategory, $categories, true)
        ) {
            $selectedCategory = null;
        }

        $query = Product::query()->active()->excludingCustomBoxes();

        if ($selectedCategory) {
            $query->where('category', $selectedCategory);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $products = $query->with(['items'])->get();

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'html' => view('partials.product-grid', [
                    'products' => $products,
                ])->render(),
                'category' => $selectedCategory,
                'search' => $search ?? '',
                'count' => $products->count(),
            ]);
        }

        $hasFullMenuLoaded = ! $selectedCategory && ! $search;

        // Featured products for the hero carousel/showcase
        if ($hasFullMenuLoaded) {
            $featuredProducts = $products->where('is_featured', true)->take(6)->values();
            if ($featuredProducts->count() < 3) {
                $featuredProducts = $products->take(4)->values();
            }
        } else {
            $featuredProducts = Product::query()
                ->active()
                ->excludingCustomBoxes()
                ->where('is_featured', true)
                ->with(['items'])
                ->take(6)
                ->get();

            // Fallback if not enough featured
            if ($featuredProducts->count() < 3) {
                $featuredProducts = Product::query()
                    ->active()
                    ->excludingCustomBoxes()
                    ->with(['items'])
                    ->take(4)
                    ->get();
            }
        }

        // Resolve Hero Showcase Slots
        $heroSlotsData = HeroSlot::with('product')->get()->keyBy('slot');

        $nonBoxActiveProducts = $hasFullMenuLoaded
            ? $products->where('category', '!=', ProductCategories::BOXES)->values()
            : Product::query()
                ->active()
                ->where('category', '!=', ProductCategories::BOXES)
                ->with(['items'])
                ->get();

        $heroFallbackPool = $nonBoxActiveProducts->where('is_featured', true)->values();
        if ($heroFallbackPool->count() < 3) {
            $heroFallbackPool = $heroFallbackPool->concat($nonBoxActiveProducts)->unique('id');
        }

        // Top selling product for auto mode (active, non-box, highest quantity in order_details excluding cancelled orders)
        $autoBestSeller = null;
        $topSellingProductId = Cache::remember('storefront.top_selling_product_id', 600, function () {
            return (int) (DB::table('order_details')
                ->join('orders', 'order_details.order_id', '=', 'orders.id')
                ->join('products', 'order_details.product_id', '=', 'products.id')
                ->where('orders.status', '!=', 'cancelled')
                ->where('products.is_active', true)
                ->where('products.category', '!=', ProductCategories::BOXES)
                ->groupBy('order_details.product_id')
                ->selectRaw('order_details.product_id, SUM(order_details.quantity) as total_quantity')
                ->orderByDesc('total_quantity')
                ->value('order_details.product_id') ?? 0);
        });

        if ($topSellingProductId > 0) {
            $autoBestSeller = $nonBoxActiveProducts->firstWhere('id', $topSellingProductId);
        }
        if (! $autoBestSeller) {
            $autoBestSeller = $heroFallbackPool->firstWhere('is_featured', true) ?? $heroFallbackPool->first();
        }

        $usedHeroProductIds = [];
        $heroSlots = [];

        foreach (['special_left', 'best_seller', 'special_right'] as $slotKey) {
            $slotRecord = $heroSlotsData->get($slotKey);
            $product = null;

            if ($slotKey === 'best_seller' && $slotRecord && $slotRecord->is_auto) {
                $product = $autoBestSeller;
            } elseif ($slotRecord && $slotRecord->product && $slotRecord->product->is_active) {
                $product = $slotRecord->product;
            }

            if (! $product) {
                $product = $heroFallbackPool->first(fn ($p) => ! in_array($p->id, $usedHeroProductIds, true))
                    ?? $heroFallbackPool->first();
            }

            if ($product) {
                $usedHeroProductIds[] = $product->id;
            }

            $defaultBadge = match ($slotKey) {
                'best_seller' => 'HOT SELLER',
                'special_right' => 'NEW',
                default => null,
            };

            $badgeText = $slotRecord ? $slotRecord->badge_text : $defaultBadge;

            $slotModel = $slotRecord ?? new HeroSlot([
                'slot' => $slotKey,
                'is_auto' => $slotKey === 'best_seller',
                'badge_text' => $badgeText,
            ]);
            $slotModel->badge_text = $badgeText;
            $slotModel->setRelation('product', $product);

            $heroSlots[$slotKey] = $slotModel;
        }

        // Pre-built Boxes
        $boxes = $hasFullMenuLoaded
            ? $products->where('category', ProductCategories::BOXES)->values()
            : Product::query()
                ->active()
                ->inCategory(ProductCategories::BOXES)
                ->excludingCustomBoxes()
                ->with(['items'])
                ->get();

        $customBoxes = Product::query()
            ->active()
            ->customBoxes()
            ->get();

        // Customer reviews for testimonials
        $testimonials = Review::query()
            ->where('is_approved', true)
            ->where('rating', '>=', 4)
            ->with(['user', 'product'])
            ->latest()
            ->take(6)
            ->get();

        return view('welcome', [
            'products' => $products,
            'featuredProducts' => $featuredProducts,
            'heroSlots' => $heroSlots,
            'hero_slots' => $heroSlots,
            'boxes' => $boxes,
            'customBoxes' => $customBoxes,
            'testimonials' => $testimonials,
            'categories' => $categories,
            'currentCategory' => $selectedCategory,
            'search' => $search,
        ]);
    }

    /**
     * Display the specified product.
     */
    public function show(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $product->load([
            'items',
            'reviews' => function ($q) {
                $q->where('is_approved', true)->with('user')->latest();
            },
        ]);

        $approvedReviews = $product->reviews;
        $reviewCount = $approvedReviews->count();
        $averageRating = $reviewCount > 0 ? round((float) $approvedReviews->avg('rating'), 1) : null;

        $relatedProducts = Product::query()
            ->active()
            ->where('category', $product->category)
            ->where('id', '!=', $product->id)
            ->with(['items'])
            ->take(4)
            ->get();

        $eligibleFlavors = $product->isCustomBox()
            ? $product->eligibleCustomBoxFlavors()
            : collect();

        $boxReturnUrl = null;

        if ($product->isCustomBox()) {
            $sessionKey = CustomBoxReturnUrl::sessionKey($product->slug);
            $explicitReturnUrl = $request->query('return_to');

            if (is_string($explicitReturnUrl)) {
                $previousUrl = CustomBoxReturnUrl::toRelativePath($explicitReturnUrl, $request);
            } elseif ($request->headers->has('referer')) {
                $previousUrl = CustomBoxReturnUrl::toRelativePath(url()->previous(), $request);
            } else {
                $previousUrl = null;
            }

            if ($previousUrl !== null) {
                $normalizePath = static fn (?string $path): string => rtrim($path ?: '/', '/') ?: '/';
                $previousPath = $normalizePath(parse_url($previousUrl, PHP_URL_PATH));
                $excludedPaths = array_map(
                    fn (string $url): string => $normalizePath(parse_url($url, PHP_URL_PATH)),
                    [
                        route('products.show', $product->slug, false),
                        route('cart.index', [], false),
                        route('checkout.index', [], false),
                        route('login', [], false),
                    ],
                );

                if (! in_array($previousPath, $excludedPaths, true)) {
                    session()->put($sessionKey, $previousUrl);
                }
            }

            $storedReturnUrl = session()->get($sessionKey);
            $boxReturnUrl = is_string($storedReturnUrl)
                ? CustomBoxReturnUrl::toRelativePath($storedReturnUrl, $request)
                : null;
        }

        return view('products.show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'reviewCount' => $reviewCount,
            'averageRating' => $averageRating,
            'eligibleFlavors' => $eligibleFlavors,
            'boxReturnUrl' => $boxReturnUrl,
        ]);
    }
}
