<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SPION — Sistem Pengawasan Internal Handphone</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Vite Assets -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col justify-between selection:bg-indigo-600 selection:text-white">

    <!-- Header Instansi -->
    <header class="border-b border-slate-200 bg-white/80 backdrop-blur sticky top-0 z-50 shadow-sm">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-11 h-11 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-xl shadow-md shadow-indigo-200">
                    S
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-900 leading-tight tracking-tight">SPION</h1>
                    <p class="text-xs text-slate-500 font-medium">Lapas Narkotika Kelas IIA Cirebon</p>
                </div>
            </div>

            <nav class="flex items-center space-x-3">
                @if (Route::has('login'))
                    @auth
                        <a href="{{ url('/dashboard') }}" class="inline-flex items-center px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition shadow-sm">
                            Buka Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition shadow-sm">
                            Masuk Petugas
                        </a>
                    @endauth
                @endif
            </nav>
        </div>
    </header>

    <!-- Main Hero -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-12 flex flex-col justify-center">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Sistem Pengawasan Berjalan & Siap Digunakan</span>
                </div>

                <h2 class="text-4xl sm:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Pengawasan Handphone Pegawai <span class="text-indigo-600">Aman & Terdata</span>.
                </h2>

                <p class="text-base sm:text-lg text-slate-600 leading-relaxed">
                    Sistem Pengawasan Internal Handphone di Pos Pintu Utama (P2U) Lapas Narkotika Kelas IIA Cirebon. Memastikan kepatuhan pembatasan perangkat komunikasi pribadi sesuai Nota Dinas Kalapas dan Program Akselerasi Kementerian Imigrasi & Pemasyarakatan.
                </p>

                <div class="pt-4 flex flex-wrap gap-4 items-center">
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="px-6 py-3.5 text-base font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 shadow-md shadow-indigo-100 transition inline-flex items-center space-x-2">
                            <span>Buka Layar Masuk</span>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    @endif
                    <div class="text-xs text-slate-500 flex items-center space-x-2">
                        <svg class="w-4 h-4 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        <span>Jaringan Lokal (LAN) Offline-Ready</span>
                    </div>
                </div>
            </div>

            <!-- Kartu Status Fondasi -->
            <div class="lg:col-span-5">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xl shadow-slate-200/50 space-y-5">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Status Fondasi</p>
                            <h3 class="text-base font-bold text-slate-800">SPION Rilis 1.0 (Sprint 0a)</h3>
                        </div>
                        <span class="px-2.5 py-1 text-xs font-semibold text-emerald-700 bg-emerald-100/70 rounded-md">Aktif</span>
                    </div>

                    <div class="space-y-3 text-sm">
                        <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-slate-600 font-medium">Framework & Versi</span>
                            <span class="font-mono font-semibold text-slate-900">Laravel 11 / PHP 8.3</span>
                        </div>
                        <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-slate-600 font-medium">Mesin Database</span>
                            <span class="font-mono font-semibold text-slate-900">SQLite (Mode WAL)</span>
                        </div>
                        <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-slate-600 font-medium">Frontend Stack</span>
                            <span class="font-mono font-semibold text-slate-900">Livewire 3 + Tailwind CSS</span>
                        </div>
                        <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-slate-600 font-medium">Zona Waktu & Bahasa</span>
                            <span class="font-mono font-semibold text-slate-900">Asia/Jakarta (id)</span>
                        </div>
                    </div>

                    <div class="pt-3 text-xs text-slate-500 border-t border-slate-100 leading-relaxed">
                        Pengawasan administratif kepatuhan HP pegawai Pos P2U. Sesuai prinsip UU PDP No. 27/2022 tanpa pembacaan isi data pribadi perangkat.
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white py-6">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-xs text-slate-500 space-y-1">
            <p class="font-semibold text-slate-700">SPION &copy; {{ date('Y') }} Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon</p>
            <p>Kementerian Imigrasi dan Pemasyarakatan Republik Indonesia</p>
        </div>
    </footer>

</body>
</html>
