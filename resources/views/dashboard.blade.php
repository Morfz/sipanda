<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Dashboard Utama</h1>
            <p class="text-xs text-slate-500 mt-0.5">Sistem Pengawasan Internal Handphone Pegawai</p>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- Welcome Banner -->
        <div class="rounded-2xl bg-gradient-to-r from-indigo-700 via-indigo-800 to-slate-900 text-white p-6 sm:p-8 shadow-lg shadow-indigo-950/10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-white/10 text-indigo-200 text-xs font-semibold backdrop-blur-sm">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>Sesi Terautentikasi Aktif</span>
                </div>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                    Selamat Datang, {{ Auth::user()->name }}!
                </h2>
                <p class="text-xs sm:text-sm text-indigo-100 max-w-2xl leading-relaxed">
                    Anda masuk sebagai <strong class="text-white">{{ Auth::user()->roles->first()?->name ? \App\Enums\UserRole::tryFrom(Auth::user()->roles->first()->name)?->label() ?? Auth::user()->roles->first()->name : 'Pengguna' }}</strong> di Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin.
                </p>
            </div>

            @if (Auth::user()->hasAnyRole(['super_admin', 'admin_spion', 'petugas_p2u']))
            <div class="shrink-0">
                <a href="{{ route('scan') }}" 
                   class="inline-flex items-center px-5 py-3 rounded-xl bg-white text-indigo-700 font-bold text-sm hover:bg-indigo-50 shadow-md transition transform hover:-translate-y-0.5">
                    <svg class="w-5 h-5 me-2 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                    </svg>
                    Buka Layar Scan P2U
                </a>
            </div>
            @elseif (Auth::user()->hasRole('validator'))
            <div class="shrink-0">
                <a href="{{ route('validations') }}" 
                   class="inline-flex items-center px-5 py-3 rounded-xl bg-amber-400 text-slate-900 font-bold text-sm hover:bg-amber-300 shadow-md transition transform hover:-translate-y-0.5">
                    <svg class="w-5 h-5 me-2 text-slate-900" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Buka Validasi Harian Ka.KPLP
                </a>
            </div>
            @elseif (Auth::user()->hasRole('pimpinan'))
            <div class="shrink-0">
                <a href="{{ route('reports') }}" 
                   class="inline-flex items-center px-5 py-3 rounded-xl bg-purple-400 text-slate-900 font-bold text-sm hover:bg-purple-300 shadow-md transition transform hover:-translate-y-0.5">
                    <svg class="w-5 h-5 me-2 text-slate-900" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Buka Laporan Eksekutif
                </a>
            </div>
            @endif
        </div>

        <!-- Role Action Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

            <!-- Card: Pos Jaga P2U -->
            @hasanyrole('super_admin|admin_spion|petugas_p2u')
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Pemindaian QR P2U</h3>
                <p class="text-xs text-slate-500 mt-1 mb-4 leading-relaxed">
                    Pindai stiker barcode handphone pegawai saat melewati Pos Pintu Utama (P2U).
                </p>
                <a href="{{ route('scan') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 inline-flex items-center">
                    Akses Layar Scan &rarr;
                </a>
            </div>
            @endhasanyrole

            <!-- Card: Data Pegawai -->
            @hasanyrole('super_admin|admin_spion')
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="w-11 h-11 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Master Data Pegawai</h3>
                <p class="text-xs text-slate-500 mt-1 mb-4 leading-relaxed">
                    Kelola data pegawai, unit kerja, import data massal dari file Excel / CSV.
                </p>
                <a href="{{ route('employees') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center">
                    Buka Data Pegawai &rarr;
                </a>
            </div>

            <!-- Card: Registrasi HP -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Pendaftaran & Stiker QR HP</h3>
                <p class="text-xs text-slate-500 mt-1 mb-4 leading-relaxed">
                    Registrasi identitas handphone, persetujuan admin, dan cetak stiker barcode PDF.
                </p>
                <a href="{{ route('phones') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center">
                    Kelola Handphone &rarr;
                </a>
            </div>
            @endhasanyrole

            <!-- Card: Validasi Ka.KPLP -->
            @hasanyrole('super_admin|validator')
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Validasi Harian Ka.KPLP</h3>
                <p class="text-xs text-slate-500 mt-1 mb-4 leading-relaxed">
                    Tinjau rekapitulasi keluar-masuk handphone per hari dan kunci data validasi.
                </p>
                <a href="{{ route('validations') }}" class="text-xs font-semibold text-amber-600 hover:text-amber-700 inline-flex items-center">
                    Buka Validasi Harian &rarr;
                </a>
            </div>
            @endhasanyrole

            <!-- Card: Log & Anomali -->
            @hasanyrole('super_admin|admin_spion|validator|pimpinan|petugas_p2u')
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="w-11 h-11 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center font-bold mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Riwayat Log & Deteksi Anomali</h3>
                <p class="text-xs text-slate-500 mt-1 mb-4 leading-relaxed">
                    Pantau seluruh riwayat scan P2U, anomali scan ganda, dan peringatan HP tertinggal.
                </p>
                <a href="{{ route('logs') }}" class="text-xs font-semibold text-purple-600 hover:text-purple-700 inline-flex items-center">
                    Lihat Riwayat & Anomali &rarr;
                </a>
            </div>
            @endhasanyrole

            <!-- Card: Status Sistem -->
            @hasanyrole('super_admin|admin_spion')
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="w-11 h-11 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Status Sistem & Diagnosa (M10)</h3>
                <p class="text-xs text-slate-500 mt-1 mb-4 leading-relaxed">
                    Pantau kesehatan basis data SQLite WAL, kapasitas disk, backup otomatis, dan diagnosa.
                </p>
                <a href="{{ route('system.status') }}" class="text-xs font-semibold text-rose-600 hover:text-rose-700 inline-flex items-center">
                    Periksa Status Sistem &rarr;
                </a>
            </div>
            @endhasanyrole

            <!-- Card: Profil Saya -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold mb-4">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Profil & Keamanan Akun</h3>
                <p class="text-xs text-slate-500 mt-1 mb-4 leading-relaxed">
                    Perbarui informasi identitas akun petugas dan lakukan perubahan kata sandi secara berkala.
                </p>
                <a href="{{ route('profile.edit') }}" class="text-xs font-semibold text-slate-700 hover:text-slate-900 inline-flex items-center">
                    Pengaturan Profil &rarr;
                </a>
            </div>

        </div>

    </div>
</x-app-layout>
