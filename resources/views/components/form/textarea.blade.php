@props([
    'label' => null,
    'name' => null,
    'value' => null,
    'placeholder' => null,
    'rows' => 4,
    'required' => false,
    'disabled' => false,
    'helper' => null,
    'error' => null,
    'maxlength' => null,
])

@php
    $id = $attributes->get('id') ?? ($name ?? 'textarea_'.uniqid());
    $hasError = $error || ($name && isset($errors) && $errors->has($name));
    $errorMessage = $error ?? ($name && isset($errors) ? $errors->first($name) : null);
    $rawContent = $name ? old($name, $value) : $value;
    $initialContent = is_array($rawContent) ? '' : ($rawContent ?? '');
@endphp

<div
    class="w-full space-y-1.5"
    x-data="{
        count: '{{ strlen($initialContent ?? '') }}',
        updateCount(e) {
            this.count = e.target.value.length;
        }
    }"
>
    <div class="flex items-center justify-between">
        @if ($label)
            <label for="{{ $id }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                {{ $label }}
                @if ($required)
                    <span class="text-[#FF8383] font-bold">*</span>
                @endif
            </label>
        @endif

        @if ($maxlength)
            <span class="text-[11px] text-slate-400">
                <span x-text="count"></span>/{{ $maxlength }}
            </span>
        @endif
    </div>

    <div class="relative rounded-xl shadow-xs">
        <textarea
            id="{{ $id }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            placeholder="{{ $placeholder }}"
            {{ $required ? 'required' : '' }}
            {{ $disabled ? 'disabled' : '' }}
            @if ($maxlength) maxlength="{{ $maxlength }}" @input="updateCount($event)" @endif
            {{ $attributes->merge([
                'class' => 'w-full rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm transition-all duration-150 p-3.5 border ' .
                    ($hasError
                        ? 'border-rose-500 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 '
                        : 'border-slate-200 dark:border-slate-700 hover:border-slate-300 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 ') .
                    'disabled:bg-slate-50 dark:disabled:bg-slate-800/50 disabled:cursor-not-allowed focus:outline-none resize-y'
            ]) }}
        >{{ $initialContent }}</textarea>
    </div>

    @if ($hasError)
        <p class="text-xs text-rose-500 flex items-center gap-1 font-medium mt-1">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
            </svg>
            <span>{{ $errorMessage }}</span>
        </p>
    @elseif ($helper)
        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $helper }}</p>
    @endif
</div>
