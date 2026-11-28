@props([
    'color' => 'slate',
    'dot' => false,
    'size' => 'md',
])

@php
$colorClasses = [
    'slate' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    'warning' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
    'danger' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
    'info' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
    'primary' => 'bg-rose-100 text-rose-800 ring-rose-500/30',
    'purple' => 'bg-purple-50 text-purple-700 ring-purple-600/20',
    'gray' => 'bg-gray-100 text-gray-700 ring-gray-500/20',
];

$dotClasses = [
    'slate' => 'bg-slate-400',
    'success' => 'bg-emerald-500',
    'warning' => 'bg-amber-500',
    'danger' => 'bg-rose-500',
    'info' => 'bg-sky-500',
    'primary' => 'bg-rose-600',
    'purple' => 'bg-purple-500',
    'gray' => 'bg-gray-400',
];

$sizeClasses = [
    'sm' => 'text-[11px] px-2 py-0.5',
    'md' => 'text-xs px-2.5 py-1',
    'lg' => 'text-sm px-3 py-1.5',
];

$colorClass = $colorClasses[$color] ?? $colorClasses['slate'];
$dotClass = $dotClasses[$color] ?? $dotClasses['slate'];
$sizeClass = $sizeClasses[$size] ?? $sizeClasses['md'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 font-medium rounded-full ring-1 ring-inset {$colorClass} {$sizeClass}"]) }}>
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
    @endif
    {{ $slot }}
</span>
