<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Builder: {{ $template->name }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/template-builder.js'])
</head>
<body class="h-full overflow-hidden bg-[#2b2b2b] text-slate-800 antialiased">
    <div
        id="template-builder-app"
        data-load-url="{{ route('admin.templates.builder.load', $template) }}"
        data-save-url="{{ route('admin.templates.builder.save', $template) }}"
        data-assets-url="{{ route('admin.templates.assets.index') }}"
        data-upload-url="{{ route('admin.templates.assets.upload') }}"
        data-csrf-token="{{ csrf_token() }}"
        class="h-screen flex flex-col"
    >
        <!-- Minimal Top Action Bar -->
        <header class="h-12 bg-slate-900 border-b border-slate-800 px-4 flex items-center justify-between gap-4 shrink-0 text-white">
            <div class="flex items-center gap-3 min-w-0">
                <a
                    href="{{ route('admin.templates.index') }}"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-200 bg-slate-800 hover:bg-slate-700 transition-colors shrink-0"
                >
                    &larr; Kembali
                </a>
                <div class="flex items-center gap-2 min-w-0">
                    <h1 class="text-sm font-bold text-white truncate">{{ $template->name }}</h1>
                    <span id="builder-version-badge" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-sky-500/20 text-sky-300 border border-sky-400/30 shrink-0">
                        v{{ $version?->version ?? 1 }}
                    </span>
                    <span class="hidden md:inline text-[11px] text-slate-400 shrink-0">
                        (Default Mobile: 360px / 390px)
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <span id="builder-save-status" class="text-xs font-medium text-slate-400">Siap</span>
                <a
                    href="{{ route('admin.templates.preview', $template) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-200 bg-slate-800 hover:bg-slate-700 transition-colors"
                >
                    Pratinjau
                </a>
                <button
                    id="builder-save-btn"
                    type="button"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-bold text-white bg-gradient-to-r from-[#00B7FF] to-[#FF8383] hover:opacity-95 shadow-sm transition-opacity disabled:opacity-50"
                >
                    Simpan Desain
                </button>
            </div>
        </header>

        <!-- Standard GrapesJS Editor Container -->
        <div class="flex-1 min-h-0 relative">
            <div id="gjs" class="h-full w-full"></div>
        </div>
    </div>
</body>
</html>
