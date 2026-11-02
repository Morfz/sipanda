<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'SPION') }} — Lapas Narkotika Kelas IIA Cirebon</title>

        <!-- Offline Native System Fonts -->
        <style>
            body {
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            }
        </style>

        <!-- Scripts & Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="h-full font-sans antialiased text-slate-800" x-data="{ sidebarOpen: false }">
        <div class="min-h-full flex flex-col lg:flex-row">

            <!-- Mobile Backdrop -->
            <div x-show="sidebarOpen" 
                 x-cloak
                 @click="sidebarOpen = false"
                 class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm lg:hidden transition-opacity">
            </div>

            <!-- Sidebar Navigation -->
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                   class="fixed inset-y-0 left-0 z-50 w-72 bg-slate-900 text-slate-200 flex flex-col transition-transform duration-200 ease-in-out lg:static lg:translate-x-0 border-r border-slate-800">
                
                <!-- Sidebar Header / Branding -->
                <div class="h-20 flex items-center px-6 border-b border-slate-800/80 bg-slate-950/40 justify-between">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 group">
                        <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-extrabold text-xl shadow-md shadow-indigo-900 group-hover:scale-105 transition-transform">
                            S
                        </div>
                        <div>
                            <span class="text-lg font-black tracking-tight text-white block leading-none">SPION</span>
                            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block mt-1">Lapas Narkotika Cirebon</span>
                        </div>
                    </a>

                    <!-- Close button on mobile -->
                    <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white p-1 rounded-lg">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Current User Snippet -->
                <div class="px-5 py-4 border-b border-slate-800/60 bg-slate-800/20">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-full bg-slate-700 text-indigo-300 font-bold flex items-center justify-center text-sm border border-slate-600">
                            {{ substr(Auth::user()->name, 0, 1) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-white truncate leading-tight">
                                {{ Auth::user()->name }}
                            </p>
                            @php
                                $role = Auth::user()->roles->first()?->name;
                                $roleLabels = [
                                    'super_admin' => ['label' => 'Super Admin', 'class' => 'bg-rose-500/10 text-rose-300 border-rose-500/30'],
                                    'admin_spion' => ['label' => 'Admin SPION', 'class' => 'bg-indigo-500/10 text-indigo-300 border-indigo-500/30'],
                                    'petugas_p2u' => ['label' => 'Petugas P2U', 'class' => 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30'],
                                    'validator'   => ['label' => 'Validator (Ka.KPLP)', 'class' => 'bg-amber-500/10 text-amber-300 border-amber-500/30'],
                                    'pimpinan'    => ['label' => 'Pimpinan (Kalapas)', 'class' => 'bg-purple-500/10 text-purple-300 border-purple-500/30'],
                                    'pegawai'     => ['label' => 'Pegawai Lapas', 'class' => 'bg-blue-500/10 text-blue-300 border-blue-500/30'],
                                ];
                                $badge = $roleLabels[$role] ?? ['label' => $role ?? 'Pengguna', 'class' => 'bg-slate-700 text-slate-300 border-slate-600'];
                            @endphp
                            <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-md border {{ $badge['class'] }}">
                                {{ $badge['label'] }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Navigation Links (Dynamic per Role) -->
                <nav class="flex-1 px-3 py-4 space-y-6 overflow-y-auto">

                    <!-- Kelompok: Menu Utama -->
                    <div>
                        <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Menu Utama
                        </div>
                        <div class="space-y-1">
                            <a href="{{ route('dashboard') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                                Dashboard
                            </a>
                        </div>
                    </div>

                    <!-- Kelompok: Pos Jaga P2U (Role: super_admin, petugas_p2u) -->
                    @hasanyrole('super_admin|petugas_p2u')
                    <div>
                        <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Pos Penjagaan P2U
                        </div>
                        <div class="space-y-1">
                            <a href="{{ route('scan') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('scan') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('scan') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                </svg>
                                Layar Scan P2U
                            </a>
                        </div>
                    </div>
                    @endhasanyrole

                    <!-- Kelompok: Master Data & HP (Role: super_admin, admin_spion) -->
                    @hasanyrole('super_admin|admin_spion')
                    <div>
                        <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Data Master & HP
                        </div>
                        <div class="space-y-1">
                            <a href="{{ route('users.index') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('users*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('users*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                Kelola Pengguna
                            </a>

                            <a href="{{ route('employees') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('employees*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('employees*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                Data Pegawai
                            </a>

                            <a href="{{ route('phones') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('phones*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('phones*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                                Registrasi & QR HP
                            </a>
                        </div>
                    </div>
                    @endhasanyrole

                    <!-- Kelompok: Pengawasan & Validasi (Role: super_admin, admin_spion, validator, pimpinan) -->
                    @hasanyrole('super_admin|admin_spion|validator|pimpinan')
                    <div>
                        <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Pengawasan & Log
                        </div>
                        <div class="space-y-1">
                            @hasanyrole('super_admin|validator')
                            <a href="{{ route('validations') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('validations*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('validations*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Validasi Ka.KPLP
                            </a>
                            @endhasanyrole

                            <a href="{{ route('logs') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('logs*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('logs*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                Log & Anomali
                            </a>

                            <a href="{{ route('reports') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('reports*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('reports*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                Laporan Otomatis (M8)
                            </a>
                        </div>
                    </div>
                    @endhasanyrole

                    <!-- Kelompok: Pemeliharaan Sistem (Role: super_admin, admin_spion) -->
                    @hasanyrole('super_admin|admin_spion')
                    <div>
                        <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Sistem & Pemeliharaan
                        </div>
                        <div class="space-y-1">
                            <a href="{{ route('system.status') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('system.status') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('system.status') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                Status Sistem (M10)
                            </a>

                            @hasrole('super_admin')
                            <a href="{{ route('system.audit') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('system.audit*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('system.audit*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Audit Trail (M9)
                            </a>

                            <a href="{{ route('system.settings') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('system.settings*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('system.settings*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                Pengaturan Instansi
                            </a>
                            @endhasrole
                        </div>
                    </div>
                    @endhasanyrole

                    <!-- Kelompok: Akun & Profil (Semua Role) -->
                    <div>
                        <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Akun
                        </div>
                        <div class="space-y-1">
                            <a href="{{ route('profile.edit') }}" 
                               class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ request()->routeIs('profile.edit') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="w-5 h-5 me-3 {{ request()->routeIs('profile.edit') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                Profil Saya
                            </a>
                        </div>
                    </div>

                </nav>

                <!-- Sidebar Footer / Logout -->
                <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" 
                                class="w-full flex items-center justify-center px-4 py-2 text-xs font-semibold rounded-xl text-rose-400 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/20 transition">
                            <svg class="w-4 h-4 me-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            Keluar (Logout)
                        </button>
                    </form>
                </div>
            </aside>

            <!-- Main Content Area -->
            <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

                <!-- Top Navbar -->
                <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center space-x-3">
                        <button @click="sidebarOpen = true" class="lg:hidden text-slate-500 hover:text-slate-700 p-2 rounded-lg">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        @isset($header)
                            @if ($header instanceof \Illuminate\Contracts\Support\Htmlable)
                                {!! $header !!}
                            @elseif ($header instanceof \Illuminate\Contracts\Support\Renderable)
                                {!! $header->render() !!}
                            @else
                                <h1 class="text-xl font-bold text-slate-900 tracking-tight">{{ $header }}</h1>
                            @endif
                        @elseif(isset($title) && isset($subtitle))
                            <div>
                                <h1 class="text-xl font-bold text-slate-900 tracking-tight">{{ $title }}</h1>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</p>
                            </div>
                        @else
                            <h1 class="text-xl font-bold text-slate-900 tracking-tight">SPION</h1>
                        @endisset
                    </div>

                    <div class="flex items-center space-x-4">
                        <div class="hidden sm:flex items-center space-x-2 text-xs font-medium text-slate-500 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-lg">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                            <span>&bull;</span>
                            <span class="font-mono text-slate-700">{{ now()->format('H:i') }} WIB</span>
                        </div>
                    </div>
                </header>

                <!-- Page Content Slot -->
                <main class="flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto">
                    {{ $slot }}
                </main>
            </div>
        </div>
        @livewireScripts
    </body>
</html>
