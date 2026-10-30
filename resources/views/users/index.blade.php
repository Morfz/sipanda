<x-app-layout>
    <div x-data="{ 
        showDeleteModal: false, 
        deleteUrl: '', 
        userName: '', 
        userRole: '', 
        hasHistory: false 
    }">
        <x-slot name="header">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">Kelola Pengguna Sistem</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Manajemen akun petugas, wewenang peran, arsip, dan reset kata sandi (M1 & R2)</p>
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

        @if ($errors->has('password'))
            <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center">
                <svg class="w-5 h-5 me-2 text-rose-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span><strong>Gagal Mengonfirmasi:</strong> {{ $errors->first('password') }}</span>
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
            <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3">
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

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status Akun</label>
                    <select name="status" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 text-slate-800 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-100">
                        <option value="">Semua (Aktif & Nonaktif)</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Hanya Aktif</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Hanya Nonaktif</option>
                        <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Diarsipkan (Soft Delete)</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" 
                            class="flex-1 py-2 px-3 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                        Terapkan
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
                                $isTrashed = $user->trashed();
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition-colors {{ $isTrashed ? 'bg-amber-50/20' : (! $user->is_active ? 'bg-slate-50/40 text-slate-400' : '') }}">
                                <td class="px-5 py-4">
                                    <div class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                                        {{ $user->name }}
                                        @if ($isSelf)
                                            <span class="px-1.5 py-0.5 rounded text-[10px] bg-indigo-50 text-indigo-700 font-semibold border border-indigo-200">Anda</span>
                                        @endif
                                        @if ($isTrashed)
                                            <span class="px-1.5 py-0.5 rounded text-[10px] bg-amber-100 text-amber-800 font-semibold border border-amber-300">
                                                (Diarsipkan)
                                            </span>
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
                                    @if ($isTrashed)
                                        <span class="inline-flex items-center text-amber-700 font-semibold">
                                            <span class="w-2 h-2 rounded-full bg-amber-500 me-1.5"></span>
                                            Diarsipkan (Soft Delete)
                                        </span>
                                    @elseif ($user->is_active)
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

                                    @if (! $isTrashed && $user->must_change_password)
                                        <div class="text-[10px] text-amber-600 font-semibold mt-0.5">
                                            * Wajib ganti sandi
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        @if ($isTrashed)
                                            <!-- Aksi untuk akun terarsip: Pulihkan (khusus Super Admin) -->
                                            @if (auth()->user()->hasRole(\App\Enums\UserRole::SUPER_ADMIN->value))
                                                <form method="POST" action="{{ route('users.restore', $user->id) }}" class="inline"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin memulihkan akun {{ $user->name }} dari status arsip? Akun akan diaktifkan kembali.');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" 
                                                            class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-semibold text-xs transition">
                                                        Pulihkan
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-[11px] text-slate-400 italic">Hanya Super Admin</span>
                                            @endif
                                        @else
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

                                                <!-- Tombol Hapus / Arsipkan Akun (B.1 & B.2) -->
                                                @can('delete', $user)
                                                    <button type="button" 
                                                            @click="showDeleteModal = true; 
                                                                    deleteUrl = '{{ route('users.destroy', $user) }}'; 
                                                                    userName = '{{ addslashes($user->name) }}'; 
                                                                    userRole = '{{ $roleEnum ? $roleEnum->label() : ($userRole ?? '-') }}'; 
                                                                    hasHistory = {{ $user->hasHistory() ? 'true' : 'false' }};"
                                                            class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold text-xs transition">
                                                        Hapus
                                                    </button>
                                                @endcan
                                            @else
                                                <!-- Protected Super Admin Badge -->
                                                <span class="inline-flex items-center px-2 py-1 rounded-md text-[11px] bg-slate-100 text-slate-500 font-medium italic">
                                                    <svg class="w-3.5 h-3.5 me-1 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                    </svg>
                                                    Dilindungi
                                                </span>
                                            @endif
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

        <!-- Modal Dialog Konfirmasi Hapus / Arsipkan Akun (B.1 & B.3) -->
        <div x-show="showDeleteModal" 
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.away="showDeleteModal = false" 
                 class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 transform transition-all">
                
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0"
                         :class="hasHistory ? 'bg-amber-100 text-amber-600' : 'bg-rose-100 text-rose-600'">
                        <template x-if="hasHistory">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                            </svg>
                        </template>
                        <template x-if="!hasHistory">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </template>
                    </div>

                    <div class="flex-1">
                        <h3 class="text-base font-bold text-slate-900" x-text="hasHistory ? 'Konfirmasi Pengarsipan Akun' : 'Konfirmasi Penghapusan Permanen'"></h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Target Akun: <span class="font-bold text-slate-800" x-text="userName"></span> (<span class="font-semibold text-slate-600" x-text="userRole"></span>)
                        </p>
                    </div>
                </div>

                <!-- Keterangan Jenis Tindakan Sesuai Deteksi Riwayat (B.1) -->
                <div class="mt-4 p-3.5 rounded-xl border text-xs leading-relaxed"
                     :class="hasHistory ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-rose-50 border-rose-200 text-rose-900'">
                    <template x-if="hasHistory">
                        <div>
                            <div class="font-bold mb-1 flex items-center gap-1.5 text-amber-800">
                                <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Tindakan: AKUN AKAN DIARSIPKAN (Soft Delete)
                            </div>
                            Akun ini memiliki riwayat data operasional (pemindaian di pos P2U, validasi harian, persetujuan HP, atau pencatatan aktivitas). Sesuai standar audit SPION, akun ini akan <strong>dinonaktifkan dan diarsipkan</strong> agar integritas jejak audit dan log transaksi tetap utuh. Seluruh sesi login akun akan segera diakhiri.
                        </div>
                    </template>
                    <template x-if="!hasHistory">
                        <div>
                            <div class="font-bold mb-1 flex items-center gap-1.5 text-rose-800">
                                <svg class="w-4 h-4 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                Tindakan: AKUN AKAN DIHAPUS PERMANEN
                            </div>
                            Akun ini <strong>belum memiliki riwayat operasional apa pun</strong> pada sistem SPION. Akun akan <strong>dihapus secara permanen</strong> dari basis data. Seluruh sesi login akun ini akan segera diakhiri.
                        </div>
                    </template>
                </div>

                <!-- Form Konfirmasi Kata Sandi Pelaku (B.3) -->
                <form :action="deleteUrl" method="POST" class="mt-4 space-y-4">
                    @csrf
                    @method('DELETE')

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Konfirmasi Kata Sandi Anda (Pelaku) <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" 
                               name="password" 
                               required 
                               placeholder="Ketik kata sandi akun Anda saat ini..." 
                               class="w-full text-xs rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-800 focus:border-rose-500 focus:ring-1 focus:ring-rose-200">
                        <p class="text-[11px] text-slate-500 mt-1">
                            Demi keamanan sistem, masukkan kata sandi Anda saat ini untuk memverifikasi tindakan penghapusan/pengarsipan ini.
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" 
                                @click="showDeleteModal = false"
                                class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition">
                            Batal
                        </button>
                        <button type="submit" 
                                :class="hasHistory ? 'bg-amber-600 hover:bg-amber-700' : 'bg-rose-600 hover:bg-rose-700'"
                                class="px-4 py-2 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                            <span x-text="hasHistory ? 'Konfirmasi Arsipkan' : 'Konfirmasi Hapus Permanen'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
