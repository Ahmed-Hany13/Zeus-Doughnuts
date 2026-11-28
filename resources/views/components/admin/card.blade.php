@props([
    'title' => null,
    'pretitle' => null,
    'actions' => null,
    'footer' => null,
    'noPadding' => false,
])

<div {{ $attributes->merge(['class' => 'bg-white border border-slate-200/90 rounded-xl shadow-xs overflow-hidden']) }}>
    @if ($title || $pretitle || $actions)
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                @if ($pretitle)
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-0.5">{{ $pretitle }}</div>
                @endif
                @if ($title)
                    <h3 class="text-base font-semibold text-slate-800 tracking-tight">{{ $title }}</h3>
                @endif
            </div>
            @if ($actions)
                <div class="flex items-center gap-2">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif

    <div class="{{ $noPadding ? '' : 'p-5' }}">
        {{ $slot }}
    </div>

    @if ($footer)
        <div class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-100 text-xs text-slate-500">
            {{ $footer }}
        </div>
    @endif
</div>
