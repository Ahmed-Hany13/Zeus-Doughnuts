<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use App\Support\ProductCategories;
use Illuminate\Foundation\Http\FormRequest;

class HeroSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $slots = $this->input('slots');

        if (! is_array($slots)) {
            $slots = [];
            foreach (['special_left', 'best_seller', 'special_right'] as $slotKey) {
                if ($this->has("{$slotKey}_product_id") || $this->has("{$slotKey}_badge_text") || $this->has("{$slotKey}_is_auto")) {
                    $slots[$slotKey] = [
                        'product_id' => $this->input("{$slotKey}_product_id"),
                        'badge_text' => $this->input("{$slotKey}_badge_text"),
                        'is_auto' => $this->boolean("{$slotKey}_is_auto"),
                    ];
                }
            }
        }

        foreach (['special_left', 'best_seller', 'special_right'] as $slotKey) {
            if (isset($slots[$slotKey])) {
                if (isset($slots[$slotKey]['is_auto'])) {
                    $slots[$slotKey]['is_auto'] = filter_var($slots[$slotKey]['is_auto'], FILTER_VALIDATE_BOOLEAN);
                } else {
                    $slots[$slotKey]['is_auto'] = false;
                }

                if ($slotKey === 'best_seller' && ! empty($slots[$slotKey]['is_auto'])) {
                    $slots[$slotKey]['product_id'] = null;
                } elseif (empty($slots[$slotKey]['product_id'])) {
                    $slots[$slotKey]['product_id'] = null;
                }

                if (isset($slots[$slotKey]['badge_text'])) {
                    $badge = trim((string) $slots[$slotKey]['badge_text']);
                    $slots[$slotKey]['badge_text'] = $badge !== '' ? $badge : null;
                }
            }
        }

        if (! empty($slots)) {
            $this->merge(['slots' => $slots]);
        }
    }

    public function rules(): array
    {
        return [
            'slots' => ['required', 'array'],
            'slots.*.product_id' => ['nullable', 'exists:products,id'],
            'slots.*.badge_text' => ['nullable', 'string', 'max:20'],
            'slots.*.is_auto' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $slots = $this->input('slots', []);
            $chosenProductIds = [];

            foreach ($slots as $slotKey => $slotData) {
                $isAuto = $slotKey === 'best_seller' && ! empty($slotData['is_auto']);
                if ($isAuto) {
                    continue;
                }

                $productId = $slotData['product_id'] ?? null;
                if (! empty($productId)) {
                    if (in_array($productId, $chosenProductIds, false)) {
                        $validator->errors()->add('slots', 'The same product cannot be used in more than one slot.');
                        break;
                    }
                    $chosenProductIds[] = $productId;

                    $product = Product::find($productId);
                    if ($product && (! $product->is_active || $product->category === ProductCategories::BOXES)) {
                        $validator->errors()->add("slots.{$slotKey}.product_id", 'The selected product must be active and not a box.');
                    }
                }
            }
        });
    }
}
