@props([
    'name',
    'label',
    'checked' => false,
    'value' => '1',
    'hint' => null,
])

<div class="relative flex items-start">
    <div class="flex h-6 items-center">
        <input
            type="checkbox"
            name="{{ $name }}"
            id="{{ $name }}"
            value="{{ $value }}"
            {{ old($name, $checked) ? 'checked' : '' }}
            {{ $attributes->merge(['class' => 'h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500']) }}
        />
    </div>
    <div class="ml-3 text-sm leading-6">
        <label for="{{ $name }}" class="font-medium text-slate-750 select-none cursor-pointer text-slate-700">
            {{ $label }}
        </label>
        @if ($hint)
            <p class="text-xs text-slate-400">{{ $hint }}</p>
        @endif
        @error($name)
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>
