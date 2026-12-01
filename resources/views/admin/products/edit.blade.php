<x-admin-layout :title="'Edit: ' . $product->name" pretitle="Catalog Management">
    <x-slot:actions>
        <a href="{{ route('admin.products.index') }}" class="admin-btn-secondary text-xs">
            &larr; Back to Products
        </a>
    </x-slot:actions>

    <div class="max-w-4xl mx-auto">
        <form
            method="POST"
            action="{{ route('admin.products.update', $product) }}"
            enctype="multipart/form-data"
            x-data="{
                productType: '{{ old('product_type', $product->isBox() ? 'box' : 'standard') }}',
                category: @js(old('category', $product->isBox() ? ($categories[0] ?? 'classic') : $product->category)),
                boxType: '{{ old('box_type', $product->is_custom_box ? 'custom' : 'fixed') }}',
                boxItems: {{ json_encode(old('box_items', ($product->category === \App\Support\ProductCategories::BOXES && ! $product->is_custom_box) ? $product->items->map(fn($item) => ['product_id' => $item->id, 'quantity' => (int) $item->pivot->quantity])->values()->all() : [])) }},
                availableProducts: {{ json_encode($nonBoxProducts->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'stock' => $p->stock])) }},
                init() {
                    if (this.productType === 'box' && this.boxType === 'fixed' && this.boxItems.length === 0) {
                        this.addItem();
                    }
                    this.$watch('productType', (value) => {
                        if (value === 'box' && this.boxType === 'fixed' && this.boxItems.length === 0) {
                            this.addItem();
                        }
                    });
                    this.$watch('boxType', (value) => {
                        if (this.productType === 'box' && value === 'fixed' && this.boxItems.length === 0) {
                            this.addItem();
                        }
                    });
                },
                addItem() {
                    this.boxItems.push({ product_id: '', quantity: 1 });
                },
                removeItem(index) {
                    if (this.boxItems.length > 1) {
                        this.boxItems.splice(index, 1);
                    }
                }
            }"
            class="space-y-6"
        >
            @csrf
            @method('PUT')

            <!-- Basic Details Card -->
            <x-admin.card title="Product Information" pretitle="General Details">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Product Name -->
                    <x-admin.input
                        name="name"
                        label="Product Name"
                        :value="$product->name"
                        required="true"
                    />

                    <!-- Slug -->
                    <x-admin.input
                        name="slug"
                        label="URL Slug"
                        :value="$product->slug"
                        required="true"
                        hint="Unique identifier used in URLs"
                    />

                    <!-- Product Type -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Product Type</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-start gap-3 p-3 rounded-xl border-2 cursor-pointer transition-all"
                                :class="productType === 'standard' ? 'border-rose-500 bg-rose-50/40' : 'border-slate-200 hover:border-slate-300'">
                                <input type="radio" name="product_type" value="standard" x-model="productType" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Standard Product</div>
                                    <div class="text-[11px] text-slate-500">Doughnuts, cookies, drinks, or any custom category.</div>
                                </div>
                            </label>
                            <label class="flex items-start gap-3 p-3 rounded-xl border-2 cursor-pointer transition-all"
                                :class="productType === 'box' ? 'border-rose-500 bg-rose-50/40' : 'border-slate-200 hover:border-slate-300'">
                                <input type="radio" name="product_type" value="box" x-model="productType" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Box Product (Fixed or Custom)</div>
                                    <div class="text-[11px] text-slate-500">Automatically assigned to the Boxes category.</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Category -->
                    <div x-show="productType === 'standard'">
                        <x-admin.input
                            name="category"
                            label="Category"
                            list="category-suggestions"
                            x-model="category"
                            x-bind:disabled="productType !== 'standard'"
                            autocomplete="off"
                            placeholder="Select or type a category (e.g. Classic, Drinks)"
                            hint="Pick an existing category or type a new name. 'boxes' is reserved."
                        />
                        <datalist id="category-suggestions">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}">{{ \App\Support\ProductCategories::label($cat) }}</option>
                            @endforeach
                        </datalist>
                    </div>

                    <div x-show="productType === 'box'" x-cloak>
                        <input type="hidden" name="category" value="{{ \App\Support\ProductCategories::BOXES }}" x-bind:disabled="productType !== 'box'">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Category</label>
                        <div class="px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700">
                            Boxes (automatic for box products)
                        </div>
                    </div>

                    <!-- Price -->
                    <x-admin.input
                        name="price"
                        type="number"
                        step="0.01"
                        label="Price (EGP)"
                        :value="$product->price"
                        required="true"
                    />

                    <!-- Stock (nullable) -->
                    <div x-show="productType !== 'box'">
                        <x-admin.input
                            name="stock"
                            type="number"
                            label="Stock Inventory Units"
                            :value="$product->stock"
                            placeholder="Unlimited if empty"
                            hint="Leave blank if this item has unlimited inventory"
                        />
                    </div>

                    <div x-show="productType === 'box'" x-cloak class="p-3 bg-amber-50 rounded-lg text-xs text-amber-800 flex items-center">
                        <div>
                            <strong>Note on Boxes:</strong> Current derived availability is <strong>{{ $product->availableQuantity() }}</strong> based on component stock.
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="md:col-span-2">
                        <x-admin.textarea
                            name="description"
                            label="Description"
                            :value="$product->description"
                            rows="3"
                        />
                    </div>
                </div>
            </x-admin.card>

            <!-- Box Type & Configuration (Only shown when productType is box) -->
            <template x-if="productType === 'box'">
                <div x-cloak class="space-y-6 transition-all">
                    <x-admin.card title="Box Type" pretitle="Fixed vs Build-Your-Own">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <label class="flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition-all"
                                :class="boxType === 'fixed' ? 'border-rose-500 bg-rose-50/40' : 'border-slate-200 hover:border-slate-300'">
                                <input type="radio" name="box_type" value="fixed" x-model="boxType" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Fixed Box (Preset Recipe)</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">Admin defines exact doughnuts and quantities inside.</div>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition-all"
                                :class="boxType === 'custom' ? 'border-rose-500 bg-rose-50/40' : 'border-slate-200 hover:border-slate-300'">
                                <input type="radio" name="box_type" value="custom" x-model="boxType" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Custom Box (Build-Your-Own)</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">Customer picks their own flavors up to the box size.</div>
                                </div>
                            </label>
                        </div>
                    </x-admin.card>

                    <!-- Fixed Box Recipe Composition -->
                    <template x-if="boxType === 'fixed'">
                        <x-admin.card title="Box Composition Recipe" pretitle="Constituent Doughnuts / Pastries">
                            <p class="text-xs text-slate-500 mb-4">
                                Define which doughnuts are packed inside this curated box and the quantity for each.
                            </p>

                            <div class="space-y-3">
                                <template x-for="(item, index) in boxItems" :key="index">
                                    <div class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200/80 rounded-xl">
                                        <div class="flex-1">
                                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Doughnut / Component</label>
                                            <select
                                                :name="`box_items[${index}][product_id]`"
                                                x-model="item.product_id"
                                                required
                                                class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 bg-white"
                                            >
                                                <option value="">Select a doughnut...</option>
                                                <template x-for="prod in availableProducts" :key="prod.id">
                                                    <option :value="prod.id" x-text="`${prod.name} (${prod.stock !== null ? prod.stock + ' in stock' : 'unlimited'})`"></option>
                                                </template>
                                            </select>
                                        </div>

                                        <div class="w-28">
                                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Quantity</label>
                                            <input
                                                type="number"
                                                min="1"
                                                :name="`box_items[${index}][quantity]`"
                                                x-model="item.quantity"
                                                required
                                                class="w-full text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 bg-white"
                                            />
                                        </div>

                                        <div class="pt-5">
                                            <button
                                                type="button"
                                                @click="removeItem(index)"
                                                class="p-2 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-white transition-colors"
                                                title="Remove component"
                                            >
                                                <x-admin.icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="mt-4">
                                <button
                                    type="button"
                                    @click="addItem()"
                                    class="admin-btn-secondary text-xs"
                                >
                                    <x-admin.icon name="plus" class="w-3.5 h-3.5" />
                                    <span>Add Component Doughnut</span>
                                </button>
                            </div>
                        </x-admin.card>
                    </template>

                    <!-- Custom Box Configuration -->
                    <template x-if="boxType === 'custom'">
                        <x-admin.card title="Custom Box Configuration" pretitle="Build-Your-Own Rules">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <x-admin.input
                                        name="box_size"
                                        type="number"
                                        min="1"
                                        label="Box Size (Number of Items)"
                                        :value="old('box_size', $product->box_size ?? 6)"
                                        placeholder="e.g. 6"
                                        hint="Customer must pick exactly this many items"
                                    />
                                </div>

                                <div class="pt-6">
                                    <x-admin.checkbox
                                        name="allow_duplicates"
                                        label="Allow Duplicate Flavors"
                                        :checked="(bool) old('allow_duplicates', $product->allow_duplicates)"
                                    />
                                    <p class="text-[11px] text-slate-400 mt-1">If checked, customers can pick the same flavor multiple times.</p>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-2">Allowed Flavor Categories</label>
                                    @php
                                        $selectedAllowedCategories = (array) old('allowed_categories', $product->allowed_categories ?? ['classic', 'filled']);
                                    @endphp
                                    <div class="flex flex-wrap gap-4">
                                        @foreach ($categories as $cat)
                                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer">
                                                <input
                                                    type="checkbox"
                                                    name="allowed_categories[]"
                                                    value="{{ $cat }}"
                                                    @checked(in_array($cat, $selectedAllowedCategories, true))
                                                    class="rounded border-slate-300 text-rose-600 focus:ring-rose-500"
                                                >
                                                <span>{{ \App\Support\ProductCategories::label($cat) }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('allowed_categories')
                                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </x-admin.card>
                    </template>
                </div>
            </template>

            <!-- Media & Settings Card -->
            <x-admin.card title="Media & Visibility" pretitle="Display Settings">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Replace Image File</label>
                        <input
                            type="file"
                            name="image_file"
                            accept="image/*"
                            class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100 cursor-pointer"
                        />
                        <p class="text-[11px] text-slate-400">Supported formats: JPG, PNG, WEBP, SVG</p>

                        <div class="pt-2">
                            <x-admin.input
                                name="image"
                                label="Or Asset Path"
                                :value="$product->image"
                            />
                        </div>
                    </div>

                    <!-- Current Image Preview -->
                    <div>
                        <span class="block text-xs font-semibold text-slate-700 mb-1.5">Current Image Preview</span>
                        <div class="w-32 h-32 rounded-xl bg-slate-50 border border-slate-200 p-2 flex items-center justify-center">
                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" class="max-w-full max-h-full object-contain">
                        </div>
                    </div>

                    <div class="md:col-span-2 pt-4 border-t border-slate-100 flex flex-wrap gap-6">
                        <x-admin.checkbox
                            name="is_active"
                            label="Active (Visible in Storefront & Menu)"
                            :checked="$product->is_active"
                        />

                        <x-admin.checkbox
                            name="is_featured"
                            label="Featured Product (Showcase on Hero Carousel)"
                            :checked="$product->is_featured"
                        />
                    </div>
                </div>
            </x-admin.card>

            <!-- Actions Bar -->
            <div class="flex items-center justify-end gap-3 pt-4">
                <a href="{{ route('admin.products.index') }}" class="admin-btn-secondary">
                    Cancel
                </a>
                <button type="submit" class="admin-btn-primary">
                    Update Product
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
