<x-admin-layout title="Products" pretitle="Catalog Management">
    @if (auth()->user()?->isAdmin())
        <x-slot:actions>
            <a href="{{ route('admin.products.create') }}" class="admin-btn-primary text-xs">
                <x-admin.icon name="plus" class="w-4 h-4" />
                <span>Add New Product</span>
            </a>
        </x-slot:actions>
    @endif

    <!-- Filters Bar -->
    @php
        $activeProductFilters = collect([$currentCategory, $currentStatus])->filter()->count();
    @endphp
    <x-admin.card noPadding="true">
        <!-- Mobile Collapsible Filters -->
        <form
            method="GET"
            action="{{ route('admin.products.index') }}"
            x-data="{ filtersOpen: {{ $activeProductFilters > 0 ? 'true' : 'false' }} }"
            class="md:hidden p-3 space-y-3"
        >
            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search product name, slug..."
                        class="w-full min-h-[44px] pl-9 pr-3 py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                    />
                    <x-admin.icon name="search" class="w-4 h-4 text-slate-400 absolute left-2.5 top-3.5" />
                </div>
                <button
                    type="button"
                    @click="filtersOpen = !filtersOpen"
                    class="admin-btn-secondary min-h-[44px] px-3 text-xs shrink-0 gap-1.5"
                >
                    <span>Filters</span>
                    @if ($activeProductFilters > 0)
                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-rose-600 text-white">
                            {{ $activeProductFilters }}
                        </span>
                    @endif
                </button>
            </div>

            <div x-show="filtersOpen" x-cloak class="space-y-3 pt-1">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Category</label>
                        <select name="category" class="w-full min-h-[44px] py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                            <option value="">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" {{ $currentCategory === $cat ? 'selected' : '' }}>
                                    {{ \App\Support\ProductCategories::label($cat) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Status</label>
                        <select name="status" class="w-full min-h-[44px] py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                            <option value="">All Statuses</option>
                            <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="w-full admin-btn-primary min-h-[44px] justify-center text-xs">
                    Filter
                </button>

                @if ($search || $activeProductFilters > 0)
                    <a href="{{ route('admin.products.index') }}" class="block text-center text-xs font-semibold text-slate-500 hover:text-rose-600 py-2">
                        Clear
                    </a>
                @endif
            </div>
        </form>

        <!-- Desktop & Tablet Filter Form -->
        <form method="GET" action="{{ route('admin.products.index') }}" class="hidden md:grid p-4 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <!-- Search -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Search</label>
                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search product name, slug..."
                        class="w-full pl-9 pr-3 py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                    />
                    <x-admin.icon name="search" class="w-4 h-4 text-slate-400 absolute left-2.5 top-2" />
                </div>
            </div>

            <!-- Category Filter -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Category</label>
                <select name="category" class="w-full py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" {{ $currentCategory === $cat ? 'selected' : '' }}>
                            {{ \App\Support\ProductCategories::label($cat) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Status Filter -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                    <option value="">All Statuses</option>
                    <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <!-- Action buttons -->
            <div class="flex items-end gap-2">
                <button type="submit" class="admin-btn-primary py-1.5 px-4 text-xs">
                    Filter
                </button>
                @if ($search || $currentCategory || $currentStatus)
                    <a href="{{ route('admin.products.index') }}" class="admin-btn-secondary py-1.5 px-2.5 text-xs" title="Reset filters">
                        <x-admin.icon name="refresh" class="w-3.5 h-3.5" />
                    </a>
                @endif
            </div>
        </form>
    </x-admin.card>

    <!-- Products Table -->
    <x-admin.card noPadding="true">
        <div class="hidden md:block">
            <x-admin.table :headers="['Product', 'Category', 'Price', 'Stock', 'Status', ['label' => 'Featured', 'class' => 'hidden lg:table-cell'], 'Actions']">
                @forelse ($products as $prod)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <img
                                    src="{{ asset($prod->image) }}"
                                    alt="{{ $prod->name }}"
                                    class="w-12 h-12 object-contain rounded-xl bg-slate-50 border border-slate-100 p-1 shrink-0"
                                >
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 truncate">{{ $prod->name }}</div>
                                    <div class="text-xs text-slate-400 font-mono">{{ $prod->slug }}</div>
                                    @if ($prod->isBox())
                                        <div class="mt-0.5 text-[11px] text-amber-700 font-medium">
                                            Recipe:
                                            @foreach ($prod->items as $comp)
                                                {{ $comp->pivot->quantity }}x {{ $comp->name }}{{ !$loop->last ? ', ' : '' }}
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            @php
                                $catColors = [
                                    'classic' => 'amber',
                                    'filled' => 'rose',
                                    'cookies' => 'purple',
                                    'boxes' => 'sky',
                                ];
                                $catColor = $catColors[$prod->category] ?? 'slate';
                            @endphp
                            <x-admin.badge :color="$catColor">
                                {{ \App\Support\ProductCategories::label($prod->category) }}
                            </x-admin.badge>
                        </td>
                        <td class="font-bold text-slate-900">
                            {{ format_currency($prod->price) }}
                        </td>
                        <td>
                            @if ($prod->isBox())
                                <div class="text-xs font-semibold text-slate-700">
                                    Derived: <span class="text-rose-600 font-bold">{{ $prod->availableQuantity() }}</span>
                                </div>
                                <div class="text-[10px] text-slate-400">Based on component stock</div>
                            @elseif (is_null($prod->stock))
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-600">
                                    Unlimited
                                </span>
                            @elseif ($prod->stock == 0)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-red-100 text-red-700">
                                    Out of Stock
                                </span>
                            @elseif ($prod->stock <= 1)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-amber-100 text-amber-800">
                                    {{ $prod->stock }} left (Low)
                                </span>
                            @else
                                <span class="text-xs font-semibold text-slate-800">{{ $prod->stock }} units</span>
                            @endif
                        </td>
                        <td>
                            <x-admin.badge :color="$prod->is_active ? 'success' : 'slate'" dot="true">
                                {{ $prod->is_active ? 'Active' : 'Inactive' }}
                            </x-admin.badge>
                        </td>
                        <td class="hidden lg:table-cell">
                            @if ($prod->is_featured)
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-amber-600">
                                    <x-admin.icon name="star" class="w-3.5 h-3.5 fill-amber-500 text-amber-500" />
                                    Yes
                                </span>
                            @else
                                <span class="text-xs text-slate-300">No</span>
                            @endif
                        </td>
                        <td>
                            @if (auth()->user()?->isAdmin())
                                <div class="flex items-center gap-2">
                                    <a
                                        href="{{ route('admin.products.edit', $prod) }}"
                                        class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors"
                                        title="Edit product"
                                    >
                                        <x-admin.icon name="edit" class="w-4 h-4" />
                                    </a>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.products.destroy', $prod) }}"
                                        onsubmit="return confirm('Delete or deactivate product \'{{ addslashes($prod->name) }}\'? (If it has order history, it will be deactivated instead)');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors"
                                            title="Delete product"
                                        >
                                            <x-admin.icon name="trash" class="w-4 h-4" />
                                        </button>
                                    </form>
                                </div>
                            @else
                                <form method="POST" action="{{ route('admin.products.cashier-update', $prod) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    @if (! $prod->isBox())
                                        <input
                                            type="number"
                                            name="stock"
                                            value="{{ $prod->stock }}"
                                            min="0"
                                            max="10000"
                                            placeholder="∞"
                                            aria-label="Stock for {{ $prod->name }}"
                                            class="w-20 py-1 px-2 text-xs rounded-md border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                                        />
                                    @endif
                                    <select
                                        name="is_active"
                                        aria-label="Availability for {{ $prod->name }}"
                                        class="py-1 px-2 text-xs rounded-md border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                                    >
                                        <option value="1" @selected($prod->is_active)>Active</option>
                                        <option value="0" @selected(! $prod->is_active)>Inactive</option>
                                    </select>
                                    <button type="submit" class="admin-btn-primary py-1 px-2.5 text-xs">
                                        Save
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-slate-400 text-sm">
                            No products found matching your search.
                        </td>
                    </tr>
                @endforelse
            </x-admin.table>
        </div>

        <!-- Mobile Card List -->
        <div class="md:hidden p-3 flex flex-col gap-3">
            @forelse ($products as $prod)
                @php
                    $catColors = [
                        'classic' => 'amber',
                        'filled' => 'rose',
                        'cookies' => 'purple',
                        'boxes' => 'sky',
                    ];
                    $catColor = $catColors[$prod->category] ?? 'slate';
                @endphp
                <x-admin.mobile-card>
                    <x-slot:header>
                        <div class="flex items-center gap-3 min-w-0">
                            <img
                                src="{{ asset($prod->image) }}"
                                alt="{{ $prod->name }}"
                                class="w-12 h-12 object-contain rounded-xl bg-slate-50 border border-slate-100 p-1 shrink-0"
                            >
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 break-words">{{ $prod->name }}</div>
                                <div class="mt-1">
                                    <x-admin.badge :color="$catColor">
                                        {{ \App\Support\ProductCategories::label($prod->category) }}
                                    </x-admin.badge>
                                </div>
                            </div>
                        </div>
                        <x-admin.badge :color="$prod->is_active ? 'success' : 'slate'" dot="true">
                            {{ $prod->is_active ? 'Active' : 'Inactive' }}
                        </x-admin.badge>
                    </x-slot:header>

                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-sm text-slate-900">{{ format_currency($prod->price) }}</span>
                        <div>
                            @if ($prod->isBox())
                                <span class="font-semibold text-slate-700">Derived: <span class="text-rose-600 font-bold">{{ $prod->availableQuantity() }}</span></span>
                            @elseif (is_null($prod->stock))
                                <span class="px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-600">Unlimited</span>
                            @elseif ($prod->stock == 0)
                                <span class="px-2 py-0.5 rounded text-xs font-bold bg-red-100 text-red-700">Out of Stock</span>
                            @elseif ($prod->stock <= 5)
                                <span class="px-2 py-0.5 rounded text-xs font-bold bg-amber-100 text-amber-800">{{ $prod->stock }} left</span>
                            @else
                                <span class="font-semibold text-slate-800">{{ $prod->stock }} units</span>
                            @endif
                        </div>
                    </div>

                    <x-slot:actions>
                        @if (auth()->user()?->isAdmin())
                            <a
                                href="{{ route('admin.products.edit', $prod) }}"
                                class="admin-btn-secondary flex-1 justify-center min-h-[44px] text-xs"
                            >
                                <x-admin.icon name="edit" class="w-4 h-4" />
                                <span>Edit</span>
                            </a>

                            <form
                                method="POST"
                                action="{{ route('admin.products.destroy', $prod) }}"
                                onsubmit="return confirm('Delete or deactivate product \'{{ addslashes($prod->name) }}\'? (If it has order history, it will be deactivated instead)');"
                                class="flex-1"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-full min-h-[44px] inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg border border-rose-200 transition-colors"
                                >
                                    <x-admin.icon name="trash" class="w-4 h-4" />
                                    <span>Delete</span>
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.products.cashier-update', $prod) }}" class="flex w-full items-center gap-2">
                                @csrf
                                @method('PATCH')
                                @if (! $prod->isBox())
                                    <input
                                        type="number"
                                        name="stock"
                                        value="{{ $prod->stock }}"
                                        min="0"
                                        max="10000"
                                        placeholder="∞"
                                        aria-label="Stock for {{ $prod->name }}"
                                        class="w-20 min-h-[44px] py-1 px-2 text-xs rounded-md border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                                    />
                                @endif
                                <select
                                    name="is_active"
                                    aria-label="Availability for {{ $prod->name }}"
                                    class="flex-1 min-h-[44px] py-1 px-2 text-xs rounded-md border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                                >
                                    <option value="1" @selected($prod->is_active)>Active</option>
                                    <option value="0" @selected(! $prod->is_active)>Inactive</option>
                                </select>
                                <button type="submit" class="admin-btn-primary min-h-[44px] px-3 text-xs">
                                    Save
                                </button>
                            </form>
                        @endif
                    </x-slot:actions>
                </x-admin.mobile-card>
            @empty
                <div class="py-10 text-center text-slate-400 text-sm">
                    No products found matching your search.
                </div>
            @endforelse
        </div>

        <!-- Mobile Pagination Footer -->
        <div class="md:hidden p-3 border-t border-slate-100">
            {{ $products->links('vendor.pagination.admin-mobile', ['itemLabel' => 'product']) }}
        </div>

        @if ($products->hasPages())
            <div class="hidden md:block p-4 border-t border-slate-100">
                {{ $products->links() }}
            </div>
        @endif
    </x-admin.card>
</x-admin-layout>
