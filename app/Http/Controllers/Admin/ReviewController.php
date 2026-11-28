<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    public function __construct(private readonly AdminAuditLogger $auditLogger) {}

    public function index(Request $request)
    {
        Gate::authorize('access-admin-only');
        $query = Review::query()->with(['user', 'product']);

        if ($productId = $request->query('product_id')) {
            $query->where('product_id', $productId);
        }

        if ($rating = $request->query('rating')) {
            $query->where('rating', (int) $rating);
        }

        if ($status = $request->query('status')) {
            if ($status === 'approved') {
                $query->where('is_approved', true);
            } elseif ($status === 'pending') {
                $query->where('is_approved', false);
            }
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $reviews = $query->latest()->paginate(10)->withQueryString();

        $products = Product::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'products' => $products,
            'currentProduct' => $request->query('product_id'),
            'currentRating' => $request->query('rating'),
            'currentStatus' => $request->query('status'),
            'search' => $request->query('search'),
        ]);
    }

    public function toggleApproval(Review $review)
    {
        Gate::authorize('access-admin-only');

        $before = ['is_approved' => (bool) $review->is_approved];
        $review->update([
            'is_approved' => ! $review->is_approved,
        ]);

        $this->auditLogger->log('approval_toggled', $review, $before, ['is_approved' => (bool) $review->is_approved]);

        $statusText = $review->is_approved ? 'approved' : 'unapproved';

        return back()->with('success', "Review #{$review->id} has been {$statusText}.");
    }

    public function destroy(Review $review)
    {
        Gate::authorize('access-admin-only');
        $before = $review->toArray();
        $id = $review->id;
        $review->delete();

        $this->auditLogger->log('deleted', Review::class, $before, [], $id);

        return back()->with('success', "Review #{$id} has been deleted.");
    }
}
