<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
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
    @php
        $user = Auth::user();
        $sidebarGroups = $user ? \App\Services\NavigationService::getSidebarGroups($user) : [];
        $nav = $user ? \App\Services\NavigationService::getMobileNavigation($user) : ['primary' => [], 'secondary' => []];
        $role = $user?->roles->first()?->name;
        $roleLabels = [
            'super_admin' => ['label' => 'Super Admin', 'class' => 'bg-rose-500/10 text-rose-300 border-rose-500/30'],
            'admin_spion' => ['label' => 'Admin SPION', 'class' => 'bg-indigo-500/10 text-indigo-300 border-indigo-500/30'],
            'petugas_p2u' => ['label' => 'Petugas P2U', 'class' => 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30'],
            'validator'   => ['label' => 'Validator (Ka.KPLP)', 'class' => 'bg-amber-500/10 text-amber-300 border-amber-500/30'],
            'pimpinan'    => ['label' => 'Pimpinan (Kalapas)', 'class' => 'bg-purple-500/10 text-purple-300 border-purple-500/30'],
            'pegawai'     => ['label' => 'Pegawai Lapas', 'class' => 'bg-blue-500/10 text-blue-300 border-blue-500/30'],
        ];
        $badge = $roleLabels[$role] ?? ['label' => $role ?? 'Pengguna', 'class' => 'bg-slate-700 text-slate-300 border-slate-600'];
        $badgeMobile = [
            'super_admin' => 'bg-rose-50 text-rose-700 border-rose-200',
            'admin_spion' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'petugas_p2u' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'validator'   => 'bg-amber-50 text-amber-700 border-amber-200',
            'pimpinan'    => 'bg-purple-50 text-purple-700 border-purple-200',
            'pegawai'     => 'bg-blue-50 text-blue-700 border-blue-200',
        ][$role] ?? 'bg-slate-100 text-slate-700 border-slate-200';
    @endphp
    <body class="h-full font-sans antialiased text-slate-800" x-data="{ sidebarOpen: false, moreOpen: false }">
        <div class="min-h-full flex flex-col md:flex-row">

            <!-- Sidebar Navigation (Desktop / Tablet >= 768px) -->
            <aside class="hidden md:flex md:w-72 md:flex-col md:static md:translate-x-0 bg-slate-900 text-slate-200 border-r border-slate-800 shrink-0 min-h-screen">
                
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
                </div>

                <!-- Current User Snippet -->
                @if ($user)
                <div class="px-5 py-4 border-b border-slate-800/60 bg-slate-800/20">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-full bg-slate-700 text-indigo-300 font-bold flex items-center justify-center text-sm border border-slate-600">
                            {{ substr($user->name, 0, 1) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-white truncate leading-tight">
                                {{ $user->name }}
                            </p>
                            <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-md border {{ $badge['class'] }}">
                                {{ $badge['label'] }}
                            </span>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Navigation Links (Single Source of Truth: NavigationService) -->
                <nav class="flex-1 px-3 py-4 space-y-6 overflow-y-auto" aria-label="Navigasi Utama Sidebar">
                    @foreach ($sidebarGroups as $groupName => $items)
                        <div>
                            <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                {{ $groupName }}
                            </div>
                            <div class="space-y-1">
                                @foreach ($items as $item)
                                    @php
                                        $isActive = request()->routeIs($item['route_is']);
                                    @endphp
                                    <a href="{{ route($item['route']) }}" 
                                       class="flex items-center px-3 py-2 text-sm font-medium rounded-xl transition-colors {{ $isActive ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                       aria-label="{{ $item['label'] }}"
                                       @if ($isActive) aria-current="page" @endif>
                                        <div class="w-5 h-5 me-3 shrink-0 {{ $isActive ? 'text-white' : 'text-slate-400' }}">
                                            {!! $item['icon'] !!}
                                        </div>
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>

                <!-- Sidebar Footer / Logout -->
                <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" 
                                class="w-full flex items-center justify-center px-4 py-2 text-xs font-semibold rounded-xl text-rose-400 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/20 transition"
                                aria-label="Keluar dari sistem">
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

                <!-- Top Navbar (Diringkas di Mobile: Judul + Jam) -->
                <header class="h-16 sm:h-20 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 lg:px-8 shrink-0">
                    <div class="flex items-center space-x-2 sm:space-x-3 min-w-0">
                        @isset($header)
                            @if ($header instanceof \Illuminate\Contracts\Support\Htmlable)
                                {!! $header !!}
                            @elseif ($header instanceof \Illuminate\Contracts\Support\Renderable)
                                {!! $header->render() !!}
                            @else
                                <h1 class="text-base sm:text-xl font-bold text-slate-900 tracking-tight truncate">{{ $header }}</h1>
                            @endif
                        @elseif(isset($title) && isset($subtitle))
                            <div>
                                <h1 class="text-base sm:text-xl font-bold text-slate-900 tracking-tight truncate">{{ $title }}</h1>
                                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5 line-clamp-1">{{ $subtitle }}</p>
                            </div>
                        @elseif(isset($title))
                            <h1 class="text-base sm:text-xl font-bold text-slate-900 tracking-tight truncate">{{ $title }}</h1>
                        @else
                            <h1 class="text-base sm:text-xl font-bold text-slate-900 tracking-tight">SPION</h1>
                        @endisset
                    </div>

                    <!-- Right Side: Jam Digital (Ringkas di Mobile, Lengkap di Desktop) -->
                    <div class="flex items-center space-x-2 sm:space-x-4 shrink-0">
                        <!-- Jam Ringkas Mobile (< 640px) -->
                        <div class="flex sm:hidden items-center space-x-1.5 text-[11px] font-bold text-slate-700 bg-slate-100 border border-slate-200 px-2 py-1 rounded-lg">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span class="font-mono">{{ now()->format('H:i') }} WIB</span>
                        </div>

                        <!-- Jam Lengkap Desktop (>= 640px) -->
                        <div class="hidden sm:flex items-center space-x-2 text-xs font-medium text-slate-500 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-lg">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                            <span>&bull;</span>
                            <span class="font-mono text-slate-700">{{ now()->format('H:i') }} WIB</span>
                        </div>
                    </div>
                </header>

                <!-- Page Content Slot (Padding bawah memperhitungkan bilah navigasi mobile + safe area) -->
                <main class="flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto pb-[calc(5rem+env(safe-area-inset-bottom,0px))] md:pb-8">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @if ($user)
        <!-- ========================================================================= -->
        <!-- BILAH NAVIGASI BAWAH MOBILE (< 768px, FIXED BOTTOM)                     -->
        <!-- ========================================================================= -->
        <nav class="fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-200 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] md:hidden"
             style="padding-bottom: env(safe-area-inset-bottom, 0px);"
             aria-label="Navigasi Bawah Mobile">
            <div class="flex items-center justify-around px-1 h-16">
                <!-- Slot 1-4: Menu Utama Berdasarkan Peran -->
                @foreach ($nav['primary'] as $item)
                    @php
                        $isActive = request()->routeIs($item['route_is']);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       class="relative flex-1 min-w-[44px] min-h-[48px] flex flex-col items-center justify-center py-1 px-1 transition-colors {{ $isActive ? 'text-[#002060] font-bold' : 'text-slate-500 hover:text-slate-700 font-medium' }}"
                       aria-label="{{ $item['label'] }}"
                       @if ($isActive) aria-current="page" @endif>
                        @if ($isActive)
                            <span class="absolute top-0 inset-x-2 h-0.5 bg-[#F8A800] rounded-full" aria-hidden="true"></span>
                        @endif
                        <div class="w-5 h-5 mb-0.5 shrink-0 {{ $isActive ? 'text-[#002060]' : 'text-slate-500' }}">
                            {!! $item['icon'] !!}
                        </div>
                        <span class="text-[11px] leading-tight truncate max-w-full">
                            {{ $item['short_label'] }}
                        </span>
                    </a>
                @endforeach

                <!-- Slot 5: Menu Lainnya (Slide-up Panel) -->
                @php
                    $isMoreActive = collect($nav['secondary'])->contains(fn($sec) => request()->routeIs($sec['route_is']));
                @endphp
                <button type="button"
                        @click="moreOpen = true"
                        class="relative flex-1 min-w-[44px] min-h-[48px] flex flex-col items-center justify-center py-1 px-1 transition-colors {{ $isMoreActive ? 'text-[#002060] font-bold' : 'text-slate-500 hover:text-slate-700 font-medium' }}"
                        aria-label="Menu Lainnya"
                        :aria-expanded="moreOpen.toString()"
                        @if ($isMoreActive) aria-current="page" @endif>
                    @if ($isMoreActive)
                        <span class="absolute top-0 inset-x-2 h-0.5 bg-[#F8A800] rounded-full" aria-hidden="true"></span>
                    @endif
                    <div class="w-5 h-5 mb-0.5 shrink-0 {{ $isMoreActive ? 'text-[#002060]' : 'text-slate-500' }}">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </div>
                    <span class="text-[11px] leading-tight truncate max-w-full">
                        Lainnya
                    </span>
                </button>
            </div>
        </nav>

        <!-- ========================================================================= -->
        <!-- PANEL "LAINNYA" (BOTTOM SHEET SLIDE-UP DARI BAWAH)                       -->
        <!-- ========================================================================= -->
        <!-- Mobile Bottom Sheet Backdrop -->
        <div x-show="moreOpen"
             x-cloak
             @click="moreOpen = false"
             x-transition:enter="transition-opacity ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm md:hidden"
             aria-hidden="true">
        </div>

        <!-- Mobile Bottom Sheet Panel -->
        <div x-show="moreOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="translate-y-full"
             x-transition:enter-end="translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="translate-y-0"
             x-transition:leave-end="translate-y-full"
             @keydown.escape.window="moreOpen = false"
             class="fixed inset-x-0 bottom-0 z-50 max-h-[85dvh] overflow-y-auto bg-white rounded-t-3xl border-t border-slate-200 shadow-2xl p-5 md:hidden"
             style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom, 0px));"
             role="dialog"
             aria-modal="true"
             aria-label="Menu Lainnya">
            
            <!-- Drag Handle Bar -->
            <div class="w-12 h-1.5 bg-slate-200 rounded-full mx-auto mb-4" aria-hidden="true"></div>

            <!-- Sheet Header -->
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Menu Lainnya</h3>
                    <p class="text-xs text-slate-500">Fitur & Pengaturan Tambahan Akun</p>
                </div>
                <button type="button"
                        @click="moreOpen = false"
                        class="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition"
                        aria-label="Tutup menu lainnya">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Current User Badge in Sheet -->
            <div class="py-3 px-3 my-3 bg-slate-50 rounded-2xl flex items-center space-x-3 border border-slate-100">
                <div class="w-10 h-10 rounded-full bg-slate-800 text-indigo-300 font-bold flex items-center justify-center text-sm border border-slate-700">
                    {{ substr($user->name, 0, 1) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-slate-900 truncate">{{ $user->name }}</p>
                    <span class="inline-block mt-0.5 px-2 py-0.5 text-[10px] font-semibold rounded-md border {{ $badgeMobile }}">
                        {{ $badge['label'] }}
                    </span>
                </div>
            </div>

            <!-- Secondary Menu Items List -->
            <div class="space-y-1 py-1">
                @foreach ($nav['secondary'] as $item)
                    @php
                        $isActive = request()->routeIs($item['route_is']);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       class="min-h-[44px] flex items-center px-3.5 py-2.5 rounded-xl text-xs font-semibold transition {{ $isActive ? 'bg-[#002060]/10 text-[#002060] border border-[#002060]/20' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}"
                       aria-label="{{ $item['label'] }}"
                       @if ($isActive) aria-current="page" @endif>
                        <div class="w-5 h-5 me-3 shrink-0 {{ $isActive ? 'text-[#002060]' : 'text-slate-500' }}">
                            {!! $item['icon'] !!}
                        </div>
                        <span class="flex-1">{{ $item['label'] }}</span>
                        @if ($isActive)
                            <span class="w-2 h-2 rounded-full bg-[#F8A800]"></span>
                        @endif
                    </a>
                @endforeach
            </div>

            <!-- Divider & Logout Button -->
            <div class="pt-3 mt-3 border-t border-slate-100">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full min-h-[44px] flex items-center justify-center px-4 py-2.5 text-xs font-bold rounded-xl text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition"
                            aria-label="Keluar dari sistem">
                        <svg class="w-4 h-4 me-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        Keluar (Logout)
                    </button>
                </form>
            </div>
        </div>
        @endif

        @livewireScripts
    </body>
</html>
