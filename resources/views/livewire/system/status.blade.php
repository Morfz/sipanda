<div class="space-y-6">

    <!-- Notifikasi Flash -->
    @if (session()->has('success'))
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 shadow-sm flex items-start space-x-3">
            <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-sm font-bold text-emerald-900">Operasi Berhasil</h4>
                <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 shadow-sm flex items-start space-x-3">
            <div class="w-8 h-8 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-sm font-bold text-rose-900">Terjadi Kesalahan</h4>
                <p class="text-xs text-rose-700 mt-0.5">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    <!-- Banner Tautan Online Cloudflare Tunnel (Jika Aktif) -->
    @if ($tunnelInfo && !empty($tunnelInfo['public_url']))
        @php
            $waShareText = "🌐 *LINK AKSES ONLINE SIPANDA*\n🏛️ " . \App\Models\Setting::institutionName() . "\n\n📍 *Pos P2U:* " . ($tunnelInfo['scan_url'] ?? '') . "\n📊 *Dashboard:* " . $tunnelInfo['public_url'] . "\n📱 *QR Code:* " . ($tunnelInfo['qr_url'] ?? '') . "\n_Akses online via Cloudflare Tunnel._";
            $waShareUrl = "https://api.whatsapp.com/send?text=" . urlencode($waShareText);
        @endphp
        <div class="rounded-2xl bg-gradient-to-r from-sky-50 via-indigo-50 to-blue-50 border border-sky-200 p-5 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex items-start space-x-3.5">
                    <div class="w-10 h-10 rounded-xl bg-sky-600 text-white flex items-center justify-center shrink-0 shadow-sm shadow-sky-600/30">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse me-1"></span> ONLINE AKTIF
                            </span>
                            <span class="text-xs text-slate-500">Cloudflare Tunnel Resmi</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 mt-1">Tautan Akses Online Publik</h4>
                        <div class="flex flex-wrap items-center gap-3 mt-1.5">
                            <a href="{{ $tunnelInfo['public_url'] }}" target="_blank" class="text-xs font-mono font-bold text-sky-700 hover:text-sky-900 underline flex items-center">
                                {{ $tunnelInfo['public_url'] }}
                                <svg class="w-3.5 h-3.5 ms-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                            </a>
                            <span class="text-slate-300">|</span>
                            <a href="{{ $tunnelInfo['scan_url'] ?? ($tunnelInfo['public_url'] . '/scan') }}" target="_blank" class="text-xs font-mono text-indigo-700 hover:text-indigo-900 underline">
                                Khusus Pos P2U (/scan)
                            </a>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button wire:click="sendTunnelToWhatsapp"
                            wire:loading.attr="disabled"
                            type="button"
                            class="inline-flex items-center px-3.5 py-2 text-xs font-bold rounded-xl text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/30 transition">
                        <svg wire:loading.class="animate-spin" class="w-4 h-4 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                        <span wire:loading.remove wire:target="sendTunnelToWhatsapp">Kirim Tautan ke WA</span>
                        <span wire:loading wire:target="sendTunnelToWhatsapp">Mengirim...</span>
                    </button>

                    <a href="{{ $waShareUrl }}" target="_blank" class="inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl text-emerald-800 bg-emerald-100 hover:bg-emerald-200 border border-emerald-300 transition">
                        Bagi via WA Web
                    </a>

                    @if (!empty($tunnelInfo['qr_url']))
                    <a href="{{ $tunnelInfo['qr_url'] }}" target="_blank" class="inline-flex items-center px-3 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 shadow-sm transition" title="Lihat QR Code">
                        <svg class="w-4 h-4 me-1 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                        QR Code
                    </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Toolbar Aksi Utama -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-900">Pusat Diagnosa & Pemeliharaan Mandiri</h3>
            <p class="text-xs text-slate-500 mt-0.5">Pemantauan visual untuk pengelola sistem {{ \App\Models\Setting::institutionName() }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button wire:click="refreshHealth" 
                    wire:loading.attr="disabled"
                    class="inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 transition">
                <svg wire:loading.class="animate-spin" class="w-4 h-4 me-1.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Segarkan Diagnosa
            </button>

            <button wire:click="downloadDiagnostic" 
                    wire:loading.attr="disabled"
                    class="inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition"
                    title="Unduh berkas log dan info sistem tanpa data pribadi pegawai untuk dikirim ke teknisi">
                <svg class="w-4 h-4 me-1.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Kirim Diagnosa (ZIP)
            </button>

            @hasrole('super_admin')
            <button wire:click="triggerBackup" 
                    wire:loading.attr="disabled"
                    class="inline-flex items-center px-4 py-2 text-xs font-bold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shadow-indigo-600/30 transition">
                <svg wire:loading.class="animate-spin" class="w-4 h-4 me-1.5 text-indigo-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                <span wire:loading.remove wire:target="triggerBackup">Buat Cadangan Sekarang</span>
                <span wire:loading wire:target="triggerBackup">Sedang Mencadangkan...</span>
            </button>
            @endhasrole
        </div>
    </div>

    <!-- 4 Kartu Indikator Lampu Lalu Lintas (Traffic Light Indicators) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">

        <!-- 1. Indikator Basis Data -->
        @php
            $dbStatus = $databaseHealth['status'] ?? 'healthy';
            $dbTheme = match($dbStatus) {
                'healthy'  => ['card' => 'border-emerald-200 bg-white', 'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'icon' => 'text-emerald-600 bg-emerald-50'],
                'warning'  => ['card' => 'border-amber-200 bg-amber-50/20', 'dot' => 'bg-amber-500', 'badge' => 'bg-amber-100 text-amber-800 border-amber-200', 'icon' => 'text-amber-600 bg-amber-50'],
                'critical' => ['card' => 'border-rose-200 bg-rose-50/20', 'dot' => 'bg-rose-500', 'badge' => 'bg-rose-100 text-rose-800 border-rose-200', 'icon' => 'text-rose-600 bg-rose-50'],
            };
        @endphp
        <div class="rounded-2xl border p-5 shadow-sm transition-all flex flex-col justify-between {{ $dbTheme['card'] }}">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center {{ $dbTheme['icon'] }}">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                        </svg>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $dbTheme['badge'] }}">
                        <span class="w-2 h-2 rounded-full me-1.5 {{ $dbTheme['dot'] }}"></span>
                        {{ $databaseHealth['badge'] ?? 'Normal' }}
                    </span>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Kesehatan Basis Data</span>
                <h4 class="text-sm font-bold text-slate-900 leading-snug">{{ $databaseHealth['title'] ?? 'Kesehatan Basis Data' }}</h4>
                <p class="text-xs text-slate-600 mt-1 line-clamp-3">{{ $databaseHealth['description'] ?? '-' }}</p>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Rekomendasi:</p>
                <p class="text-xs font-medium text-slate-700 mt-0.5">{{ $databaseHealth['action'] ?? 'Normal' }}</p>
            </div>
        </div>

        <!-- 2. Indikator Cadangan Data Terakhir -->
        @php
            $bkStatus = $backupHealth['status'] ?? 'healthy';
            $bkTheme = match($bkStatus) {
                'healthy'  => ['card' => 'border-emerald-200 bg-white', 'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'icon' => 'text-emerald-600 bg-emerald-50'],
                'warning'  => ['card' => 'border-amber-200 bg-amber-50/20', 'dot' => 'bg-amber-500', 'badge' => 'bg-amber-100 text-amber-800 border-amber-200', 'icon' => 'text-amber-600 bg-amber-50'],
                'critical' => ['card' => 'border-rose-200 bg-rose-50/20', 'dot' => 'bg-rose-500', 'badge' => 'bg-rose-100 text-rose-800 border-rose-200', 'icon' => 'text-rose-600 bg-rose-50'],
            };
        @endphp
        <div class="rounded-2xl border p-5 shadow-sm transition-all flex flex-col justify-between {{ $bkTheme['card'] }}">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center {{ $bkTheme['icon'] }}">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                        </svg>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $bkTheme['badge'] }}">
                        <span class="w-2 h-2 rounded-full me-1.5 {{ $bkTheme['dot'] }}"></span>
                        {{ $backupHealth['badge'] ?? 'Normal' }}
                    </span>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Cadangan Data Otomatis</span>
                <h4 class="text-sm font-bold text-slate-900 leading-snug">{{ $backupHealth['title'] ?? 'Cadangan Data Otomatis' }}</h4>
                <p class="text-xs text-slate-600 mt-1 line-clamp-3">{{ $backupHealth['description'] ?? '-' }}</p>
                <div class="mt-2 text-xs font-semibold text-slate-800">
                    Ukuran: <span class="font-mono text-indigo-600">{{ $backupHealth['size_formatted'] ?? '0 B' }}</span>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Rekomendasi:</p>
                <p class="text-xs font-medium text-slate-700 mt-0.5">{{ $backupHealth['action'] ?? 'Normal' }}</p>
            </div>
        </div>

        <!-- 3. Indikator Ruang Bebas Disk -->
        @php
            $dkStatus = $diskHealth['status'] ?? 'healthy';
            $dkTheme = match($dkStatus) {
                'healthy'  => ['card' => 'border-emerald-200 bg-white', 'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'icon' => 'text-emerald-600 bg-emerald-50'],
                'warning'  => ['card' => 'border-amber-200 bg-amber-50/20', 'dot' => 'bg-amber-500', 'badge' => 'bg-amber-100 text-amber-800 border-amber-200', 'icon' => 'text-amber-600 bg-amber-50'],
                'critical' => ['card' => 'border-rose-200 bg-rose-50/20', 'dot' => 'bg-rose-500', 'badge' => 'bg-rose-100 text-rose-800 border-rose-200', 'icon' => 'text-rose-600 bg-rose-50'],
            };
        @endphp
        <div class="rounded-2xl border p-5 shadow-sm transition-all flex flex-col justify-between {{ $dkTheme['card'] }}">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center {{ $dkTheme['icon'] }}">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                        </svg>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $dkTheme['badge'] }}">
                        <span class="w-2 h-2 rounded-full me-1.5 {{ $dkTheme['dot'] }}"></span>
                        {{ $diskHealth['badge'] ?? 'Normal' }}
                    </span>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Ruang Bebas Penyimpanan</span>
                <h4 class="text-sm font-bold text-slate-900 leading-snug">{{ $diskHealth['title'] ?? 'Ruang Bebas Penyimpanan' }}</h4>
                <p class="text-xs text-slate-600 mt-1 line-clamp-3">{{ $diskHealth['description'] ?? '-' }}</p>
                <div class="mt-2 text-xs font-semibold text-slate-800">
                    Bebas: <span class="font-mono text-emerald-600">{{ $diskHealth['free_formatted'] ?? '-' }}</span>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Rekomendasi:</p>
                <p class="text-xs font-medium text-slate-700 mt-0.5">{{ $diskHealth['action'] ?? 'Normal' }}</p>
            </div>
        </div>

        <!-- 4. Indikator Lingkungan Server -->
        <div class="rounded-2xl border border-indigo-200 bg-white p-5 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center text-indigo-600 bg-indigo-50">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border bg-emerald-100 text-emerald-800 border-emerald-200">
                        <span class="w-2 h-2 rounded-full me-1.5 bg-emerald-500"></span>
                        Hijau
                    </span>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Versi & Waktu Server</span>
                <h4 class="text-sm font-bold text-slate-900 leading-snug">{{ $serverEnv['title'] ?? 'Versi & Waktu Server' }}</h4>
                <p class="text-xs text-slate-600 mt-1 font-mono">
                    {{ $serverEnv['app_version'] ?? 'v1.0.0' }} &bull; {{ $serverEnv['php_version'] ?? 'PHP 8.3' }}
                </p>
                <div class="mt-2 text-xs font-semibold text-slate-800">
                    Waktu: <span class="font-mono text-slate-700">{{ $serverEnv['server_time'] ?? '-' }}</span>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Zona Waktu:</p>
                <p class="text-xs font-medium text-slate-700 mt-0.5">{{ $serverEnv['timezone'] ?? 'Asia/Makassar' }} ({{ \App\Models\Setting::timezoneAbbr() }})</p>
            </div>
        </div>

    </div>

    <!-- Riwayat Berkas Cadangan Tersimpan -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900">Arsip Cadangan Data Tersimpan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Daftar berkas arsip ZIP cadangan pada folder aman penyimpanan lokal</p>
            </div>
            <span class="text-xs font-semibold text-slate-600 bg-slate-100 px-3 py-1 rounded-lg">
                Total: {{ count($backups) }} Berkas
            </span>
        </div>

        @if (empty($backups))
            <div class="p-8 text-center">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                    </svg>
                </div>
                <h4 class="text-sm font-semibold text-slate-700">Belum Ada Berkas Cadangan</h4>
                <p class="text-xs text-slate-500 mt-1">Gunakan tombol "Buat Cadangan Sekarang" untuk menghasilkan berkas cadangan pertama.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-6 py-3">Nama Berkas Cadangan</th>
                            <th class="px-6 py-3">Ukuran</th>
                            <th class="px-6 py-3">Waktu Pembuatan</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($backups as $b)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-6 py-3.5 font-medium text-slate-900 flex items-center space-x-2">
                                    <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                                    </svg>
                                    <span class="font-mono text-xs">{{ $b['filename'] }}</span>
                                </td>
                                <td class="px-6 py-3.5 font-mono text-slate-600">
                                    {{ $b['size_formatted'] }}
                                </td>
                                <td class="px-6 py-3.5 text-slate-600">
                                    {{ $b['created_at'] }}
                                </td>
                                <td class="px-6 py-3.5 text-right">
                                    <button wire:click="downloadBackup('{{ $b['filename'] }}')"
                                            class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-lg text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition">
                                        <svg class="w-3.5 h-3.5 me-1 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                        Unduh
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Panduan & Petunjuk Memulihkan Cadangan (Restore) -->
    <div class="bg-gradient-to-r from-slate-900 to-indigo-950 rounded-2xl p-6 text-white shadow-lg">
        <div class="flex items-start space-x-4">
            <div class="w-10 h-10 rounded-xl bg-indigo-500/20 text-indigo-300 flex items-center justify-center shrink-0 border border-indigo-400/30">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="flex-1">
                <h4 class="text-sm font-bold tracking-tight text-white">Petunjuk Pemulihan Cadangan Data (Restore)</h4>
                <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                    Apabila PC server mengalami gangguan atau data perlu dipulihkan ke titik tertentu, petugas dapat memulihkannya secara mandiri tanpa bantuan pengembang melalui 2 cara aman:
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div class="bg-white/10 rounded-xl p-4 border border-white/10">
                        <span class="text-[11px] font-bold text-indigo-300 uppercase tracking-wider block mb-1">Cara 1: Pintasan Desktop (Khusus Staf Non-Teknis)</span>
                        <ol class="text-xs text-slate-200 list-decimal list-inside space-y-1">
                            <li>Buka Desktop PC Server Lapas.</li>
                            <li>Klik ganda ikon <strong class="text-white">"Pulihkan SIPANDA dari Cadangan"</strong>.</li>
                            <li>Pilih nomor berkas cadangan yang diinginkan dari daftar.</li>
                            <li>Ketik <strong class="text-emerald-300">YA</strong> untuk konfirmasi. Sistem akan pulih otomatis.</li>
                        </ol>
                    </div>

                    <div class="bg-white/10 rounded-xl p-4 border border-white/10">
                        <span class="text-[11px] font-bold text-indigo-300 uppercase tracking-wider block mb-1">Cara 2: Baris Perintah Artisan (Administrator)</span>
                        <p class="text-xs text-slate-200 mb-2">Buka terminal di folder aplikasi SIPANDA dan jalankan:</p>
                        <code class="block bg-slate-950/80 px-3 py-2 rounded-lg font-mono text-[11px] text-emerald-400 select-all border border-slate-800">
                            php artisan sipanda:restore
                        </code>
                        <p class="text-[10px] text-slate-400 mt-1.5">Sistem otomatis mencadangkan database aktif sebelum melakukan pemulihan demi mencegah kehilangan data tak terduga.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
