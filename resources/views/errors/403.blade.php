<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Akses Ditolak - SPION Lapas Cirebon</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">
    <div class="max-w-md w-full bg-slate-800/90 border border-slate-700/80 rounded-2xl p-6 sm:p-8 text-center shadow-2xl backdrop-blur-sm">
        <div class="w-16 h-16 bg-rose-500/10 border border-rose-500/20 text-rose-400 rounded-2xl flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>

        <div class="inline-block px-3 py-1 bg-rose-500/10 text-rose-400 text-xs font-bold rounded-full mb-3 tracking-wider uppercase">
            Kode Kesalahan: 403 Forbidden
        </div>

        <h1 class="text-xl font-bold text-white mb-2">Akses Ditolak</h1>
        <p class="text-sm text-slate-300 leading-relaxed mb-6">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses atau wewenang untuk membuka halaman ini pada sistem SPION.' }}
        </p>

        <div class="space-y-3 pt-2">
            <!-- Tombol Keluar & Ganti Akun -->
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" 
                        class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-sm rounded-xl transition shadow-sm flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Keluar & Ganti Akun
                </button>
            </form>

            <!-- Tautan Kembali ke Login -->
            <a href="{{ route('login') }}" 
               class="block w-full py-2.5 px-4 bg-slate-700/60 hover:bg-slate-700 text-slate-200 font-semibold text-sm rounded-xl transition border border-slate-600/50">
                Buka Halaman Masuk (Login)
            </a>
        </div>

        <div class="mt-6 pt-4 border-t border-slate-700/60 text-[11px] text-slate-400">
            Sistem Pengawasan Izin Operasional Handphone (SPION)<br>
            Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon
        </div>
    </div>
</body>
</html>
