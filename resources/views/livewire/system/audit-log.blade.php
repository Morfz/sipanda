<div class="space-y-6">

    <!-- Notifikasi Flash -->
    @if (session()->has('error'))
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 shadow-sm flex items-start space-x-3">
            <div class="w-8 h-8 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-sm font-bold text-rose-900">Pemberitahuan</h4>
                <p class="text-xs text-rose-700 mt-0.5">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    <!-- Toolbar Filter & Pencarian -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Jejak Aktivitas & Audit Trail</h3>
                <p class="text-xs text-slate-500 mt-0.5">Catatan forensik mutlak seluruh operasi data master, persetujuan, dan validasi</p>
            </div>
            <button wire:click="resetFilters" 
                    class="inline-flex items-center px-3.5 py-1.5 text-xs font-semibold rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition self-start sm:self-auto">
                <svg class="w-3.5 h-3.5 me-1.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Reset Filter
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-2 border-t border-slate-100">
            <!-- Cari Kata Kunci -->
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Cari Keterangan / Aktor</label>
                <div class="relative">
                    <input type="text" 
                           wire:model.live.debounce.300ms="search" 
                           placeholder="Ketik nama aktor atau aktivitas..."
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm pl-8">
                    <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <!-- Filter Kategori Modul -->
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Kategori Modul</label>
                <select wire:model.live="logName" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    <option value="">Semua Modul</option>
                    @foreach ($availableLogNames as $name)
                        <option value="{{ $name }}">{{ ucfirst($name) }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Tanggal Mulai -->
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Dari Tanggal</label>
                <input type="date" wire:model.live="dateFrom" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
            </div>

            <!-- Filter Tanggal Selesai -->
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                <input type="date" wire:model.live="dateTo" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
            </div>
        </div>
    </div>

    <!-- Tabel Catatan Jejak Audit -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @if ($activities->isEmpty())
            <div class="p-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h4 class="text-sm font-semibold text-slate-700">Tidak Ada Rekaman Audit</h4>
                <p class="text-xs text-slate-500 mt-1">Tidak ditemukan aktivitas log yang sesuai dengan kriteria filter yang dipilih.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-6 py-3.5">Waktu Kejadian</th>
                            <th class="px-6 py-3.5">Aktor / Pengguna</th>
                            <th class="px-6 py-3.5">Modul</th>
                            <th class="px-6 py-3.5">Jenis Tindakan</th>
                            <th class="px-6 py-3.5">Keterangan Aktivitas</th>
                            <th class="px-6 py-3.5 text-right">Rincian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($activities as $act)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <!-- Waktu -->
                                <td class="px-6 py-3.5 whitespace-nowrap text-slate-600 font-mono text-[11px]">
                                    {{ $act->created_at->translatedFormat('d M Y, H:i:s') }} {{ \App\Models\Setting::timezoneAbbr() }}
                                </td>

                                <!-- Aktor -->
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center space-x-2">
                                        <div class="w-7 h-7 rounded-full bg-slate-800 text-indigo-300 font-bold flex items-center justify-center text-[10px] shrink-0">
                                            {{ substr($act->causer?->name ?? 'S', 0, 1) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 truncate">{{ $act->causer?->name ?? 'Sistem Otomatis' }}</p>
                                            <p class="text-[10px] text-slate-500">{{ $act->causer?->username ?? 'system' }}</p>
                                        </div>
                                    </div>
                                </td>

                                <!-- Modul -->
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ ucfirst($act->log_name ?? 'umum') }}
                                    </span>
                                </td>

                                <!-- Tindakan / Event -->
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    @php
                                        $ev = strtolower($act->event ?? 'default');
                                        $badgeClass = match($ev) {
                                            'created'   => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'updated'   => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                            'deleted'   => 'bg-rose-50 text-rose-700 border-rose-200',
                                            'approved'  => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'revoked'   => 'bg-amber-50 text-amber-700 border-amber-200',
                                            'validated' => 'bg-purple-50 text-purple-700 border-purple-200',
                                            default     => 'bg-slate-100 text-slate-700 border-slate-200',
                                        };
                                    @endphp
                                    <span class="inline-block px-2.5 py-0.5 rounded-md text-[11px] font-bold border {{ $badgeClass }}">
                                        {{ strtoupper($act->event ?: 'AKSI') }}
                                    </span>
                                </td>

                                <!-- Keterangan -->
                                <td class="px-6 py-3.5 font-medium text-slate-800">
                                    {{ $act->description }}
                                </td>

                                <!-- Tombol Rincian -->
                                <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                    <button wire:click="viewDetails({{ $act->id }})" 
                                            class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition">
                                        <svg class="w-3.5 h-3.5 me-1 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        Lihat
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Paginasi -->
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $activities->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Rincian Audit Trail -->
    @if ($showDetailModal && $selectedDetail)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
             x-data
             @keydown.escape.window="$wire.closeDetailModal()">
            <div class="bg-white rounded-2xl max-w-2xl w-full border border-slate-200 shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                <!-- Header Modal -->
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Rincian Perubahan Data Forensik</h3>
                        <p class="text-xs text-slate-500 mt-0.5">ID Log: #{{ $selectedDetail['id'] }} &bull; {{ $selectedDetail['created_at'] }}</p>
                    </div>
                    <button wire:click="closeDetailModal" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Konten Modal -->
                <div class="p-6 space-y-4 overflow-y-auto">
                    <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-200 text-xs">
                        <div>
                            <span class="font-bold text-slate-500 uppercase tracking-wider text-[10px] block">Aktor Pelaksana</span>
                            <span class="font-semibold text-slate-900">{{ $selectedDetail['causer_name'] }}</span>
                            <span class="text-slate-500 block text-[11px]">{{ $selectedDetail['causer_email'] }}</span>
                        </div>
                        <div>
                            <span class="font-bold text-slate-500 uppercase tracking-wider text-[10px] block">Entitas / Modul</span>
                            <span class="font-semibold text-slate-900">{{ $selectedDetail['subject_type'] }} (#{{ $selectedDetail['subject_id'] }})</span>
                            <span class="text-slate-500 block text-[11px]">Modul: {{ ucfirst($selectedDetail['log_name']) }}</span>
                        </div>
                        <div class="col-span-2 pt-2 border-t border-slate-200">
                            <span class="font-bold text-slate-500 uppercase tracking-wider text-[10px] block">Deskripsi Aktivitas</span>
                            <span class="font-medium text-slate-800 text-xs">{{ $selectedDetail['description'] }}</span>
                        </div>
                    </div>

                    <!-- Perbandingan Nilai Lama vs Baru -->
                    @php
                        $props = $selectedDetail['properties'];
                        $oldValues = $props['old'] ?? [];
                        $newValues = $props['attributes'] ?? $props;
                    @endphp

                    @if (!empty($oldValues) || !empty($newValues))
                        <div>
                            <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2">Nilai Atribut / Data Perubahan</h4>
                            <div class="border border-slate-200 rounded-xl overflow-hidden text-xs">
                                <table class="w-full text-left">
                                    <thead class="bg-slate-100 text-slate-600 font-semibold text-[11px]">
                                        <tr>
                                            <th class="px-4 py-2">Kolom / Atribut</th>
                                            @if (!empty($oldValues))
                                                <th class="px-4 py-2 bg-rose-50 text-rose-800">Nilai Sebelum (Old)</th>
                                            @endif
                                            <th class="px-4 py-2 bg-emerald-50 text-emerald-800">Nilai Sesudah (New)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @php
                                            $allKeys = array_unique(array_merge(array_keys($oldValues), array_keys($newValues)));
                                        @endphp
                                        @foreach ($allKeys as $key)
                                            <tr class="hover:bg-slate-50">
                                                <td class="px-4 py-2 font-mono font-medium text-slate-800">{{ $key }}</td>
                                                @if (!empty($oldValues))
                                                    <td class="px-4 py-2 text-rose-700 bg-rose-50/30 font-mono text-[11px]">
                                                        {{ is_array($oldValues[$key] ?? null) ? json_encode($oldValues[$key]) : ($oldValues[$key] ?? '-') }}
                                                    </td>
                                                @endif
                                                <td class="px-4 py-2 text-emerald-700 bg-emerald-50/30 font-mono text-[11px]">
                                                    {{ is_array($newValues[$key] ?? null) ? json_encode($newValues[$key]) : ($newValues[$key] ?? '-') }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @else
                        <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 text-center text-xs text-slate-500">
                            Tidak ada perubahan nilai atribut khusus yang tersimpan pada rekaman ini.
                        </div>
                    @endif
                </div>

                <!-- Footer Modal -->
                <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end">
                    <button wire:click="closeDetailModal" 
                            class="px-4 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 transition">
                        Tutup Rincian
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
