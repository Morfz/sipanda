<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>503 Pemeliharaan Sistem - SIPANDA Lapas Banjarmasin</title>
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
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-900/80 text-blue-200 border border-blue-700/50">
                Pemeliharaan
            </span>
        </div>

        <div class="p-6 sm:p-8 text-center">
            <div class="w-16 h-16 bg-blue-500/10 border border-blue-500/20 text-blue-400 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>

            <div class="inline-block px-3 py-1 bg-blue-500/10 text-blue-300 text-xs font-bold rounded-full mb-3 tracking-wider uppercase border border-blue-500/20">
                Kode Status: 503 Layanan Pemeliharaan
            </div>

            <h1 class="text-xl font-bold text-white mb-2">Sistem Dalam Pemeliharaan</h1>
            <p class="text-sm text-slate-300 leading-relaxed mb-6">
                Sistem SIPANDA sedang melakukan proses pemeliharaan rutin atau pencadangan basis data. Layanan akan segera aktif kembali dalam beberapa menit.
            </p>

            <div class="space-y-3 pt-2">
                <button type="button" 
                        onclick="window.location.reload();"
                        class="w-full py-2.5 px-4 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-sm rounded-xl transition shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Muat Ulang Halaman
                </button>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-800 text-[11px] text-slate-400">
                SIPANDA &bull; Lapas Narkotika Kelas IIA Banjarmasin<!-- TODO-KEPANJANGAN: Tambahkan kepanjangan resmi SIPANDA setelah ditentukan klien --><br>
                Kementerian Imigrasi dan Pemasyarakatan RI
            </div>
        </div>
    </div>
</body>
</html>
