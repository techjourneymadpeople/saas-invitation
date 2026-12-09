@props([
    'headers' => [],
    'pagination' => null,
    'empty' => false,
    'emptyText' => 'Belum ada data tersedia.',
    'striped' => false,
])

<div class="w-full bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
    <div class="overflow-x-auto w-full">
        <table {{ $attributes->merge(['class' => 'w-full text-left border-collapse text-sm']) }}>
            @if (!empty($headers))
                <thead class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-100 dark:border-slate-800">
                    <tr>
                        @foreach ($headers as $header)
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                                {{ $header }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
            @endif

            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                @if ($empty)
                    <tr>
                        <td colspan="{{ count($headers) ?: 10 }}" class="py-12 text-center text-slate-400">
                            <x-empty-state :title="$emptyText" />
                        </td>
                    </tr>
                @else
                    {{ $slot }}
                @endif
            </tbody>
        </table>
    </div>

    @if ($pagination)
        <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40">
            {{ $pagination }}
        </div>
    @endif
</div>
