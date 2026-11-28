@props([
    'type' => 'success', // success, error, warning, info
    'dismissible' => true,
])

@php
$types = [
    'success' => [
        'bg' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
        'icon' => 'check',
        'iconColor' => 'text-emerald-500',
    ],
    'error' => [
        'bg' => 'bg-rose-50 border-rose-200 text-rose-800',
        'icon' => 'alert-circle',
        'iconColor' => 'text-rose-500',
    ],
    'warning' => [
        'bg' => 'bg-amber-50 border-amber-200 text-amber-800',
        'icon' => 'alert-circle',
        'iconColor' => 'text-amber-500',
    ],
    'info' => [
        'bg' => 'bg-sky-50 border-sky-200 text-sky-800',
        'icon' => 'alert-circle',
        'iconColor' => 'text-sky-500',
    ],
];
$config = $types[$type] ?? $types['info'];
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    x-transition
    {{ $attributes->merge(['class' => "p-4 rounded-xl border flex items-start gap-3 {$config['bg']}"]) }}
>
    <div class="shrink-0 mt-0.5">
        <x-admin.icon :name="$config['icon']" class="w-5 h-5 {{ $config['iconColor'] }}" />
    </div>

    <div class="flex-1 text-sm font-medium">
        {{ $slot }}
    </div>

    @if ($dismissible)
        <button type="button" @click="show = false" class="shrink-0 text-slate-400 hover:text-slate-600 transition-colors">
            <x-admin.icon name="x" class="w-4 h-4" />
        </button>
    @endif
</div>
