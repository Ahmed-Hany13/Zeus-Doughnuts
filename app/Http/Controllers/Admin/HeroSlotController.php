<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HeroSlotRequest;
use App\Models\HeroSlot;
use App\Models\Product;
use App\Services\AdminAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HeroSlotController extends Controller
{
    public function __construct(private readonly AdminAuditLogger $auditLogger) {}

    public function edit(): View
    {
        Gate::authorize('access-admin-only');
        $slots = HeroSlot::with('product')->get()->keyBy('slot');
        $products = Product::query()
            ->active()
            ->where('category', '!=', ProductCategory::Boxes->value)
            ->orderBy('name')
            ->get();

        return view('admin.hero', compact('slots', 'products'));
    }

    public function update(HeroSlotRequest $request): RedirectResponse
    {
        Gate::authorize('access-admin-only');

        $slotsData = $request->validated('slots');

        foreach (['special_left', 'best_seller', 'special_right'] as $slotName) {
            $data = $slotsData[$slotName] ?? [];
            $isAuto = $slotName === 'best_seller' ? (bool) ($data['is_auto'] ?? false) : false;
            $productId = $isAuto ? null : ($data['product_id'] ?? null);
            $badgeText = isset($data['badge_text']) && trim($data['badge_text']) !== '' ? trim($data['badge_text']) : null;

            $existing = HeroSlot::where('slot', $slotName)->first();
            $before = $existing?->only(['slot', 'product_id', 'is_auto', 'badge_text']) ?? [];

            $slot = HeroSlot::updateOrCreate(
                ['slot' => $slotName],
                [
                    'product_id' => $productId,
                    'is_auto' => $isAuto,
                    'badge_text' => $badgeText,
                ]
            );

            $after = $slot->only(['slot', 'product_id', 'is_auto', 'badge_text']);
            if ($before !== $after) {
                $this->auditLogger->log(
                    $existing ? 'updated' : 'created',
                    $slot,
                    $before,
                    $after
                );
            }
        }

        return redirect()->route('admin.hero.edit')->with('success', 'Hero showcase slots updated successfully.');
    }
}
