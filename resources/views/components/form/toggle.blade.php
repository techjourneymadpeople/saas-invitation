@props([
    'label' => null,
    'description' => null,
    'name' => null,
    'checked' => false,
    'value' => '1',
    'disabled' => false,
])

@php
    $id = $attributes->get('id') ?? ($name ?? 'toggle_'.uniqid());
    $isChecked = ($name ? old($name, $checked) : $checked) ? 'true' : 'false';
@endphp

<div
    x-data="{ on: {{ $isChecked }} }"
    class="flex items-start justify-between gap-4 py-1"
>
    @if ($label || $description)
        <div class="grow select-none">
            @if ($label)
                <label for="{{ $id }}" class="text-sm font-semibold text-slate-800 dark:text-slate-200 cursor-pointer">
                    {{ $label }}
                </label>
            @endif
            @if ($description)
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">
                    {{ $description }}
                </p>
            @endif
        </div>
    @endif

    <button
        type="button"
        id="{{ $id }}"
        @click="if (!{{ $disabled ? 'true' : 'false' }}) on = !on"
        :class="on ? 'bg-[#00B7FF]' : 'bg-slate-200 dark:bg-slate-700'"
        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[#00B7FF]/30 disabled:opacity-50 disabled:cursor-not-allowed"
        role="switch"
        :aria-checked="on.toString()"
        {{ $disabled ? 'disabled' : '' }}
    >
        <span
            aria-hidden="true"
            :class="on ? 'translate-x-5' : 'translate-x-0'"
            class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out"
        ></span>
    </button>

    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="on ? '{{ $value }}' : '0'">
    @endif
</div>
