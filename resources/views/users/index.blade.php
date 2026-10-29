<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">Kelola Pengguna Sistem</h1>
                <p class="text-xs text-slate-500 mt-0.5">Manajemen akun petugas, wewenang peran, aktivasi, dan reset kata sandi (M1)</p>
            </div>
            <div>
                <a href="{{ route('users.create') }}" 
                   class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                    <svg class="w-4 h-4 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Pengguna Baru
                </a>
            </div>
        </div>
    </x-slot>

    <!-- Flash Status / Alert -->
    @if (session('status'))
        <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center">
            <svg class="w-5 h-5 me-2 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center">
            <svg class="w-5 h-5 me-2 text-rose-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if (session('temp_password'))
        <div class="mb-6 p-4 rounded-xl bg-amber-50 border-2 border-amber-300 text-amber-900 shadow-sm">
            <div class="flex items-start">
                <svg class="w-6 h-6 me-3 text-amber-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
                <div class="flex-1">
                    <h3 class="text-sm font-bold text-amber-900">Kata Sandi Sementara untuk {{ session('reset_user_name') }}</h3>
                    <p class="text-xs text-amber-700 mt-0.5">Sampaikan kata sandi berikut kepada petugas terkait. Petugas wajib mengganti kata sandi ini saat login berikutnya.</p>
                    <div class="mt-2.5 inline-flex items-center px-3.5 py-1.5 rounded-lg bg-white border border-amber-300 font-mono text-sm font-bold text-slate-800 select-all">
                        {{ session('temp_password') }}
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Filter & Pencarian -->
    <div class="mb-6 p-4 bg-white border border-slate-200/80 rounded-2xl shadow-sm">
        <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Nama / Email / NIP</label>
                <input type="text" 
                       name="search" 
                       value="{{ request('search') }}" 
                       placeholder="Ketik nama, email, username, atau NIP..." 
                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 text-slate-800 placeholder-slate-400 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-100">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Filter Peran</label>
                <select name="role" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 text-slate-800 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-100">
                    <option value="">Semua Peran</option>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption->value }}" {{ request('role') === $roleOption->value ? 'selected' : '' }}>
                            {{ $roleOption->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" 
                        class="flex-1 py-2 px-3 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                    Terapkan Filter
                </button>
                @if (request()->hasAny(['search', 'role', 'status']))
                    <a href="{{ route('users.index') }}" 
                       class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Pengguna -->
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Nama & Identitas</th>
                        <th class="px-5 py-3.5">Email</th>
                        <th class="px-5 py-3.5">Peran (Role)</th>
                        <th class="px-5 py-3.5">Status Akun</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        @php
                            $userRole = $user->roles->first()?->name;
                            $roleEnum = $userRole ? \App\Enums\UserRole::tryFrom($userRole) : null;
                            $isSuperAdminTarget = $user->hasRole(\App\Enums\UserRole::SUPER_ADMIN->value);
                            $isSelf = $user->id === auth()->id();
                            $canManageThisUser = auth()->user()->hasRole(\App\Enums\UserRole::SUPER_ADMIN->value) || ! $isSuperAdminTarget;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors {{ ! $user->is_active ? 'bg-slate-50/40 text-slate-400' : '' }}">
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                                    {{ $user->name }}
                                    @if ($isSelf)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] bg-indigo-50 text-indigo-700 font-semibold border border-indigo-200">Anda</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-3 font-mono">
                                    @if ($user->username)
                                        <span>@ {{ $user->username }}</span>
                                    @endif
                                    @if ($user->nip)
                                        <span>NIP: {{ $user->nip }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 font-mono text-[11px]">
                                {{ $user->email }}
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-semibold border
                                    @if ($userRole === 'super_admin') bg-rose-50 text-rose-700 border-rose-200
                                    @elseif ($userRole === 'admin_spion') bg-indigo-50 text-indigo-700 border-indigo-200
                                    @elseif ($userRole === 'petugas_p2u') bg-amber-50 text-amber-800 border-amber-200
                                    @elseif ($userRole === 'validator') bg-purple-50 text-purple-700 border-purple-200
                                    @elseif ($userRole === 'pimpinan') bg-sky-50 text-sky-700 border-sky-200
                                    @else bg-slate-50 text-slate-700 border-slate-200
                                    @endif">
                                    {{ $roleEnum ? $roleEnum->label() : ($userRole ?? 'Belum ada peran') }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($user->is_active)
                                    <span class="inline-flex items-center text-emerald-700 font-semibold">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 me-1.5"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center text-rose-600 font-semibold">
                                        <span class="w-2 h-2 rounded-full bg-rose-500 me-1.5"></span>
                                        Nonaktif
                                    </span>
                                @endif

                                @if ($user->must_change_password)
                                    <div class="text-[10px] text-amber-600 font-semibold mt-0.5">
                                        * Wajib ganti sandi
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    @if ($canManageThisUser)
                                        <!-- Edit Data -->
                                        <a href="{{ route('users.edit', $user) }}" 
                                           class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition">
                                            Edit
                                        </a>

                                        <!-- Reset Password -->
                                        <form method="POST" action="{{ route('users.reset-password', $user) }}" class="inline" 
                                              onsubmit="return confirm('Apakah Anda yakin ingin mereset kata sandi petugas {{ $user->name }}? Petugas akan diberikan kata sandi sementara dan diwajibkan menggantinya saat login.');">
                                            @csrf
                                            <button type="submit" 
                                                    class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-semibold text-xs transition">
                                                Reset Sandi
                                            </button>
                                        </form>

                                        <!-- Toggle Status Aktif/Nonaktif -->
                                        @if (! $isSelf)
                                            <form method="POST" action="{{ route('users.toggle-status', $user) }}" class="inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin {{ $user->is_active ? 'menonaktifkan' : 'mengaktifkan' }} akun petugas {{ $user->name }}?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" 
                                                        class="px-2.5 py-1.5 rounded-lg font-semibold text-xs transition border {{ $user->is_active ? 'bg-rose-50 hover:bg-rose-100 text-rose-700 border-rose-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' }}">
                                                    {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <!-- Protected Super Admin Badge -->
                                        <span class="inline-flex items-center px-2 py-1 rounded-md text-[11px] bg-slate-100 text-slate-500 font-medium italic">
                                            <svg class="w-3.5 h-3.5 me-1 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                            </svg>
                                            Dilindungi
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-400 text-sm">
                                Tidak ada data pengguna yang sesuai dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-4 border-t border-slate-200/80">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
