@props([
    'title',
    'description' => null,
    'breadcrumb' => null,
    'actions' => null,
])

<div {{ $attributes->merge(['class' => 'mb-6 sm:mb-8 space-y-2']) }}>
    <!-- Breadcrumbs -->
    @if ($breadcrumb && class_exists('\Diglactic\Breadcrumbs\Breadcrumbs'))
        <div class="text-xs text-slate-400">
            {{ Breadcrumbs::render($breadcrumb) }}
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-slate-100 tracking-tight flex items-center gap-2.5">
                <span class="w-2 h-6 bg-gradient-to-b from-[#00B7FF] to-[#FF8383] rounded-full inline-block"></span>
                <span>{{ $title }}</span>
            </h1>
            @if ($description)
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 pl-4.5">
                    {{ $description }}
                </p>
            @endif
        </div>

        @if ($actions || isset($slot) && trim($slot) !== '')
            <div class="flex items-center gap-2.5 shrink-0 pl-4.5 sm:pl-0">
                {{ $actions ?? $slot }}
            </div>
        @endif
    </div>
</div>
