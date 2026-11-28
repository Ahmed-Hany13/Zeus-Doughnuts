<x-admin-layout title="Create Product" pretitle="Catalog Management">
    <x-slot:actions>
        <a href="{{ route('admin.products.index') }}" class="admin-btn-secondary text-xs">
            &larr; Back to Products
        </a>
    </x-slot:actions>

    <div class="max-w-4xl mx-auto">
        <form
            method="POST"
            action="{{ route('admin.products.store') }}"
            enctype="multipart/form-data"
            x-data="{
                category: '{{ old('category', 'classic') }}',
                boxType: '{{ old('box_type', old('is_custom_box') ? 'custom' : 'fixed') }}',
                boxItems: {{ json_encode(old('box_items', [])) }},
                availableProducts: {{ json_encode($nonBoxProducts->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'stock' => $p->stock])) }},
                init() {
                    if (this.category === 'boxes' && this.boxType === 'fixed' && this.boxItems.length === 0) {
                        this.addItem();
                    }
                    this.$watch('category', (value) => {
                        if (value === 'boxes' && this.boxType === 'fixed' && this.boxItems.length === 0) {
                            this.addItem();
                        }
                    });
                    this.$watch('boxType', (value) => {
                        if (this.category === 'boxes' && value === 'fixed' && this.boxItems.length === 0) {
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

            <!-- Basic Details Card -->
            <x-admin.card title="Product Information" pretitle="General Details">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Product Name -->
                    <x-admin.input
                        name="name"
                        label="Product Name"
                        placeholder="e.g. Zeus Berry Bliss"                    />

                    <!-- Slug -->
                    <x-admin.input
                        name="slug"
                        label="URL Slug (Optional)"
                        placeholder="Auto-generated from name if left empty"
                        hint="Leave blank to automatically slugify the product name"
                    />

                    <!-- Category -->
                    <div>
                        <x-admin.select
                            name="category"
                            label="Category"
                            x-model="category"
                        >
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                            @endforeach
                        </x-admin.select>
                    </div>

                    <!-- Price -->
                    <x-admin.input
                        name="price"
                        type="number"
                        step="0.01"
                        label="Price (EGP)"
                        placeholder="0.00"
                    />

                    <!-- Stock (nullable) -->
                    <div x-show="category !== 'boxes'">
                        <x-admin.input
                            name="stock"
                            type="number"
                            label="Stock Inventory Units"
                            placeholder="e.g. 50 (leave empty for unlimited)"
                            hint="Leave blank if this item has unlimited inventory"
                        />
                    </div>

                    <div x-show="category === 'boxes'" class="p-3 bg-amber-50 rounded-lg text-xs text-amber-800 flex items-center">
                        <div>
                            <strong>Note on Boxes:</strong> Stock is derived dynamically from the available inventory of constituent box doughnuts.
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="md:col-span-2">
                        <x-admin.textarea
                            name="description"
                            label="Description"
                            placeholder="Flavor profile, toppings, special recipe notes..."
                            rows="3"
                        />
                    </div>
                </div>
            </x-admin.card>

            <!-- Box Type & Configuration (Only shown when category is boxes) -->
            <template x-if="category === 'boxes'">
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
                                Define which doughnuts are packed inside this curated box and the quantity for each. When an order for this box is placed, these components will be deducted from inventory automatically.
                            </p>

                            <div class="space-y-3">
                                <template x-for="(item, index) in boxItems" :key="index">
                                    <div class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200/80 rounded-xl">
                                        <div class="flex-1">
                                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Doughnut / Component</label>
                                            <select
                                                :name="`box_items[${index}][product_id]`"
                                                x-model="item.product_id"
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
                                        :value="old('box_size', 6)"
                                        placeholder="e.g. 6"
                                        hint="Customer must pick exactly this many items"
                                    />
                                </div>

                                <div class="pt-6">
                                    <x-admin.checkbox
                                        name="allow_duplicates"
                                        label="Allow Duplicate Flavors"
                                        :checked="(bool) old('allow_duplicates', false)"
                                    />
                                    <p class="text-[11px] text-slate-400 mt-1">If checked, customers can pick the same flavor multiple times.</p>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-2">Allowed Flavor Categories</label>
                                    <div class="flex flex-wrap gap-4">
                                        @foreach ($categories as $cat)
                                            @if ($cat->value !== 'boxes')
                                                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer">
                                                    <input
                                                        type="checkbox"
                                                        name="allowed_categories[]"
                                                        value="{{ $cat->value }}"
                                                        @checked(in_array($cat->value, (array) old('allowed_categories', ['classic', 'filled']), true))
                                                        class="rounded border-slate-300 text-rose-600 focus:ring-rose-500"
                                                    >
                                                    <span>{{ $cat->label() }}</span>
                                                </label>
                                            @endif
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
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Product Image File</label>
                        <input
                            type="file"
                            name="image_file"
                            accept="image/*"
                            class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100 cursor-pointer"
                        />
                        <p class="mt-1 text-[11px] text-slate-400">Supported formats: JPG, PNG, WEBP, SVG (max 4MB)</p>
                    </div>

                    <div>
                        <x-admin.input
                            name="image"
                            label="Or Existing Image Asset Path"
                            placeholder="images/products/traditional-glazed.svg"
                            hint="Leave empty to use default placeholder if no file is chosen"
                        />
                    </div>

                    <div class="md:col-span-2 pt-4 border-t border-slate-100 flex flex-wrap gap-6">
                        <x-admin.checkbox
                            name="is_active"
                            label="Active (Visible in Storefront & Menu)"
                            :checked="true"
                        />

                        <x-admin.checkbox
                            name="is_featured"
                            label="Featured Product (Showcase on Hero Carousel)"
                            :checked="false"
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
                    Create Product
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
