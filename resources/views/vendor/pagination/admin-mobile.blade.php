@php
    $label = $itemLabel ?? 'items';
    $total = $paginator->total();
    $first = $paginator->firstItem() ?? 0;
    $last = $paginator->lastItem() ?? 0;
@endphp

<nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col gap-2.5">
    <p class="text-center text-xs text-slate-500">
        @if ($total > 0)
            Showing <span class="font-semibold text-slate-700">{{ $first }}-{{ $last }}</span> of
            <span class="font-semibold text-slate-700">{{ $total }}</span> {{ Str::plural($label, $total) }}
        @else
            Showing <span class="font-semibold text-slate-700">0</span> of
            <span class="font-semibold text-slate-700">0</span> {{ Str::plural($label, 0) }}
        @endif
    </p>

    <div class="flex items-center justify-between gap-2">
        @if ($paginator->onFirstPage())
            <span
                aria-disabled="true"
                aria-label="{{ __('pagination.previous') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 text-xs font-semibold text-slate-400 bg-slate-50 border border-slate-200 rounded-lg cursor-not-allowed select-none"
            >
                Previous
            </span>
        @else
            <a
                href="{{ $paginator->previousPageUrl() }}"
                rel="prev"
                class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:bg-slate-100 transition-colors"
            >
                Previous
            </a>
        @endif

        <span class="text-xs font-medium text-slate-500">
            Page <span class="font-semibold text-slate-700">{{ $paginator->currentPage() }}</span> of <span class="font-semibold text-slate-700">{{ $paginator->lastPage() }}</span>
        </span>

        @if ($paginator->hasMorePages())
            <a
                href="{{ $paginator->nextPageUrl() }}"
                rel="next"
                class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 active:bg-slate-100 transition-colors"
            >
                Next
            </a>
        @else
            <span
                aria-disabled="true"
                aria-label="{{ __('pagination.next') }}"
                class="inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 text-xs font-semibold text-slate-400 bg-slate-50 border border-slate-200 rounded-lg cursor-not-allowed select-none"
            >
                Next
            </span>
        @endif
    </div>
</nav>
