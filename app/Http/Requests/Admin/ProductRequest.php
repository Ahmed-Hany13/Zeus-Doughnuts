<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $slug = $this->slug ? Str::slug($this->slug) : Str::slug($this->name ?? '');
        $category = $this->input('category');
        $isBoxCategory = $category === ProductCategory::Boxes->value;
        $boxType = $this->input('box_type');
        $isCustomBox = $isBoxCategory && (
            $boxType === 'custom'
            || ($boxType === null && $this->boolean('is_custom_box'))
        );

        $boxItems = $this->input('box_items');
        if (! $isBoxCategory || $isCustomBox) {
            $boxItems = null;
        } elseif (is_array($boxItems)) {
            $boxItems = array_values(array_filter($boxItems, function ($item) {
                if (! is_array($item)) {
                    return false;
                }

                $productId = $item['product_id'] ?? null;

                return $productId !== null && $productId !== '';
            }));
        }

        $allowedCategories = $this->input('allowed_categories');
        if ($isCustomBox && is_array($allowedCategories)) {
            $allowedCategories = array_values(array_unique(array_filter(
                $allowedCategories,
                fn ($cat) => is_string($cat) && $cat !== ''
            )));
        } elseif (! $isCustomBox) {
            $allowedCategories = null;
        }

        $payload = [
            'slug' => $slug,
            'is_active' => $this->boolean('is_active'),
            'is_featured' => $this->boolean('is_featured'),
            'stock' => $isBoxCategory || $this->stock === '' || is_null($this->stock) ? null : (int) $this->stock,
            'is_custom_box' => $isCustomBox,
            'box_size' => $isCustomBox && $this->box_size !== '' && ! is_null($this->box_size)
                ? (int) $this->box_size
                : ($isCustomBox ? $this->box_size : null),
            'allowed_categories' => $allowedCategories,
            'allow_duplicates' => $isCustomBox ? $this->boolean('allow_duplicates') : false,
        ];

        if (! $isBoxCategory || $isCustomBox) {
            $payload['box_items'] = null;
        } elseif (is_array($boxItems)) {
            $payload['box_items'] = $boxItems;
        }

        $this->merge($payload);
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->id;
        $isBoxCategory = $this->input('category') === ProductCategory::Boxes->value;
        $isCustomBox = $isBoxCategory && $this->boolean('is_custom_box');
        $isFixedBox = $isBoxCategory && ! $isCustomBox;

        $boxItemRules = $isFixedBox
            ? ['required', 'array', 'min:1']
            : ['exclude'];

        $selectableCategories = [
            ProductCategory::Classic->value,
            ProductCategory::Filled->value,
            ProductCategory::Cookies->value,
        ];

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'slug')->ignore($productId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', new Enum(ProductCategory::class)],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'is_custom_box' => ['boolean'],
            'box_size' => $isCustomBox ? ['required', 'integer', 'min:1'] : ['exclude'],
            'allowed_categories' => $isCustomBox ? ['required', 'array', 'min:1'] : ['exclude'],
            'allowed_categories.*' => [
                $isCustomBox ? 'required' : 'exclude',
                'string',
                Rule::in($selectableCategories),
            ],
            'allow_duplicates' => ['boolean'],
            'image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
            'image' => ['nullable', 'string', 'max:255'],
            'box_items' => $boxItemRules,
            'box_items.*.product_id' => [
                $isFixedBox ? 'required' : 'exclude',
                'integer',
                'distinct',
                Rule::exists('products', 'id')->where(fn ($query) => $query->where('category', '!=', ProductCategory::Boxes->value)),
            ],
            'box_items.*.quantity' => [
                $isFixedBox ? 'required' : 'exclude',
                'integer',
                'min:1',
            ],
        ];
    }
}
