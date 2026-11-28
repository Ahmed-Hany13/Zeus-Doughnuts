<x-admin-layout title="Reviews" pretitle="Customer Feedback">
    <x-slot:actions>
        <span class="text-xs text-slate-500 font-medium">
            Total {{ $reviews->total() }} customer {{ Str::plural('review', $reviews->total()) }}
        </span>
    </x-slot:actions>

    <!-- Filters Bar -->
    @php
        $activeReviewFilters = collect([$currentProduct, $currentRating, $currentStatus])->filter()->count();
    @endphp
    <x-admin.card noPadding="true">
        <!-- Mobile Collapsible Filters -->
        <form
            method="GET"
            action="{{ route('admin.reviews.index') }}"
            x-data="{ filtersOpen: {{ $activeReviewFilters > 0 ? 'true' : 'false' }} }"
            class="md:hidden p-3 space-y-3"
        >
            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search comment, reviewer..."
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
                    @if ($activeReviewFilters > 0)
                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-rose-600 text-white">
                            {{ $activeReviewFilters }}
                        </span>
                    @endif
                </button>
            </div>

            <div x-show="filtersOpen" x-cloak class="space-y-3 pt-1">
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Product</label>
                        <select name="product_id" class="w-full min-h-[44px] py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                            <option value="">All Products</option>
                            @foreach ($products as $prod)
                                <option value="{{ $prod->id }}" {{ $currentProduct == $prod->id ? 'selected' : '' }}>
                                    {{ $prod->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Rating</label>
                        <select name="rating" class="w-full min-h-[44px] py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                            <option value="">All Ratings</option>
                            @foreach ([5, 4, 3, 2, 1] as $r)
                                <option value="{{ $r }}" {{ $currentRating == $r ? 'selected' : '' }}>
                                    {{ $r }} {{ Str::plural('Star', $r) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Status</label>
                        <select name="status" class="w-full min-h-[44px] py-2 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                            <option value="">All</option>
                            <option value="approved" {{ $currentStatus === 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="pending" {{ $currentStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="w-full admin-btn-primary min-h-[44px] justify-center text-xs">
                    Filter
                </button>

                @if ($search || $activeReviewFilters > 0)
                    <a href="{{ route('admin.reviews.index') }}" class="block text-center text-xs font-semibold text-slate-500 hover:text-rose-600 py-2">
                        Clear
                    </a>
                @endif
            </div>
        </form>

        <!-- Desktop & Tablet Filter Form -->
        <form method="GET" action="{{ route('admin.reviews.index') }}" class="hidden md:grid p-4 grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search -->
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Search</label>
                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search review comment, reviewer, product..."
                        class="w-full pl-9 pr-3 py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800"
                    />
                    <x-admin.icon name="search" class="w-4 h-4 text-slate-400 absolute left-2.5 top-2" />
                </div>
            </div>

            <!-- Product Filter -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Product</label>
                <select name="product_id" class="w-full py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                    <option value="">All Products</option>
                    @foreach ($products as $prod)
                        <option value="{{ $prod->id }}" {{ $currentProduct == $prod->id ? 'selected' : '' }}>
                            {{ $prod->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Rating Filter -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Rating</label>
                <select name="rating" class="w-full py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                    <option value="">All Ratings</option>
                    @foreach ([5, 4, 3, 2, 1] as $r)
                        <option value="{{ $r }}" {{ $currentRating == $r ? 'selected' : '' }}>
                            {{ $r }} {{ Str::plural('Star', $r) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Status Filter & Actions -->
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Status</label>
                    <select name="status" class="w-full py-1.5 text-xs rounded-lg border-slate-300 focus:border-rose-500 focus:ring-rose-500 text-slate-800">
                        <option value="">All</option>
                        <option value="approved" {{ $currentStatus === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="pending" {{ $currentStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </div>
                <button type="submit" class="admin-btn-primary py-1.5 px-3 text-xs shrink-0">
                    Filter
                </button>
                @if ($search || $currentProduct || $currentRating || $currentStatus)
                    <a href="{{ route('admin.reviews.index') }}" class="admin-btn-secondary py-1.5 px-2 text-xs shrink-0" title="Reset filters">
                        <x-admin.icon name="refresh" class="w-3.5 h-3.5" />
                    </a>
                @endif
            </div>
        </form>
    </x-admin.card>

    <!-- Reviews Table -->
    <x-admin.card noPadding="true">
        <div class="hidden md:block">
            <x-admin.table :headers="['Product', 'Customer', 'Rating', 'Comment', 'Status', ['label' => 'Date', 'class' => 'hidden lg:table-cell'], 'Actions']">
                @forelse ($reviews as $rev)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2.5">
                                <img
                                    src="{{ asset($rev->product->image) }}"
                                    alt="{{ $rev->product->name }}"
                                    class="w-9 h-9 object-contain rounded-lg bg-slate-50 border border-slate-100 p-0.5 shrink-0"
                                >
                                <span class="font-bold text-slate-900 text-xs">
                                    {{ $rev->product->name }}
                                </span>
                            </div>
                        </td>
                        <td>
                            <div class="font-semibold text-slate-800 text-xs">{{ $rev->user->name ?? 'User #' . $rev->user_id }}</div>
                            <div class="text-[11px] text-slate-400">{{ $rev->user->email ?? '' }}</div>
                        </td>
                        <td>
                            <div class="flex items-center text-amber-500 gap-0.5">
                                @for ($i = 1; $i <= 5; $i++)
                                    <x-admin.icon
                                        name="star"
                                        class="w-3.5 h-3.5 {{ $i <= $rev->rating ? 'fill-amber-400 text-amber-400' : 'text-slate-200' }}"
                                    />
                                @endfor
                                <span class="ml-1 text-xs font-bold text-slate-700">({{ $rev->rating }})</span>
                            </div>
                        </td>
                        <td class="max-w-xs">
                            <p class="text-xs text-slate-600 line-clamp-2">
                                {{ $rev->comment ?? 'No written comment' }}
                            </p>
                        </td>
                        <td>
                            <x-admin.badge :color="$rev->is_approved ? 'success' : 'amber'" dot="true">
                                {{ $rev->is_approved ? 'Approved' : 'Pending' }}
                            </x-admin.badge>
                        </td>
                        <td class="hidden lg:table-cell text-xs text-slate-400">
                            {{ $rev->created_at->format('M j, Y') }}
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <!-- Toggle Approval Form -->
                                <form method="POST" action="{{ route('admin.reviews.toggle-approval', $rev) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="px-2.5 py-1 text-xs font-semibold rounded-md border transition-colors {{ $rev->is_approved ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}"
                                    >
                                        {{ $rev->is_approved ? 'Unapprove' : 'Approve' }}
                                    </button>
                                </form>

                                <!-- Delete Form -->
                                <form
                                    method="POST"
                                    action="{{ route('admin.reviews.destroy', $rev) }}"
                                    onsubmit="return confirm('Are you sure you want to permanently delete this review?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors"
                                        title="Delete review"
                                    >
                                        <x-admin.icon name="trash" class="w-4 h-4" />
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-slate-400 text-sm">
                            No reviews matching your criteria were found.
                        </td>
                    </tr>
                @endforelse
            </x-admin.table>
        </div>

        <!-- Mobile Card List -->
        <div class="md:hidden p-3 flex flex-col gap-3">
            @forelse ($reviews as $rev)
                <x-admin.mobile-card>
                    <x-slot:header>
                        <div class="flex items-center gap-2 min-w-0">
                            <img
                                src="{{ asset($rev->product->image) }}"
                                alt="{{ $rev->product->name }}"
                                class="w-8 h-8 object-contain rounded-md bg-slate-50 border border-slate-100 p-0.5 shrink-0"
                            >
                            <span class="font-bold text-slate-900 text-xs truncate">
                                {{ $rev->product->name }}
                            </span>
                        </div>
                        <x-admin.badge :color="$rev->is_approved ? 'success' : 'amber'" dot="true">
                            {{ $rev->is_approved ? 'Approved' : 'Pending' }}
                        </x-admin.badge>
                    </x-slot:header>

                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-800 text-xs truncate">{{ $rev->user->name ?? 'User #' . $rev->user_id }}</div>
                            <div class="text-[11px] text-slate-400 truncate">{{ $rev->user->email ?? '' }}</div>
                        </div>
                        <div class="flex items-center text-amber-500 gap-0.5 shrink-0">
                            @for ($i = 1; $i <= 5; $i++)
                                <x-admin.icon
                                    name="star"
                                    class="w-3.5 h-3.5 {{ $i <= $rev->rating ? 'fill-amber-400 text-amber-400' : 'text-slate-200' }}"
                                />
                            @endfor
                            <span class="ml-1 text-xs font-bold text-slate-700">({{ $rev->rating }})</span>
                        </div>
                    </div>

                    @if ($rev->comment)
                        <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100 text-xs text-slate-600 line-clamp-3">
                            {{ $rev->comment }}
                        </div>
                    @endif

                    <div class="text-[11px] text-slate-400">
                        {{ $rev->created_at->format('M j, Y') }}
                    </div>

                    <x-slot:actions>
                        <!-- Toggle Approval Form -->
                        <form method="POST" action="{{ route('admin.reviews.toggle-approval', $rev) }}" class="flex-1">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="w-full min-h-[44px] justify-center px-3 py-2 text-xs font-semibold rounded-lg border transition-colors {{ $rev->is_approved ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}"
                            >
                                {{ $rev->is_approved ? 'Unapprove' : 'Approve' }}
                            </button>
                        </form>

                        <!-- Delete Form -->
                        <form
                            method="POST"
                            action="{{ route('admin.reviews.destroy', $rev) }}"
                            onsubmit="return confirm('Are you sure you want to permanently delete this review?');"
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
                    </x-slot:actions>
                </x-admin.mobile-card>
            @empty
                <div class="py-10 text-center text-slate-400 text-sm">
                    No reviews matching your criteria were found.
                </div>
            @endforelse
        </div>

        <!-- Mobile Pagination Footer -->
        <div class="md:hidden p-3 border-t border-slate-100">
            {{ $reviews->links('vendor.pagination.admin-mobile', ['itemLabel' => 'review']) }}
        </div>

        @if ($reviews->hasPages())
            <div class="hidden md:block p-4 border-t border-slate-100">
                {{ $reviews->links() }}
            </div>
        @endif
    </x-admin.card>
</x-admin-layout>
