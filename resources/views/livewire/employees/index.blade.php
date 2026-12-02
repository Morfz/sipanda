<div>
    {{-- Header Halaman --}}
    <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-lg shadow-sm shadow-indigo-200">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Master Data Pegawai Lapas</h1>
                    <p class="text-sm font-medium text-slate-500">
                        Manajemen data personel, unit kerja, verifikasi foto, dan impor massal Excel/CSV
                    </p>
                </div>
            </div>
        </div>

        {{-- Tombol Aksi Utama --}}
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('employees.template') }}" 
               class="inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 shadow-sm transition">
                <svg class="w-4 h-4 me-1.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                Unduh Format Excel
            </a>

            <button type="button" 
                    wire:click="openImportModal"
                    class="inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 shadow-sm transition">
                <svg class="w-4 h-4 me-1.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                </svg>
                Impor Excel / CSV
            </button>

            <button type="button" 
                    wire:click="openCreateModal"
                    class="inline-flex items-center px-4 py-2 text-xs font-semibold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shadow-indigo-300 transition">
                <svg class="w-4 h-4 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Tambah Pegawai
            </button>
        </div>
    </div>

    {{-- Kartu Ringkasan Statistik --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Total Pegawai</span>
                <span class="text-2xl font-black text-slate-900">{{ number_format($totalEmployees, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 block mt-0.5">Personel terdaftar</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center font-bold">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Pegawai Aktif</span>
                <span class="text-2xl font-black text-emerald-600">{{ number_format($totalActive, 0, ',', '.') }}</span>
                <span class="text-xs text-emerald-700 block mt-0.5">Izin akses scan berlaku</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Pegawai Nonaktif</span>
                <span class="text-2xl font-black text-rose-600">{{ number_format($totalInactive, 0, ',', '.') }}</span>
                <span class="text-xs text-rose-700 block mt-0.5">Akses scan ditolak</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
        </div>
    </div>

    {{-- Pesan Kilas (Flash Notification) --}}
    @if ($flashMessage)
        <div class="mb-6 p-4 rounded-xl border flex items-center justify-between transition-all {{ $flashType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : ($flashType === 'error' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-indigo-50 border-indigo-200 text-indigo-800') }}">
            <div class="flex items-center space-x-3">
                @if ($flashType === 'success')
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                @elseif ($flashType === 'error')
                    <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                @else
                    <svg class="w-5 h-5 text-indigo-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                @endif
                <span class="text-sm font-semibold">{{ $flashMessage }}</span>
            </div>
            <button type="button" wire:click="dismissFlash" class="text-slate-400 hover:text-slate-600 p-1">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    {{-- Filter & Kontrol Pencarian --}}
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm mb-6">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            {{-- Input Pencarian --}}
            <div class="md:col-span-5 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" 
                       wire:model.live.debounce.300ms="search"
                       placeholder="Cari nama lengkap atau NIP pegawai..."
                       class="w-full pl-10 pr-4 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
            </div>

            {{-- Filter Unit / Seksi --}}
            <div class="md:col-span-3">
                <select wire:model.live="filterUnit"
                        class="w-full py-2 px-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    <option value="">Semua Unit Kerja</option>
                    @foreach ($availableUnits as $u)
                        <option value="{{ $u }}">{{ $u }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Status --}}
            <div class="md:col-span-2">
                <select wire:model.live="filterStatus"
                        class="w-full py-2 px-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    <option value="">Semua Status</option>
                    <option value="1">Aktif Saja</option>
                    <option value="0">Nonaktif Saja</option>
                </select>
            </div>

            {{-- Baris per Halaman --}}
            <div class="md:col-span-2">
                <select wire:model.live="perPage"
                        class="w-full py-2 px-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    <option value="10">10 baris</option>
                    <option value="25">25 baris</option>
                    <option value="50">50 baris</option>
                </select>
            </div>
        </div>
    </div>

    {{-- Tabel Master Data Pegawai --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Pegawai</th>
                        <th class="px-5 py-3.5">NIP</th>
                        <th class="px-5 py-3.5">Jabatan</th>
                        <th class="px-5 py-3.5">Unit Kerja</th>
                        <th class="px-5 py-3.5">No. Kontak</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($employees as $emp)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            {{-- Foto & Nama --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center space-x-3.5">
                                    @if ($emp->photo_url)
                                        <img src="{{ $emp->photo_url }}" 
                                             alt="{{ $emp->full_name }}" 
                                             class="w-10 h-10 rounded-full object-cover border border-slate-200 shadow-sm flex-shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center text-xs border border-indigo-200 flex-shrink-0">
                                            {{ $emp->initials }}
                                        </div>
                                    @endif
                                    <div>
                                        <span class="font-bold text-slate-900 block leading-tight">{{ $emp->full_name }}</span>
                                        <span class="text-xs text-slate-400 block mt-0.5">ID: #{{ $emp->id }}</span>
                                    </div>
                                </div>
                            </td>

                            {{-- NIP --}}
                            <td class="px-5 py-4">
                                <span class="font-mono text-xs font-semibold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">
                                    {{ $emp->nip }}
                                </span>
                            </td>

                            {{-- Jabatan --}}
                            <td class="px-5 py-4 font-medium text-slate-800">
                                {{ $emp->position }}
                            </td>

                            {{-- Unit Kerja --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                    {{ $emp->unit }}
                                </span>
                            </td>

                            {{-- Nomor HP --}}
                            <td class="px-5 py-4 text-xs font-mono text-slate-600">
                                {{ $emp->phone_number ?: '-' }}
                            </td>

                            {{-- Status Aktif / Nonaktif Toggle --}}
                            <td class="px-5 py-4 text-center">
                                <button type="button" 
                                        wire:click="toggleStatus({{ $emp->id }})"
                                        wire:loading.attr="disabled"
                                        title="Klik untuk mengalihkan status aktif/nonaktif"
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold transition {{ $emp->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full me-1.5 {{ $emp->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    {{ $emp->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>

                            {{-- Tombol Aksi --}}
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex items-center space-x-1.5">
                                    <button type="button" 
                                            wire:click="openEditModal({{ $emp->id }})"
                                            class="p-1.5 text-indigo-600 hover:text-indigo-800 hover:bg-indigo-50 rounded-lg transition"
                                            title="Ubah Data Pegawai">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>

                                    <button type="button" 
                                            wire:click="confirmDelete({{ $emp->id }})"
                                            class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition"
                                            title="Hapus Pegawai (Soft Delete)">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                <div class="max-w-sm mx-auto">
                                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <p class="font-bold text-slate-700">Tidak ada data pegawai yang sesuai</p>
                                    <p class="text-xs text-slate-400 mt-1">Coba ubah kata kunci pencarian atau bersihkan filter unit/status.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Navigasi Paginasi --}}
        @if ($employees->hasPages())
            <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $employees->links() }}
            </div>
        @endif
    </div>

    {{-- ========================================================================= --}}
    {{-- MODAL TAMBAH / UBAH PEGAWAI --}}
    {{-- ========================================================================= --}}
    @if ($showFormModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
                     wire:click="$set('showFormModal', false)"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200">
                    <form wire:submit.prevent="saveEmployee">
                        <div class="bg-white px-6 pt-6 pb-4">
                            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                                <div>
                                    <h3 class="text-lg font-bold text-slate-900" id="modal-title">
                                        {{ $employeeId ? 'Ubah Data Pegawai' : 'Tambah Pegawai Baru' }}
                                    </h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Lengkapi identitas resmi pegawai {{ \App\Models\Setting::institutionName() }}</p>
                                </div>
                                <button type="button" 
                                        wire:click="$set('showFormModal', false)" 
                                        class="text-slate-400 hover:text-slate-600 p-1">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <div class="space-y-4">
                                {{-- NIP --}}
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        NIP (Nomor Induk Pegawai) <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" 
                                           wire:model="nip"
                                           placeholder="Contoh: 198501152010011002"
                                           class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('nip') border-rose-300 bg-rose-50/30 @enderror">
                                    @error('nip')
                                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Nama Lengkap --}}
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Nama Lengkap & Gelar <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" 
                                           wire:model="full_name"
                                           placeholder="Contoh: Budi Santoso, S.H."
                                           class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('full_name') border-rose-300 bg-rose-50/30 @enderror">
                                    @error('full_name')
                                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Jabatan & Unit Kerja --}}
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                            Jabatan <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="text" 
                                               wire:model="position"
                                               placeholder="Contoh: Petugas P2U"
                                               class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('position') border-rose-300 bg-rose-50/30 @enderror">
                                        @error('position')
                                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                            Unit Kerja / Seksi <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="text" 
                                               wire:model="unit"
                                               list="unit-options"
                                               placeholder="Pilih / ketik unit..."
                                               class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('unit') border-rose-300 bg-rose-50/30 @enderror">
                                        <datalist id="unit-options">
                                            @foreach ($availableUnits as $u)
                                                <option value="{{ $u }}">
                                            @endforeach
                                        </datalist>
                                        @error('unit')
                                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                {{-- Nomor Telepon --}}
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Nomor Kontak (WhatsApp / HP)
                                    </label>
                                    <input type="text" 
                                           wire:model="phone_number"
                                           placeholder="Contoh: 081234567890 (opsional)"
                                           class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>

                                {{-- Unggah Foto Pegawai --}}
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Foto Resmi Pegawai (Untuk Verifikasi Layar Scan P2U)
                                    </label>
                                    
                                    <div class="flex items-center space-x-4 p-3 bg-slate-50 border border-slate-200 rounded-xl">
                                        {{-- Pratinjau Foto --}}
                                        <div class="relative w-16 h-16 rounded-xl overflow-hidden bg-slate-200 border border-slate-300 flex-shrink-0 flex items-center justify-center">
                                            @if ($photo)
                                                <img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau" class="w-full h-full object-cover">
                                            @elseif ($existingPhoto && Storage::disk('public')->exists($existingPhoto))
                                                <img src="{{ Storage::disk('public')->url($existingPhoto) }}" alt="Foto Pegawai" class="w-full h-full object-cover">
                                            @else
                                                <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                </svg>
                                            @endif
                                            
                                            <div wire:loading wire:target="photo" class="absolute inset-0 bg-slate-900/60 flex items-center justify-center">
                                                <svg class="w-5 h-5 text-white animate-spin" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                                                </svg>
                                            </div>
                                        </div>

                                        <div class="flex-1">
                                            <input type="file" 
                                                   wire:model="photo" 
                                                   accept="image/*"
                                                   class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                                            <p class="text-[11px] text-slate-400 mt-1">Format: JPG, PNG, WEBP (Maksimal 2 MB).</p>
                                        </div>
                                    </div>
                                    @error('photo')
                                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Status Aktif Checkbox --}}
                                <div class="pt-2">
                                    <label class="inline-flex items-center cursor-pointer">
                                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                        <span class="ms-2 text-xs font-bold text-slate-700">Status Pegawai Aktif (Dapat memindai QR di Pos P2U)</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="bg-slate-50 px-6 py-4 flex items-center justify-end space-x-2 border-t border-slate-100">
                            <button type="button" 
                                    wire:click="$set('showFormModal', false)"
                                    class="px-4 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" 
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center px-4 py-2 text-xs font-semibold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shadow-indigo-300 transition">
                                <span wire:loading.remove wire:target="saveEmployee">Simpan Pegawai</span>
                                <span wire:loading wire:target="saveEmployee">Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL IMPOR EXCEL / CSV --}}
    {{-- ========================================================================= --}}
    @if ($showImportModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
                     wire:click="$set('showImportModal', false)"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200">
                    <form wire:submit.prevent="processImport">
                        <div class="bg-white px-6 pt-6 pb-4">
                            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                                <div>
                                    <h3 class="text-lg font-bold text-slate-900">
                                        Impor Massal Data Pegawai
                                    </h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Unggah berkas Excel (.xlsx, .xls) atau CSV hasil ekspor Google Form</p>
                                </div>
                                <button type="button" 
                                        wire:click="$set('showImportModal', false)" 
                                        class="text-slate-400 hover:text-slate-600 p-1">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <div class="space-y-4">
                                <div class="p-4 bg-indigo-50/70 rounded-2xl border border-indigo-100 text-xs text-indigo-950 space-y-3">
                                    <div class="flex items-center justify-between pb-2 border-b border-indigo-200/60">
                                        <span class="font-bold text-indigo-900 flex items-center gap-1.5">
                                            <svg class="w-4 h-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            3 Langkah Mudah Impor Data Pegawai:
                                        </span>
                                        <a href="{{ route('employees.template') }}" class="font-extrabold text-indigo-700 hover:text-indigo-900 inline-flex items-center bg-white px-2.5 py-1 rounded-lg border border-indigo-200 shadow-xs hover:bg-indigo-50 transition">
                                            <svg class="w-3.5 h-3.5 me-1 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                            Unduh Format Excel
                                        </a>
                                    </div>
                                    <ol class="space-y-1.5 text-indigo-900/90 pl-1">
                                        <li class="flex items-start gap-2">
                                            <span class="w-4 h-4 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">1</span>
                                            <span><strong>Unduh format Excel rujukan</strong> melalui tombol di atas agar susunan kolom sesuai standar.</span>
                                        </li>
                                        <li class="flex items-start gap-2">
                                            <span class="w-4 h-4 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">2</span>
                                            <span>Buka file Excel, lalu isi data pegawai: <span class="font-mono font-bold bg-white px-1 rounded border border-indigo-200">NIP</span> (wajib unik), <span class="font-mono font-bold bg-white px-1 rounded border border-indigo-200">Nama</span>, <span class="font-mono font-bold bg-white px-1 rounded border border-indigo-200">Jabatan</span>, dan <span class="font-mono font-bold bg-white px-1 rounded border border-indigo-200">Unit</span>.</span>
                                        </li>
                                        <li class="flex items-start gap-2">
                                            <span class="w-4 h-4 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">3</span>
                                            <span>Pilih berkas Excel yang sudah diisi di bawah, lalu klik <strong>Mulai Impor Data</strong>.</span>
                                        </li>
                                    </ol>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Pilih Berkas Excel / CSV <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="file" 
                                           wire:model="importFile"
                                           accept=".xlsx,.xls,.csv"
                                           class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer border border-slate-200 rounded-xl p-2 bg-slate-50">
                                    @error('importFile')
                                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="bg-slate-50 px-6 py-4 flex items-center justify-end space-x-2 border-t border-slate-100">
                            <button type="button" 
                                    wire:click="$set('showImportModal', false)"
                                    class="px-4 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" 
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center px-4 py-2 text-xs font-semibold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shadow-indigo-300 transition">
                                <span wire:loading.remove wire:target="processImport">Mulai Impor Data</span>
                                <span wire:loading wire:target="processImport">Sedang Memproses...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL HASIL & LAPORAN IMPOR --}}
    {{-- ========================================================================= --}}
    @if ($showResultModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
                     wire:click="closeResultModal"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200">
                    <div class="bg-white px-6 pt-6 pb-4">
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">
                                    Laporan Hasil Impor Data Pegawai
                                </h3>
                                <p class="text-xs text-slate-500 mt-0.5">Ringkasan status baris yang berhasil dan gagal diproses</p>
                            </div>
                            <button type="button" wire:click="closeResultModal" class="text-slate-400 hover:text-slate-600 p-1">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {{-- Ringkasan Jumlah Sukses vs Gagal --}}
                        <div class="grid grid-cols-2 gap-3 mb-5">
                            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-center">
                                <span class="text-2xl font-black text-emerald-700 block">{{ $importSuccessCount }}</span>
                                <span class="text-xs font-semibold text-emerald-800">Baris Berhasil Disimpan</span>
                            </div>
                            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-center">
                                <span class="text-2xl font-black text-rose-700 block">{{ count($importErrors) }}</span>
                                <span class="text-xs font-semibold text-rose-800">Baris Gagal / Dilewati</span>
                            </div>
                        </div>

                        {{-- Rincian Baris yang Gagal --}}
                        @if (!empty($importErrors))
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                                    Rincian Baris Gagal (Wajib Diperiksa):
                                </h4>
                                <div class="max-h-60 overflow-y-auto border border-slate-200 rounded-xl overflow-hidden">
                                    <table class="w-full text-left text-xs text-slate-600">
                                        <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                            <tr>
                                                <th class="px-3 py-2 text-center w-12">Baris</th>
                                                <th class="px-3 py-2">NIP</th>
                                                <th class="px-3 py-2">Nama</th>
                                                <th class="px-3 py-2">Alasan Kegagalan</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($importErrors as $err)
                                                <tr class="hover:bg-rose-50/50">
                                                    <td class="px-3 py-2 text-center font-mono font-bold text-slate-500">
                                                        #{{ $err['row'] }}
                                                    </td>
                                                    <td class="px-3 py-2 font-mono font-semibold text-slate-700">
                                                        {{ $err['nip'] }}
                                                    </td>
                                                    <td class="px-3 py-2 font-medium text-slate-800">
                                                        {{ $err['name'] }}
                                                    </td>
                                                    <td class="px-3 py-2 text-rose-700 font-medium">
                                                        {{ $err['reason'] }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @else
                            <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-200 text-center text-xs font-medium text-emerald-800">
                                Seluruh data pada berkas berhasil diimpor tanpa ada kesalahan baris!
                            </div>
                        @endif
                    </div>

                    <div class="bg-slate-50 px-6 py-4 flex items-center justify-end border-t border-slate-100">
                        <button type="button" 
                                wire:click="closeResultModal"
                                class="px-4 py-2 text-xs font-semibold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
                            Tutup Laporan & Lihat Data
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL KONFIRMASI HAPUS PEGAWAI --}}
    {{-- ========================================================================= --}}
    @if ($showDeleteModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
                     wire:click="$set('showDeleteModal', false)"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-200">
                    <div class="bg-white p-6">
                        <div class="flex items-start space-x-3.5">
                            <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Hapus Pegawai?</h3>
                                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                    Apakah Anda yakin ingin menghapus data pegawai <strong class="text-slate-800">{{ $deletingEmployeeName }}</strong>?
                                </p>
                                <p class="text-[11px] text-slate-400 mt-2 bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                                    Data ini menggunakan mekanisme <em>Soft Delete</em> (riwayat scan dan log tetap terjaga untuk bukti audit kepatuhan).
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-50 px-6 py-3.5 flex items-center justify-end space-x-2 border-t border-slate-100">
                        <button type="button" 
                                wire:click="$set('showDeleteModal', false)"
                                class="px-4 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition">
                            Batal
                        </button>
                        <button type="button" 
                                wire:click="deleteEmployee"
                                class="px-4 py-2 text-xs font-semibold rounded-xl text-white bg-rose-600 hover:bg-rose-700 shadow-sm transition">
                            Ya, Hapus Pegawai
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
