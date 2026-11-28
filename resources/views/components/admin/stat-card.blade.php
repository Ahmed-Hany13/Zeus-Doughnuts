@props([
    'title',
    'value',
    'pretitle' => null,
    'icon' => null,
    'trend' => null,
    'trendType' => 'up', // up, down, neutral
    'subtitle' => null,
    'color' => 'rose', // rose, emerald, amber, sky, violet
])

@php
$bgColors = [
    'rose' => 'bg-rose-50 text-rose-600',
    'emerald' => 'bg-emerald-50 text-emerald-600',
    'amber' => 'bg-amber-50 text-amber-600',
    'sky' => 'bg-sky-50 text-sky-600',
    'violet' => 'bg-violet-50 text-violet-600',
    'slate' => 'bg-slate-100 text-slate-600',
];

$iconBg = $bgColors[$color] ?? $bgColors['rose'];
@endphp

<div {{ $attributes->merge(['class' => 'bg-white border border-slate-200/90 rounded-xl p-3.5 md:p-5 shadow-xs flex items-center justify-between gap-2.5 md:gap-4']) }}>
    <div class="flex-1 min-w-0">
        @if ($pretitle)
            <p class="text-[10px] md:text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-0.5 md:mb-1 truncate">{{ $pretitle }}</p>
        @endif
        <h4 class="text-xs font-medium text-slate-500 truncate">{{ $title }}</h4>
        <div class="text-xl md:text-2xl font-bold text-slate-800 tracking-tight mt-0.5 md:mt-1 truncate">{{ $value }}</div>

        @if ($trend || $subtitle)
            <div class="flex items-center gap-1.5 mt-1.5 md:mt-2 text-[11px] md:text-xs">
                @if ($trend)
                    <span class="inline-flex items-center font-medium {{ $trendType === 'up' ? 'text-emerald-600' : ($trendType === 'down' ? 'text-rose-600' : 'text-slate-500') }}">
                        @if ($trendType === 'up')
                            <x-admin.icon name="arrow-up-right" class="w-3.5 h-3.5 mr-0.5" />
                        @elseif ($trendType === 'down')
                            <x-admin.icon name="arrow-down-right" class="w-3.5 h-3.5 mr-0.5" />
                        @endif
                        {{ $trend }}
                    </span>
                @endif
                @if ($subtitle)
                    <span class="text-slate-400 truncate">{{ $subtitle }}</span>
                @endif
            </div>
        @endif
    </div>

    @if ($icon)
        <div class="w-9 h-9 md:w-12 md:h-12 rounded-xl {{ $iconBg }} flex items-center justify-center shrink-0">
            <x-admin.icon :name="$icon" class="w-4 h-4 md:w-6 md:h-6" />
        </div>
    @endif
</div>
