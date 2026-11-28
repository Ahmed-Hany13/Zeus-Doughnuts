<div {{ $attributes->merge(['class' => 'bg-white border border-slate-200/90 rounded-xl p-4 shadow-xs space-y-3 text-slate-800 break-words']) }}>
    @if (isset($header))
        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
            {{ $header }}
        </div>
    @endif

    <div class="space-y-2 text-xs">
        {{ $slot }}
    </div>

    @if (isset($actions))
        <div class="pt-2.5 border-t border-slate-100 flex items-center gap-2">
            {{ $actions }}
        </div>
    @endif
</div>
