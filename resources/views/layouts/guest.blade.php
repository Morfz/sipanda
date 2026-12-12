<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'SIPANDA') }} — Lapas Kelas II Banjarmasin</title>

        <!-- Offline Native System Fonts -->
        <style>
            body {
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            }
        </style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-800 antialiased bg-slate-100">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-8 sm:pt-0 pb-12 px-4">
            <div class="text-center mb-6">
                <a href="/" class="inline-flex flex-col items-center group">
                    <div class="w-14 h-14 rounded-2xl bg-indigo-600 text-white flex items-center justify-center font-extrabold text-2xl shadow-lg shadow-indigo-300 group-hover:scale-105 transition-transform duration-200">
                        S
                    </div>
                    <span class="mt-3 text-2xl font-black tracking-tight text-slate-900">SIPANDA</span>
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Lapas Kelas II Banjarmasin</span>
                </a>
            </div>

            <div class="w-full sm:max-w-md bg-white shadow-xl shadow-slate-200/60 rounded-2xl border border-slate-200/80 p-8 overflow-hidden">
                {{ $slot }}
            </div>

            <div class="mt-8 text-center text-xs text-slate-400 space-y-1.5">
                <div>&copy; {{ date('Y') }} Kementerian Imigrasi dan Pemasyarakatan RI &bull; SIPANDA v1.4.3</div>
                <div><x-developer-credit /></div>
            </div>
        </div>
    </body>
</html>
