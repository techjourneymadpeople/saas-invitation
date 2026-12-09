@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'required' => false,
    'disabled' => false,
    'helper' => null,
    'icon' => null,
    'error' => null,
    'togglePassword' => true,
])

@php
    $id = $attributes->get('id') ?? ($name ?? 'input_'.uniqid());
    $hasError = $error || ($name && isset($errors) && $errors->has($name));
    $errorMessage = $error ?? ($name && isset($errors) ? $errors->first($name) : null);
    $isPassword = ($type === 'password');
    $canToggle = $isPassword && $togglePassword;
    $rawVal = $name ? old($name, $value) : $value;
    $inputValue = is_array($rawVal) ? '' : ($rawVal ?? '');
@endphp

<div class="w-full space-y-1.5" @if($canToggle) x-data="{ showPassword: false }" @endif>
    @if ($label)
        <label for="{{ $id }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
            {{ $label }}
            @if ($required)
                <span class="text-[#FF8383] font-bold">*</span>
            @endif
        </label>
    @endif

    <div class="relative rounded-xl shadow-xs">
        @if ($icon)
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                {!! $icon !!}
            </div>
        @endif

        <input
            id="{{ $id }}"
            name="{{ $name }}"
            @if ($canToggle)
                :type="showPassword ? 'text' : 'password'"
            @endif
            type="{{ $type }}"
            value="{{ $inputValue }}"
            placeholder="{{ $placeholder }}"
            {{ $required ? 'required' : '' }}
            {{ $disabled ? 'disabled' : '' }}
            {{ $attributes->merge([
                'class' => 'w-full rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm transition-all duration-150 ' .
                    ($icon ? 'pl-10 ' : 'pl-3.5 ') .
                    ($canToggle ? 'pr-10 ' : 'pr-3.5 ') .
                    'py-2.5 border ' .
                    ($hasError
                        ? 'border-rose-500 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 '
                        : 'border-slate-200 dark:border-slate-700 hover:border-slate-300 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 ') .
                    'disabled:bg-slate-50 dark:disabled:bg-slate-800/50 disabled:cursor-not-allowed focus:outline-none'
            ]) }}
        />

        @if ($canToggle)
            <button
                type="button"
                @click="showPassword = !showPassword"
                tabindex="-1"
                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-[#00B7FF] dark:hover:text-[#00B7FF] transition-colors focus:outline-none cursor-pointer"
                :title="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            >
                <!-- Eye open (when hidden, click to show) -->
                <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <!-- Eye slashed (when shown, click to hide) -->
                <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                </svg>
            </button>
        @endif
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
