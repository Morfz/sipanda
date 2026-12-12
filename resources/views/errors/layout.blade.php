<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - SIPANDA Lapas Kelas II Banjarmasin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">
    <div class="max-w-md w-full bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-2xl">
        <!-- Pita Biru Tua Khas Lapas Kelas II Banjarmasin -->
        <div class="bg-blue-950 border-b border-blue-900/60 px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center font-bold text-white shadow-sm text-sm">
                    S
                </div>
                <div>
                    <h2 class="text-xs font-bold text-white tracking-wide uppercase">SIPANDA LAPAS KELAS II BANJARMASIN</h2>
                    <p class="text-[10px] text-blue-300">Lapas Kelas II Banjarmasin</p>
                </div>
            </div>
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold @yield('ribbon_badge_class', 'bg-blue-900/80 text-blue-200 border border-blue-700/50')">
                @yield('ribbon_badge', 'Pita Resmi')
            </span>
        </div>

        <div class="p-6 sm:p-8 text-center">
            <div class="w-16 h-16 @yield('icon_box_class', 'bg-blue-500/10 border border-blue-500/20 text-blue-400') rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    @yield('icon_svg')
                </svg>
            </div>

            <div class="inline-block px-3 py-1 @yield('pill_class', 'bg-blue-500/10 text-blue-300 border-blue-500/20') text-xs font-bold rounded-full mb-3 tracking-wider uppercase border">
                @yield('code_label')
            </div>

            <h1 class="text-xl font-bold text-white mb-2">@yield('heading')</h1>
            <p class="text-sm text-slate-300 leading-relaxed mb-6">
                @yield('message')
            </p>

            <div class="space-y-3 pt-2">
                @yield('actions')
            </div>

            <div class="mt-6 pt-4 border-t border-slate-800 text-[11px] text-slate-400">
                SIPANDA &bull; Lapas Kelas II Banjarmasin<br>
                @yield('footer_org', 'Kementerian Imigrasi dan Pemasyarakatan Republik Indonesia')
            </div>
        </div>
    </div>
</body>
</html>
