@props([
    'label' => null,
    'name' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => 'Pilih opsi...',
    'required' => false,
    'disabled' => false,
    'searchable' => false,
    'multiple' => false,
    'helper' => null,
    'error' => null,
])

@php
    $id = $attributes->get('id') ?? ($name ?? 'select_'.uniqid());
    $hasError = $error || ($name && isset($errors) && $errors->has($name));
    $errorMessage = $error ?? ($name && isset($errors) ? $errors->first($name) : null);
    $currentValue = $name ? old($name, $selected) : $selected;
@endphp

<div class="w-full space-y-1.5" x-data="{
    initTomSelect() {
        @if ($searchable || $multiple)
            if (window.TomSelect && !this.selectInstance) {
                this.selectInstance = new TomSelect($refs.selectEl, {
                    plugins: {{ $multiple ? "['remove_button']" : '[]' }},
                    placeholder: '{{ $placeholder }}',
                    maxOptions: 50,
                    create: false,
                });
            }
        @endif
    }
}" x-init="initTomSelect()">
    @if ($label)
        <label for="{{ $id }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
            {{ $label }}
            @if ($required)
                <span class="text-[#FF8383] font-bold">*</span>
            @endif
        </label>
    @endif

    <div class="relative rounded-xl shadow-xs">
        <select
            x-ref="selectEl"
            id="{{ $id }}"
            name="{{ $name }}{{ $multiple ? '[]' : '' }}"
            {{ $required ? 'required' : '' }}
            {{ $disabled ? 'disabled' : '' }}
            {{ $multiple ? 'multiple' : '' }}
            {{ $attributes->merge([
                'class' => 'w-full rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm transition-all duration-150 px-3.5 py-2.5 border ' .
                    ($hasError
                        ? 'border-rose-500 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 '
                        : 'border-slate-200 dark:border-slate-700 hover:border-slate-300 focus:border-[#00B7FF] focus:ring-2 focus:ring-[#00B7FF]/20 ') .
                    'disabled:bg-slate-50 dark:disabled:bg-slate-800/50 disabled:cursor-not-allowed focus:outline-none'
            ]) }}
        >
            @if ($placeholder && !$multiple)
                <option value="">{{ $placeholder }}</option>
            @endif

            @if (!empty($options))
                @foreach ($options as $key => $val)
                    @php
                        $isSelected = is_array($currentValue) 
                            ? in_array($key, $currentValue) 
                            : ($currentValue == $key);
                    @endphp
                    <option value="{{ $key }}" {{ $isSelected ? 'selected' : '' }}>
                        {{ $val }}
                    </option>
                @endforeach
            @else
                {{ $slot }}
            @endif
        </select>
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
