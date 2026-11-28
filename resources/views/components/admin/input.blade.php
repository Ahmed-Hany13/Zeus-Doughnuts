@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'placeholder' => null,
    'hint' => null,
    'disabled' => false,
])

<div>
    @if ($label)
        <label for="{{ $name }}" class="block text-xs font-semibold text-slate-700 mb-1.5">
            {{ $label }}
            @if ($required)
                <span class="text-rose-500">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $name }}"
            value="{{ old($name, $value) }}"
            {{ $required ? 'required' : '' }}
            {{ $disabled ? 'disabled' : '' }}
            placeholder="{{ $placeholder }}"
            {{ $attributes->merge(['class' => 'block w-full rounded-lg text-sm text-slate-800 shadow-xs transition-colors border ' . ($errors->has($name) ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500' : 'border-slate-300 focus:border-rose-500 focus:ring-rose-500') . ($disabled ? ' bg-slate-50 text-slate-500 cursor-not-allowed' : ' bg-white')]) }}
        />
    </div>

    @if ($hint && !$errors->has($name))
        <p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
    @enderror
</div>
