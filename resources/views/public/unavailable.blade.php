<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased flex items-center justify-center px-4 py-10">
    <main class="w-full max-w-[390px] bg-white rounded-3xl shadow-sm border border-slate-200 p-7 text-center space-y-5">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl {{ $reason === 'expired' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600' }}">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                @if ($reason === 'expired')
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                @else
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                @endif
            </svg>
        </div>

        <div class="space-y-2">
            @if (! empty($eventName))
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $eventName }}</p>
            @endif
            <h1 class="text-xl font-bold text-slate-900">{{ $title }}</h1>
            <p class="text-sm leading-relaxed text-slate-600">{{ $message }}</p>
        </div>

        <div class="pt-3 border-t border-slate-100">
            <a
                href="{{ route('home') }}"
                class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-slate-800 transition"
            >
                Kembali ke Beranda
            </a>
        </div>
    </main>
</body>
</html>
