<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Akses Ditolak - SIPANDA Lapas Banjarmasin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">
    <div class="max-w-md w-full bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-2xl">
        <!-- Pita Biru Tua Khas Lapas Banjarmasin -->
        <div class="bg-blue-950 border-b border-blue-900/60 px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center font-bold text-white shadow-sm text-sm">
                    S
                </div>
                <div>
                    <h2 class="text-xs font-bold text-white tracking-wide uppercase">SIPANDA LAPAS BANJARMASIN</h2>
                    <p class="text-[10px] text-blue-300">Lapas Narkotika Kelas IIA Banjarmasin<!-- TODO-KEPANJANGAN: Tambahkan kepanjangan resmi SIPANDA setelah ditentukan klien --></p>
                </div>
            </div>
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-900/80 text-rose-200 border border-rose-700/50">
                Akses Terbatas
            </span>
        </div>

        <div class="p-6 sm:p-8 text-center">
            <div class="w-16 h-16 bg-rose-500/10 border border-rose-500/20 text-rose-400 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>

            <div class="inline-block px-3 py-1 bg-rose-500/10 text-rose-300 text-xs font-bold rounded-full mb-3 tracking-wider uppercase border border-rose-500/20">
                Kode Kesalahan: 403 Akses Ditolak
            </div>

            <h1 class="text-xl font-bold text-white mb-2">Akses Ditolak</h1>
            <p class="text-sm text-slate-300 leading-relaxed mb-6">
                {{ !empty($exception) && $exception->getMessage() ? $exception->getMessage() : 'Anda tidak memiliki wewenang atau hak akses untuk membuka halaman ini pada sistem SIPANDA.' }}
            </p>

            <div class="space-y-3 pt-2">
                <a href="/login" 
                   class="block w-full py-2.5 px-4 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-sm rounded-xl transition shadow-sm">
                    Buka Halaman Masuk (Login)
                </a>
                <a href="/" 
                   class="block w-full py-2.5 px-4 bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold text-sm rounded-xl transition border border-slate-700">
                    Kembali ke Beranda SIPANDA
                </a>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-800 text-[11px] text-slate-400">
                SIPANDA &bull; Lapas Narkotika Kelas IIA Banjarmasin<!-- TODO-KEPANJANGAN: Tambahkan kepanjangan resmi SIPANDA setelah ditentukan klien --><br>
                Kementerian Imigrasi dan Pemasyarakatan Republik Indonesia
            </div>
        </div>
    </div>
</body>
</html>
