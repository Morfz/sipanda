<div @if($isPollingActive) wire:poll.10s @endif class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Dashboard Utama</h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $isPollingActive ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                    <span class="w-2 h-2 rounded-full {{ $isPollingActive ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                    {{ $isPollingActive ? 'Live (10s)' : 'Jeda' }}
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Dashboard Monitoring &bull; Pengawasan lalu lintas handphone pegawai secara real-time di Pos Pintu Utama (P2U) Lapas Narkotika Cirebon.
            </p>
        </div>

        <div class="flex items-center gap-3 shrink-0">
            <!-- Tombol Pause / Resume Polling -->
            <button wire:click="togglePolling" 
                    wire:loading.attr="disabled"
                    type="button"
                    class="inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 transition shadow-sm disabled:opacity-50">
                @if($isPollingActive)
                    <svg class="w-4 h-4 me-1.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Jeda Pembaruan
                @else
                    <svg class="w-4 h-4 me-1.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Lanjutkan Live
                @endif
            </button>

            @hasanyrole('super_admin|admin_spion|petugas_p2u')
            <a href="{{ route('scan') }}" 
               class="inline-flex items-center px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold text-xs hover:bg-indigo-700 shadow-sm transition">
                <svg class="w-4 h-4 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                </svg>
                Layar Scan P2U
            </a>
            @endhasanyrole
        </div>
    </div>

    <!-- Peringatan Otomatis Status Sistem & Cadangan Data (M10) -->
    @if (!empty($systemWarnings))
        <div class="space-y-3">
            @foreach ($systemWarnings as $warn)
                @php
                    $isCrit = ($warn['type'] === 'critical');
                    $boxClass = $isCrit ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-amber-50 border-amber-200 text-amber-900';
                    $iconClass = $isCrit ? 'text-rose-600 bg-rose-100' : 'text-amber-600 bg-amber-100';
                    $btnClass = $isCrit ? 'bg-rose-600 hover:bg-rose-700 text-white' : 'bg-amber-600 hover:bg-amber-700 text-white';
                @endphp
                <div class="p-4 rounded-2xl border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-sm {{ $boxClass }}">
                    <div class="flex items-start space-x-3">
                        <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 {{ $iconClass }}">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider">{{ $warn['title'] }}</h4>
                            <p class="text-xs mt-0.5 leading-relaxed">{{ $warn['message'] }}</p>
                        </div>
                    </div>

                    @hasanyrole('super_admin|admin_spion')
                    <a href="{{ $warn['action_url'] }}" 
                       class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-bold transition shrink-0 self-start sm:self-auto {{ $btnClass }}">
                        {{ $warn['action_text'] }} &rarr;
                    </a>
                    @endhasanyrole
                </div>
            @endforeach
        </div>
    @endif

    <!-- Flash Message Notification -->
    @if (session('status'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">&times;</button>
        </div>
    @endif

    <!-- 5 Kartu Metrik Utama (Brief M6) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">

        <!-- Kartu 1: HP Sedang di Dalam -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">HP di Dalam</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-slate-900 tracking-tight">{{ $metrics['inside_count'] }}</span>
                <span class="text-xs text-slate-400 font-medium">unit</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">
                dari <strong class="text-slate-700">{{ $metrics['total_approved_phones'] }}</strong> HP terdaftar izin
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-indigo-600"></div>
        </div>

        <!-- Kartu 2: Masuk Hari Ini -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Masuk Hari Ini</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-emerald-600 tracking-tight">{{ $metrics['in_today_count'] }}</span>
                <span class="text-xs text-slate-400 font-medium">kali</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">
                Check-in P2U hari ini
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-emerald-500"></div>
        </div>

        <!-- Kartu 3: Keluar Hari Ini -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Keluar Hari Ini</span>
                <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-blue-600 tracking-tight">{{ $metrics['out_today_count'] }}</span>
                <span class="text-xs text-slate-400 font-medium">kali</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">
                Check-out P2U hari ini
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-blue-500"></div>
        </div>

        <!-- Kartu 4: Anomali Terbuka -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm relative overflow-hidden {{ $metrics['open_anomalies_count'] > 0 ? 'ring-1 ring-rose-300' : '' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Anomali Terbuka</span>
                <span class="w-8 h-8 rounded-xl {{ $metrics['open_anomalies_count'] > 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600' }} flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black {{ $metrics['open_anomalies_count'] > 0 ? 'text-rose-600' : 'text-slate-700' }} tracking-tight">
                    {{ $metrics['open_anomalies_count'] }}
                </span>
                <span class="text-xs text-slate-400 font-medium">kasus</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">
                {{ $metrics['open_anomalies_count'] > 0 ? 'Perlu tindakan / penanganan' : 'Seluruh anomali terselesaikan' }}
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 {{ $metrics['open_anomalies_count'] > 0 ? 'bg-rose-500' : 'bg-slate-300' }}"></div>
        </div>

        <!-- Kartu 5: % Pegawai Registrasi -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Pegawai Terdaftar</span>
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-amber-600 tracking-tight">{{ $metrics['registered_percent'] }}%</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-500">
                <strong class="text-slate-700">{{ $metrics['employees_with_phone'] }}</strong> dari {{ $metrics['total_active_employees'] }} pegawai aktif
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-amber-500"></div>
        </div>

    </div>

    <!-- Bagian Grafik (Pulau JS Terisolasi / Non-Livewire, Data dari GET /dashboard/charts-data) -->
    <div wire:ignore
         wire:key="spion-dashboard-charts-island"
         x-data="spionDashboardCharts()"
         class="space-y-6">

        <!-- Indikator Galat Global dengan Tombol Coba Lagi -->
        <div x-show="error" 
             x-cloak 
             class="p-6 rounded-2xl bg-rose-50 border border-rose-200 text-center space-y-3 shadow-sm">
            <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div class="text-sm font-bold text-rose-900" x-text="errorMessage || 'Data grafik gagal dimuat. Coba lagi.'">Data grafik gagal dimuat. Coba lagi.</div>
            <p class="text-xs text-rose-700">Terjadi kegagalan komunikasi saat mengambil data analitik dari server.</p>
            <button type="button" 
                    @click="fetchData(false)" 
                    class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 transition shadow-sm">
                <svg class="w-4 h-4 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Coba Lagi
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-show="!error">

            <!-- Grafik 1: Tren Harian 30 Hari (2 Kolom di Desktop) -->
            <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 tracking-tight">Tren Keluar-Masuk 30 Hari Terakhir</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Perbandingan frekuensi scan Masuk (IN) dan Keluar (OUT) per hari</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-semibold" x-show="!loading && !emptyTrend">
                        <span class="inline-flex items-center gap-1.5 text-emerald-700">
                            <span class="w-3 h-3 rounded-full bg-emerald-500"></span> Masuk
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-indigo-700">
                            <span class="w-3 h-3 rounded-full bg-indigo-500"></span> Keluar
                        </span>
                    </div>
                </div>

                <!-- Keadaan 1: Memuat (Kerangka / Skeleton) -->
                <div x-show="loading" class="h-64 flex flex-col justify-center items-center gap-3 bg-slate-50/70 rounded-xl animate-pulse">
                    <div class="w-8 h-8 rounded-full border-2 border-indigo-600 border-t-transparent animate-spin"></div>
                    <span class="text-xs font-medium text-slate-400">Memuat data tren...</span>
                </div>

                <!-- Keadaan 2: Data Kosong -->
                <div x-show="!loading && emptyTrend" x-cloak class="h-64 flex flex-col justify-center items-center text-center p-6 bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mb-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                    <span class="text-xs font-bold text-slate-700">Belum ada data untuk periode ini</span>
                    <span class="text-[11px] text-slate-400 mt-0.5">Tidak ditemukan catatan pemindaian keluar-masuk dalam 30 hari terakhir.</span>
                </div>

                <!-- Keadaan 3: Canvas Aktif -->
                <div x-show="!loading && !emptyTrend" class="h-64 relative">
                    <canvas x-ref="dailyTrendCanvas"></canvas>
                </div>
            </div>

            <!-- Grafik 2: Distribusi per Unit Kerja (1 Kolom di Desktop) -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">Distribusi HP per Unit</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Jumlah handphone berstiker izin berdasarkan unit kerja</p>
                </div>

                <!-- Keadaan 1: Memuat (Kerangka / Skeleton) -->
                <div x-show="loading" class="h-64 flex flex-col justify-center items-center gap-3 bg-slate-50/70 rounded-xl animate-pulse mt-4">
                    <div class="w-8 h-8 rounded-full border-2 border-indigo-600 border-t-transparent animate-spin"></div>
                    <span class="text-xs font-medium text-slate-400">Memuat data unit...</span>
                </div>

                <!-- Keadaan 2: Data Kosong -->
                <div x-show="!loading && emptyUnits" x-cloak class="h-64 flex flex-col justify-center items-center text-center p-6 bg-slate-50/50 rounded-xl border border-dashed border-slate-200 mt-4">
                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mb-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <span class="text-xs font-bold text-slate-700">Belum ada data untuk periode ini</span>
                    <span class="text-[11px] text-slate-400 mt-0.5">Belum ada handphone berstiker yang disetujui pada unit kerja pegawai.</span>
                </div>

                <!-- Keadaan 3: Canvas Aktif -->
                <div x-show="!loading && !emptyUnits" class="h-64 relative mt-4">
                    <canvas x-ref="unitDistCanvas"></canvas>
                </div>
            </div>

        </div>

        <!-- Grafik 3: Jam Tersibuk (Full Width) -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm" x-show="!error">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">Distribusi Jam Tersibuk di Pos P2U</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Akumulasi volume pemindaian barcode berdasarkan jam operasional (06:00 s.d. 20:00 WIB)</p>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600">
                    Data 30 Hari Terakhir
                </span>
            </div>

            <!-- Keadaan 1: Memuat (Kerangka / Skeleton) -->
            <div x-show="loading" class="h-56 flex flex-col justify-center items-center gap-3 bg-slate-50/70 rounded-xl animate-pulse">
                <div class="w-8 h-8 rounded-full border-2 border-indigo-600 border-t-transparent animate-spin"></div>
                <span class="text-xs font-medium text-slate-400">Memuat data jam sibuk...</span>
            </div>

            <!-- Keadaan 2: Data Kosong -->
            <div x-show="!loading && emptyHours" x-cloak class="h-56 flex flex-col justify-center items-center text-center p-6 bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
                <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mb-2">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="text-xs font-bold text-slate-700">Belum ada data untuk periode ini</span>
                <span class="text-[11px] text-slate-400 mt-0.5">Belum ada pemindaian tercatat pada jam operasional.</span>
            </div>

            <!-- Keadaan 3: Canvas Aktif -->
            <div x-show="!loading && !emptyHours" class="h-56 relative">
                <canvas x-ref="busiestHoursCanvas"></canvas>
            </div>
        </div>

    </div>

    <!-- Bagian Tabel: 10 Aktivitas Terbaru & Daftar Anomali Terbuka -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Tabel 1: 10 Aktivitas Terbaru (7 Kolom di Desktop) -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">10 Aktivitas Scan Terbaru</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Riwayat transaksi pemindaian terkini di Pos P2U</p>
                </div>
                <a href="{{ route('logs') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 inline-flex items-center">
                    Lihat Semua Log &rarr;
                </a>
            </div>

            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-4">Waktu</th>
                            <th class="py-3 px-4">Pegawai / HP</th>
                            <th class="py-3 px-3 text-center">Arah</th>
                            <th class="py-3 px-3 text-center">Fisik</th>
                            <th class="py-3 px-4">Anomali / Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @forelse($recentLogs as $log)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3 px-4 text-slate-500 whitespace-nowrap">
                                    <span class="font-bold text-slate-900 block">{{ $log->scanned_at ? $log->scanned_at->format('H:i:s') : '-' }}</span>
                                    <span class="text-[10px] text-slate-400 block">{{ $log->scanned_at ? $log->scanned_at->format('d/m/Y') : '-' }}</span>
                                </td>
                                <td class="py-3 px-4">
                                    @if($log->employee)
                                        <div class="font-bold text-slate-900">{{ $log->employee->full_name }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $log->phone?->device_name ?? 'Token: ' . $log->raw_token }}</div>
                                    @else
                                        <div class="font-bold text-rose-600 italic">Tidak Terdaftar</div>
                                        <div class="text-[10px] text-slate-400 font-mono">{{ $log->raw_token }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if($log->direction?->value === 'IN')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            MASUK
                                        </span>
                                    @elseif($log->direction?->value === 'OUT')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                            KELUAR
                                        </span>
                                    @else
                                        <span class="text-slate-400 text-xs">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if($log->inspection_result?->value === 'OK')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            OK
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            FLAG
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    @if($log->anomaly_type)
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700 mb-0.5">
                                            {{ $log->anomaly_type->label() }}
                                        </span>
                                    @endif
                                    @if($log->notes)
                                        <div class="text-[11px] text-slate-500 truncate max-w-xs" title="{{ $log->notes }}">
                                            {{ $log->notes }}
                                        </div>
                                    @elseif(!$log->anomaly_type)
                                        <span class="text-slate-400 text-xs">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">
                                    Belum ada catatan aktivitas pemindaian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabel 2: Daftar Anomali Terbuka (5 Kolom di Desktop) -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">Kasus Anomali Terbuka</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Peringatan dan insiden yang membutuhkan verifikasi</p>
                </div>
                <span class="text-xs font-bold px-2 py-0.5 rounded-full {{ $openAnomalies->isNotEmpty() ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                    {{ $openAnomalies->count() }} kasus
                </span>
            </div>

            <div class="p-4 space-y-3 flex-1 overflow-y-auto">
                @forelse($openAnomalies as $violation)
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:shadow-sm transition flex flex-col justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700">
                                    {{ \App\Enums\AnomalyType::tryFrom($violation->type)?->label() ?? $violation->type }}
                                </span>
                                <span class="text-[10px] text-slate-400 font-medium">
                                    {{ $violation->created_at ? $violation->created_at->diffForHumans() : '-' }}
                                </span>
                            </div>

                            <p class="text-xs font-semibold text-slate-800 leading-snug">
                                {{ $violation->description }}
                            </p>

                            @if($violation->employee)
                                <div class="text-[11px] text-slate-500">
                                    Pegawai: <strong>{{ $violation->employee->full_name }}</strong> ({{ $violation->employee->nip }})
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center justify-end pt-1">
                            <button wire:click="openHandleModal({{ $violation->id }})" 
                                    type="button"
                                    class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-slate-800 hover:bg-slate-900 shadow-sm transition">
                                <svg class="w-3.5 h-3.5 me-1 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                Tindak Lanjuti
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center">
                        <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <p class="text-xs font-bold text-slate-800">Situasi Pos P2U Tertib</p>
                        <p class="text-[11px] text-slate-400 mt-1">Tidak ada anomali atau kasus pelanggaran terbuka saat ini.</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>

    <!-- Modal Penanganan Anomali / Pelanggaran Terbuka -->
    @if($showHandleModal && $selectedViolation)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" wire:click="closeHandleModal"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200">
                <form wire:submit.prevent="saveHandleViolation">
                    <div class="bg-white p-6 sm:p-7">
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                            <div>
                                <h3 class="text-base font-bold text-slate-900" id="modal-title">
                                    Tindak Lanjuti Kasus Anomali
                                </h3>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Kasus #{{ $selectedViolation->id }} &bull; {{ \App\Enums\AnomalyType::tryFrom($selectedViolation->type)?->label() ?? $selectedViolation->type }}
                                </p>
                            </div>
                            <button type="button" wire:click="closeHandleModal" class="text-slate-400 hover:text-slate-600">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div class="mt-4 space-y-4 text-xs">
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                                <div class="font-bold text-slate-800">Deskripsi Insiden:</div>
                                <div class="text-slate-600 leading-relaxed">{{ $selectedViolation->description }}</div>
                                @if($selectedViolation->employee)
                                    <div class="text-slate-500 pt-1">
                                        Pemilik: <strong>{{ $selectedViolation->employee->full_name }}</strong> ({{ $selectedViolation->employee->nip }})
                                    </div>
                                @endif
                            </div>

                            <div>
                                <label for="handleNotes" class="block font-bold text-slate-700 mb-1">
                                    Catatan Tindak Lanjut / Klarifikasi Petugas <span class="text-rose-500">*</span>
                                </label>
                                <textarea id="handleNotes" 
                                          wire:model="handleNotes" 
                                          rows="3" 
                                          class="w-full text-xs rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" 
                                          placeholder="Contoh: Sudah diklarifikasi ke pegawai, fisik HP tertukar dengan inventaris dinas dan sudah disesuaikan..."></textarea>
                                @error('handleNotes')
                                    <span class="text-rose-600 text-[11px] font-semibold mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-50 px-6 py-4 flex items-center justify-end gap-3 border-t border-slate-100">
                        <button type="button" 
                                wire:click="closeHandleModal" 
                                class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-300 hover:bg-slate-50 shadow-sm transition">
                            Batal
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
                            Tandai Telah Ditangani
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

</div>
