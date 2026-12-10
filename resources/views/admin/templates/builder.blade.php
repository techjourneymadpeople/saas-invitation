<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Builder: {{ $template->name }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/template-builder.js'])
</head>
<body class="h-full overflow-hidden bg-slate-100 text-slate-800 antialiased">
    <div
        id="template-builder-app"
        data-load-url="{{ route('admin.templates.builder.load', $template) }}"
        data-save-url="{{ route('admin.templates.builder.save', $template) }}"
        data-assets-url="{{ route('admin.templates.assets.index') }}"
        data-upload-url="{{ route('admin.templates.assets.upload') }}"
        data-csrf-token="{{ csrf_token() }}"
        class="h-screen flex flex-col"
    >
        <!-- Top Toolbar -->
        <header class="h-14 bg-white border-b border-slate-200 px-4 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <a
                    href="{{ route('admin.templates.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors shrink-0"
                >
                    &larr; Kembali
                </a>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h1 class="text-sm font-bold text-slate-900 truncate">{{ $template->name }}</h1>
                        <span id="builder-version-badge" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-sky-100 text-sky-700">
                            v{{ $version?->version ?? 1 }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Device Switcher (Mobile default) -->
            <div class="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl shrink-0">
                <button type="button" data-device-btn="MobileS" class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors">
                    360px
                </button>
                <button type="button" data-device-btn="Mobile" class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors">
                    390px
                </button>
                <button type="button" data-device-btn="Tablet" class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors">
                    Tablet
                </button>
                <button type="button" data-device-btn="Desktop" class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors">
                    Desktop
                </button>
            </div>

            <!-- Save & Preview Action -->
            <div class="flex items-center gap-2.5 shrink-0">
                <span id="builder-save-status" class="text-xs font-medium text-slate-500">Siap</span>
                <a
                    href="{{ route('admin.templates.preview', $template) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors"
                >
                    Pratinjau
                </a>
                <button
                    id="builder-save-btn"
                    type="button"
                    class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-[#00B7FF] to-[#FF8383] hover:opacity-95 shadow-sm transition-opacity disabled:opacity-50"
                >
                    Simpan Desain
                </button>
            </div>
        </header>

        <!-- Main Workspace -->
        <div class="flex-1 flex min-h-0">
            <!-- Left Panel: Blocks & Layers -->
            <aside class="w-64 bg-white border-r border-slate-200 flex flex-col shrink-0 min-h-0">
                <div class="grid grid-cols-2 border-b border-slate-200 text-xs font-semibold shrink-0">
                    <button type="button" data-left-tab="blocks" class="py-2.5 border-b-2 border-[#00B7FF] text-[#00B7FF]">
                        Blok
                    </button>
                    <button type="button" data-left-tab="layers" class="py-2.5 border-b-2 border-transparent text-slate-500">
                        Layer
                    </button>
                </div>
                <div id="gjs-blocks" class="flex-1 overflow-y-auto p-2"></div>
                <div id="gjs-layers" class="flex-1 overflow-y-auto p-2 hidden"></div>
            </aside>

            <!-- Center Canvas -->
            <main class="flex-1 bg-slate-200/80 min-w-0 min-h-0 overflow-hidden">
                <div id="gjs-canvas" class="h-full w-full"></div>
            </main>

            <!-- Right Panel: Styles & Traits -->
            <aside class="w-72 bg-white border-l border-slate-200 flex flex-col shrink-0 min-h-0">
                <div class="grid grid-cols-2 border-b border-slate-200 text-xs font-semibold shrink-0">
                    <button type="button" data-right-tab="styles" class="py-2.5 border-b-2 border-[#00B7FF] text-[#00B7FF]">
                        Gaya
                    </button>
                    <button type="button" data-right-tab="traits" class="py-2.5 border-b-2 border-transparent text-slate-500">
                        Properti
                    </button>
                </div>
                <div id="gjs-styles" class="flex-1 overflow-y-auto p-2"></div>
                <div id="gjs-traits" class="flex-1 overflow-y-auto p-2 hidden"></div>
            </aside>
        </div>
    </div>
</body>
</html>
