<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CouponController extends Controller
{
    public function __construct(private readonly AdminAuditLogger $auditLogger) {}

    public function index(Request $request)
    {
        Gate::authorize('access-admin-only');
        $query = Coupon::query()->withCount('orders');

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        if ($status = $request->query('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($search = $request->query('search')) {
            $query->where('code', 'like', "%{$search}%");
        }

        $coupons = $query->latest()->paginate(10)->withQueryString();

        return view('admin.coupons.index', [
            'coupons' => $coupons,
            'currentType' => $request->query('type'),
            'currentStatus' => $request->query('status'),
            'search' => $request->query('search'),
        ]);
    }

    public function create()
    {
        Gate::authorize('access-admin-only');

        return view('admin.coupons.create');
    }

    public function store(CouponRequest $request)
    {
        Gate::authorize('access-admin-only');

        $coupon = Coupon::create($request->validated());
        $this->auditLogger->log('created', $coupon, [], $coupon->toArray());

        return redirect()->route('admin.coupons.index')
            ->with('success', "Coupon '{$coupon->code}' created successfully.");
    }

    public function edit(Coupon $coupon)
    {
        Gate::authorize('access-admin-only');

        return view('admin.coupons.edit', [
            'coupon' => $coupon,
        ]);
    }

    public function update(CouponRequest $request, Coupon $coupon)
    {
        Gate::authorize('access-admin-only');

        $before = $coupon->toArray();
        $coupon->update($request->validated());
        $this->auditLogger->log('updated', $coupon, $before, $coupon->fresh()->toArray());

        return redirect()->route('admin.coupons.index')
            ->with('success', "Coupon '{$coupon->code}' updated successfully.");
    }

    public function destroy(Coupon $coupon)
    {
        Gate::authorize('access-admin-only');
        $before = $coupon->toArray();
        $couponId = $coupon->id;
        $code = $coupon->code;
        $coupon->delete();
        $this->auditLogger->log('deleted', Coupon::class, $before, [], $couponId);

        return redirect()->route('admin.coupons.index')
            ->with('success', "Coupon '{$code}' deleted successfully.");
    }
}
