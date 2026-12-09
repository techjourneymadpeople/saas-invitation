<x-layouts.admin title="Laporan Visitor - Google Analytics">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">
                    <span>Menu Utama</span>
                    <span>/</span>
                    <span class="text-[#00B7FF]">Laporan Visitor</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-800 tracking-tight flex items-center gap-2">
                    <span>Laporan Analitik Pengunjung</span>
                    @if(!$stats['is_configured'])
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-600 border border-amber-200">
                            Mode Pratinjau / Demo
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600 border border-emerald-200">
                            Terhubung (GA4)
                        </span>
                    @endif
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    Statistik lalu lintas pengunjung situs dari Google Analytics 4. Pembaruan terakhir: <span class="font-medium text-slate-700">{{ $stats['last_updated'] }}</span>
                </p>
            </div>

            <!-- Header Actions: Time Filter & Refresh -->
            <div class="flex items-center gap-2 self-start sm:self-auto">
                <div class="inline-flex p-1 bg-slate-100 rounded-xl border border-slate-200/80">
                    <a href="{{ route('admin.visitors.index', ['days' => 7]) }}"
                       class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all {{ $currentDays == 7 ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                        7 Hari
                    </a>
                    <a href="{{ route('admin.visitors.index', ['days' => 30]) }}"
                       class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all {{ $currentDays == 30 ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                        30 Hari
                    </a>
                    <a href="{{ route('admin.visitors.index', ['days' => 90]) }}"
                       class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all {{ $currentDays == 90 ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                        90 Hari
                    </a>
                </div>

                <form method="POST" action="{{ route('admin.visitors.refresh') }}">
                    @csrf
                    <input type="hidden" name="days" value="{{ $currentDays }}">
                    <button type="submit" title="Segarkan data dari Google Analytics"
                            class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-600 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl shadow-xs transition-all cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Segarkan</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Google Analytics Setup Guide Card (Shown when .env key is missing) -->
        @if(!$stats['is_configured'])
            <div class="relative overflow-hidden bg-linear-to-br from-white via-sky-50/40 to-amber-50/30 rounded-2xl p-6 border border-sky-100/80 shadow-xs">
                <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
                    <div class="space-y-2 max-w-3xl">
                        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-sky-100/80 text-[#0096D6] text-xs font-bold">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Informasi Integrasi Google Analytics 4
                        </div>
                        <h2 class="text-lg font-bold text-slate-800">
                            Kredensial Google Analytics API Belum Dikonfigurasi di File .env
                        </h2>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Data yang ditampilkan di bawah saat ini merupakan <strong>data simulasi/pratinjau</strong>. Untuk menampilkan data riil pengunjung situs Anda secara langsung dari Google Analytics 4, silakan ikuti petunjuk konfigurasi berikut:
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-2 text-xs">
                            <div class="bg-white/80 p-3 rounded-xl border border-slate-200/60 shadow-2xs">
                                <span class="font-bold text-slate-700 block mb-1">1. Dapatkan Property ID</span>
                                <p class="text-slate-500">Buka <i>Google Analytics Admin &rarr; Property Settings</i> dan salin nomor <strong>Property ID</strong> (contoh: <code>123456789</code>).</p>
                            </div>
                            <div class="bg-white/80 p-3 rounded-xl border border-slate-200/60 shadow-2xs">
                                <span class="font-bold text-slate-700 block mb-1">2. Buat Service Account</span>
                                <p class="text-slate-500">Di <i>Google Cloud Console</i>, aktifkan <strong>Google Analytics Data API</strong> dan download file JSON Service Account.</p>
                            </div>
                            <div class="bg-white/80 p-3 rounded-xl border border-slate-200/60 shadow-2xs">
                                <span class="font-bold text-slate-700 block mb-1">3. Tambahkan Email ke GA4</span>
                                <p class="text-slate-500">Beri hak akses <i>Viewer</i> ke email Service Account (<code>*@*.iam.gserviceaccount.com</code>) pada GA4 Property Anda.</p>
                            </div>
                        </div>
                    </div>

                    <div class="w-full lg:w-80 bg-slate-900 rounded-xl p-4 text-white text-xs font-mono shrink-0 shadow-md">
                        <div class="flex items-center justify-between text-slate-400 mb-2 pb-1 border-b border-slate-800">
                            <span>Tambahkan ke file .env:</span>
                            <span class="text-[10px] bg-slate-800 px-1.5 py-0.5 rounded text-sky-400">CONFIG</span>
                        </div>
                        <div class="space-y-1.5 text-sky-300">
                            <div><span class="text-slate-400">GOOGLE_ANALYTICS_PROPERTY_ID=</span>123456789</div>
                            <div><span class="text-slate-400">GOOGLE_ANALYTICS_CREDENTIALS_PATH=</span>storage/app/analytics/service-account.json</div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- 4 Top KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Active Users -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:border-sky-300/80 transition-all">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Pengunjung Aktif</p>
                        <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ $stats['totals']['users'] }}</h3>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-sky-50 text-[#00B7FF] flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-emerald-600 font-medium">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    <span>+12.4% vs periode lalu</span>
                </div>
            </div>

            <!-- Sessions -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:border-emerald-300/80 transition-all">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Sesi Kunjungan</p>
                        <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ $stats['totals']['sessions'] }}</h3>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-emerald-600 font-medium">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    <span>+8.1% keterlibatan</span>
                </div>
            </div>

            <!-- Screen Pageviews -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:border-indigo-300/80 transition-all">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Tampilan Halaman</p>
                        <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ $stats['totals']['pageviews'] }}</h3>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-500 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-emerald-600 font-medium">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    <span>Rata-rata 2.8 hal/sesi</span>
                </div>
            </div>

            <!-- Average Duration -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:border-amber-300/80 transition-all">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Durasi Rata-rata</p>
                        <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ $stats['totals']['avg_duration'] }} <span class="text-xs font-normal text-slate-400">menit</span></h3>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-slate-500">
                    <span>Durasi per sesi pengguna</span>
                </div>
            </div>
        </div>

        <!-- Main Trend Chart -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Tren Trafik Kunjungan Harian</h2>
                    <p class="text-xs text-slate-500">Grafik perbandingan Pengunjung Aktif, Sesi Kunjungan, dan Total Tampilan Halaman.</p>
                </div>
                <div class="flex items-center gap-4 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-[#00B7FF]"></span>
                        <span class="text-slate-600 font-medium">Pengunjung</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-[#10B981]"></span>
                        <span class="text-slate-600 font-medium">Sesi</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-[#6366F1]"></span>
                        <span class="text-slate-600 font-medium">Pageviews</span>
                    </div>
                </div>
            </div>

            <div id="analyticsTrendChart" class="w-full h-80"></div>
        </div>

        <!-- Two Columns: Top Pages & Device Distribution -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Top Pages Table (2 Cols) -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Halaman Terpopuler</h2>
                        <p class="text-xs text-slate-500">URL halaman yang paling banyak diakses oleh pengunjung</p>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 bg-slate-100 text-slate-600 rounded-lg">Top 5 URL</span>
                </div>

                <div class="overflow-x-auto grow">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/50 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                <th class="py-3 px-4">Judul & Path Halaman</th>
                                <th class="py-3 px-4 text-right">Tampilan</th>
                                <th class="py-3 px-4 text-right">Pengunjung</th>
                                <th class="py-3 px-4 text-right">Bounce Rate</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($stats['top_pages'] as $page)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-3 px-4">
                                        <p class="font-semibold text-slate-800 truncate max-w-sm">{{ $page['title'] }}</p>
                                        <span class="text-slate-400 font-mono text-[11px]">{{ $page['path'] }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-semibold text-slate-700">
                                        {{ number_format($page['pageviews']) }}
                                    </td>
                                    <td class="py-3 px-4 text-right text-slate-600">
                                        {{ number_format($page['users']) }}
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">
                                            {{ $page['bounce_rate'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-slate-400">Belum ada data halaman.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Device Distribution (1 Col) -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex flex-col">
                <div class="border-b border-slate-100 pb-4 mb-4">
                    <h2 class="text-base font-bold text-slate-800">Distribusi Perangkat</h2>
                    <p class="text-xs text-slate-500">Kategori gawai yang digunakan pengunjung</p>
                </div>

                <div class="space-y-4 my-auto">
                    @php
                        $totalDevUsers = array_sum(array_column($stats['devices'], 'users'));
                    @endphp

                    @foreach($stats['devices'] as $dev)
                        @php
                            $percentage = $totalDevUsers > 0 ? round(($dev['users'] / $totalDevUsers) * 100, 1) : 0;
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-slate-700 flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $dev['color'] }}"></span>
                                    {{ $dev['category'] }}
                                </span>
                                <span class="text-slate-500 font-mono">{{ $percentage }}% ({{ number_format($dev['users']) }})</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                <div class="h-2 rounded-full transition-all duration-500" style="width: {{ $percentage }}%; background-color: {{ $dev['color'] }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 text-center">
                    <p class="text-[11px] text-slate-400">
                        Diperbarui secara otomatis melalui Google Analytics API v4
                    </p>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const dates = @json($stats['chart']['dates']);
            const users = @json($stats['chart']['users']);
            const sessions = @json($stats['chart']['sessions']);
            const pageviews = @json($stats['chart']['pageviews']);

            const options = {
                chart: {
                    type: 'area',
                    height: 320,
                    toolbar: { show: false },
                    zoom: { enabled: false },
                    fontFamily: 'inherit'
                },
                series: [
                    { name: 'Pengunjung', data: users },
                    { name: 'Sesi', data: sessions },
                    { name: 'Pageviews', data: pageviews }
                ],
                colors: ['#00B7FF', '#10B981', '#6366F1'],
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: 2 },
                fill: {
                    type: 'gradient',
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: 0.35,
                        opacityTo: 0.05,
                        stops: [0, 90, 100]
                    }
                },
                xaxis: {
                    categories: dates,
                    labels: {
                        style: { colors: '#94A3B8', fontSize: '11px' },
                        rotate: 0,
                    },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    labels: {
                        style: { colors: '#94A3B8', fontSize: '11px' }
                    }
                },
                grid: {
                    borderColor: '#F1F5F9',
                    strokeDashArray: 4,
                },
                tooltip: {
                    theme: 'light',
                    y: {
                        formatter: function (val) {
                            return val.toLocaleString('id-ID');
                        }
                    }
                }
            };

            const chart = new ApexCharts(document.querySelector("#analyticsTrendChart"), options);
            chart.render();
        });
    </script>
    @endpush
</x-layouts.admin>
