<div class="py-6 sm:py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    <!-- Header & Action Row -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
        <div>
            <div class="inline-flex items-center space-x-2 px-2.5 py-1 rounded-md bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-semibold mb-2">
                <span>Modul M5 &bull; Audit Trail Tak Terubah (Append-Only)</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Log Keluar-Masuk & Anomali P2U</h1>
            <p class="text-sm text-slate-500 mt-1">
                Catatan historis seluruh aktivitas pemindaian barcode pos P2U, hasil pemeriksaan fisik, dan deteksi otomatis anomali.
            </p>
        </div>

        <div class="flex items-center space-x-3">
            <button wire:click="exportExcel"
                    wire:loading.attr="disabled"
                    type="button"
                    class="inline-flex items-center space-x-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-sm transition disabled:opacity-50">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span wire:loading.remove wire:target="exportExcel">Ekspor Excel (.xlsx)</span>
                <span wire:loading wire:target="exportExcel">Mengunduh...</span>
            </button>
        </div>
    </div>

    <!-- Filter Bar Card -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            
            <!-- Pencarian Bebas -->
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Cari Pegawai / HP / QR</label>
                <div class="relative">
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Nama, NIP, Merek, QR..."
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    @if($search)
                        <button wire:click="$set('search', '')" class="absolute right-2.5 top-2.5 text-slate-400 hover:text-slate-600 text-xs">
                            &times;
                        </button>
                    @endif
                </div>
            </div>

            <!-- Filter Arah -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Arah</label>
                <select wire:model.live="direction" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    <option value="">Semua Arah</option>
                    <option value="IN">Masuk (IN)</option>
                    <option value="OUT">Keluar (OUT)</option>
                </select>
            </div>

            <!-- Filter Anomali -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Status Anomali</label>
                <select wire:model.live="anomaly" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    <option value="">Semua Status</option>
                    <option value="NONE">Hanya Normal (Nihil)</option>
                    <option value="ANY">Ada Anomali (Semua)</option>
                    @foreach($anomalies as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Unit -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Unit Kerja</label>
                <select wire:model.live="unit" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    <option value="">Semua Unit</option>
                    @foreach($units as $u)
                        <option value="{{ $u }}">{{ $u }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Petugas P2U -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Petugas Scan</label>
                <select wire:model.live="officerId" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    <option value="">Semua Petugas</option>
                    @foreach($officers as $officer)
                        <option value="{{ $officer->id }}">{{ $officer->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Rentang Tanggal & Tombol Reset -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-semibold text-slate-600">Rentang Tanggal:</span>
                <input type="date" wire:model.live="startDate" class="text-xs rounded-lg border-slate-300 shadow-sm py-1">
                <span class="text-slate-400">s/d</span>
                <input type="date" wire:model.live="endDate" class="text-xs rounded-lg border-slate-300 shadow-sm py-1">
            </div>

            <div class="flex items-center space-x-2">
                <button wire:click="resetFilters" type="button" class="text-slate-500 hover:text-slate-700 font-medium underline">
                    Reset Semua Filter
                </button>
            </div>
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px] text-center">
                        <th class="py-3.5 px-3 text-center w-24 whitespace-nowrap">Waktu</th>
                        <th class="py-3.5 px-2 text-center w-20 whitespace-nowrap">Arah</th>
                        <th class="py-3.5 px-4 text-center">Pegawai & Unit</th>
                        <th class="py-3.5 px-3 text-center">Perangkat HP</th>
                        <th class="py-3.5 px-2 text-center w-20 whitespace-nowrap hidden sm:table-cell">Hasil Fisik</th>
                        <th class="py-3.5 px-3 text-center">Anomali / Status</th>
                        <th class="py-3.5 px-3 text-center hidden lg:table-cell max-w-[130px]">Petugas</th>
                        <th class="py-3.5 px-4 text-center w-44 whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr wire:click="showDetails({{ $log->id }})" 
                            title="Klik untuk melihat rincian log scan"
                            class="hover:bg-indigo-50/60 transition-colors cursor-pointer group {{ $log->hasAnomaly() ? 'bg-amber-50/25' : '' }}">
                            <!-- Waktu Scan -->
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <span class="font-mono font-bold text-slate-800">{{ $log->scanned_at->format('H:i:s') }}</span>
                                <div class="text-[10px] text-slate-500 font-mono">{{ $log->scanned_at->format('d/m/Y') }}</div>
                            </td>

                            <!-- Arah -->
                            <td class="py-3 px-2 text-center whitespace-nowrap">
                                @if($log->direction?->value === 'IN')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        &darr; MASUK
                                    </span>
                                @elseif($log->direction?->value === 'OUT')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-black bg-blue-100 text-blue-800 border border-blue-300">
                                        &uarr; KELUAR
                                    </span>
                                @else
                                    <span class="text-slate-400 font-mono">-</span>
                                @endif
                            </td>

                            <!-- Pegawai & Unit -->
                            <td class="py-3 px-4">
                                @if($log->employee)
                                    <div class="font-bold text-slate-900 group-hover:text-indigo-600 transition">{{ $log->employee->full_name }}</div>
                                    <div class="text-[11px] text-slate-500 flex items-center space-x-1 mt-0.5">
                                        <span class="font-mono">{{ $log->employee->nip }}</span>
                                        <span>&bull;</span>
                                        <span class="font-semibold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-100">{{ $log->employee->unit }}</span>
                                    </div>
                                @else
                                    <span class="italic text-rose-600 font-mono text-xs">
                                        {{ $log->raw_token ? 'Token: ' . $log->raw_token : 'Pegawai Tidak Terdaftar' }}
                                    </span>
                                @endif
                            </td>

                            <!-- Perangkat HP -->
                            <td class="py-3 px-3">
                                @if($log->phone)
                                    <div class="font-medium text-slate-800">{{ $log->phone->brand }} {{ $log->phone->model }}</div>
                                    <div class="text-[10px] font-mono text-slate-400">IMEI: {{ $log->phone->imei ?? '-' }}</div>
                                @else
                                    <span class="text-slate-400 italic">-</span>
                                @endif
                            </td>

                            <!-- Hasil Fisik -->
                            <td class="py-3 px-2 text-center whitespace-nowrap hidden sm:table-cell">
                                @if($log->inspection_result?->value === 'OK')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">
                                        OK
                                    </span>
                                @elseif($log->inspection_result?->value === 'FLAGGED')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                        Ditandai
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- Anomali / Status -->
                            <td class="py-3 px-3">
                                @if($log->hasAnomaly())
                                    <div class="flex items-center space-x-1">
                                        <div class="inline-flex items-center space-x-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                            <svg class="w-3 h-3 text-amber-700" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                            </svg>
                                            <span>{{ $log->anomaly_type->label() }}</span>
                                        </div>
                                        @if($log->violation)
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $log->violation->isOpen() ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                                {{ $log->violation->isOpen() ? 'Terbuka' : 'Ditangani' }}
                                            </span>
                                        @endif
                                    </div>
                                    @if($log->notes)
                                        <p class="text-[11px] text-slate-600 mt-0.5 italic">"{{ Str::limit($log->notes, 28) }}"</p>
                                    @endif
                                @else
                                    <span class="text-emerald-700 font-semibold text-[11px] flex items-center space-x-1">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        <span>Normal</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Petugas -->
                            <td class="py-3 px-3 hidden lg:table-cell whitespace-nowrap text-slate-600 truncate max-w-[130px]" title="{{ $log->scanner ? ($log->scanner->trashed() ? $log->scanner->name . ' (diarsipkan)' : $log->scanner->name) : 'Sistem Otomatis' }}">
                                {{ $log->scanner ? ($log->scanner->trashed() ? $log->scanner->name . ' (diarsipkan)' : $log->scanner->name) : 'Sistem Otomatis' }}
                            </td>

                            <!-- Aksi Rincian -->
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center space-x-1.5">
                                    @if($log->violation)
                                        @if($log->violation->isOpen())
                                            @can('handle-anomaly')
                                                <button wire:click.stop="openHandleModal({{ $log->violation->id }})"
                                                        type="button"
                                                        class="px-2.5 py-1 text-[11px] font-bold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition shadow-xs">
                                                    Tindak Lanjut
                                                </button>
                                            @endcan
                                        @elseif($log->violation->isHandled())
                                            @can('reopen-anomaly')
                                                <button wire:click.stop="openReopenModal({{ $log->violation->id }})"
                                                        type="button"
                                                        class="px-2 py-1 text-[11px] font-semibold text-amber-800 bg-amber-100 hover:bg-amber-200 rounded-lg transition border border-amber-300 shadow-xs">
                                                    Buka Kembali
                                                </button>
                                            @endcan
                                        @endif
                                    @endif

                                    <button wire:click.stop="showDetails({{ $log->id }})"
                                            type="button"
                                            class="px-2.5 py-1 text-[11px] font-bold text-indigo-700 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 rounded-lg transition">
                                        Detail
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-500">
                                <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                </div>
                                <p class="text-sm font-semibold text-slate-700">Tidak ada catatan pemindaian yang cocok.</p>
                                <p class="text-xs text-slate-400 mt-1">Sesuaikan kata kunci pencarian atau setel ulang filter tanggal.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Paginasi -->
        @if($logs->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Detail Log -->
    @if($showDetailModal && $selectedLog)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all my-8">
                
                <!-- Modal Header -->
                <div class="flex items-center justify-between px-6 py-4 bg-slate-50 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Rincian Catatan Scan P2U</h3>
                        <p class="text-xs text-slate-500">ID Log #{{ $selectedLog->id }} &bull; Waktu: {{ $selectedLog->scanned_at->translatedFormat('d F Y H:i:s') }}</p>
                    </div>
                    <button wire:click="closeDetailModal" class="text-slate-400 hover:text-slate-600 text-lg font-bold">
                        &times;
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-4 text-xs">
                    
                    <!-- Status & Anomali Banner -->
                    @if($selectedLog->hasAnomaly())
                        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 space-y-1">
                            <div class="font-bold text-xs flex items-center space-x-1.5">
                                <svg class="w-4 h-4 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                <span>Terdeteksi Anomali: {{ $selectedLog->anomaly_type->label() }}</span>
                            </div>
                            @if($selectedLog->notes)
                                <p class="text-[11px] text-amber-800"><strong>Catatan:</strong> {{ $selectedLog->notes }}</p>
                            @endif
                        </div>
                    @endif

                    <!-- Informasi Pegawai -->
                    <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-2">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Data Pegawai</div>
                        @if($selectedLog->employee)
                            <div class="grid grid-cols-2 gap-2 text-slate-700">
                                <div><span class="text-slate-400">Nama:</span> <strong class="text-slate-900">{{ $selectedLog->employee->full_name }}</strong></div>
                                <div><span class="text-slate-400">NIP:</span> <span class="font-mono">{{ $selectedLog->employee->nip }}</span></div>
                                <div><span class="text-slate-400">Unit:</span> {{ $selectedLog->employee->unit }}</div>
                                <div><span class="text-slate-400">Jabatan:</span> {{ $selectedLog->employee->position ?? '-' }}</div>
                            </div>
                        @else
                            <div class="text-rose-600 italic">Pegawai tidak terdata pada sistem.</div>
                        @endif
                    </div>

                    <!-- Informasi Perangkat HP -->
                    <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-2">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Data Perangkat HP</div>
                        @if($selectedLog->phone)
                            <div class="grid grid-cols-2 gap-2 text-slate-700">
                                <div><span class="text-slate-400">Merek / Model:</span> <strong>{{ $selectedLog->phone->brand }} {{ $selectedLog->phone->model }}</strong></div>
                                <div><span class="text-slate-400">Warna:</span> {{ $selectedLog->phone->color ?? '-' }}</div>
                                <div><span class="text-slate-400">IMEI:</span> <span class="font-mono">{{ $selectedLog->phone->imei ?? '-' }}</span></div>
                                <div><span class="text-slate-400">Lokasi Sekarang:</span> <span class="uppercase font-bold">{{ $selectedLog->phone->current_location ?? '-' }}</span></div>
                            </div>
                        @else
                            <div class="text-slate-500">Tidak ada perangkat HP yang diasosiasikan (QR: <span class="font-mono font-bold">{{ $selectedLog->raw_token ?? '-' }}</span>).</div>
                        @endif
                    </div>

                    <!-- Rincian Scan -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                            <span class="text-slate-400 block mb-0.5">Arah Pemindaian:</span>
                            <span class="font-black text-sm {{ $selectedLog->direction?->value === 'IN' ? 'text-emerald-700' : 'text-blue-700' }}">
                                {{ $selectedLog->direction ? $selectedLog->direction->label() : '-' }}
                            </span>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                            <span class="text-slate-400 block mb-0.5">Hasil Pemeriksaan Fisik:</span>
                            <span class="font-bold text-sm text-slate-800">
                                {{ $selectedLog->inspection_result ? $selectedLog->inspection_result->label() : '-' }}
                            </span>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                            <span class="text-slate-400 block mb-0.5">Petugas Pemeriksa:</span>
                            <span class="font-semibold text-slate-800">{{ $selectedLog->scanner ? ($selectedLog->scanner->trashed() ? $selectedLog->scanner->name . ' (diarsipkan)' : $selectedLog->scanner->name) : 'Sistem Otomatis' }}</span>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                            <span class="text-slate-400 block mb-0.5">Pos Penjagaan:</span>
                            <span class="font-semibold text-slate-800">{{ $selectedLog->post ?? 'P2U' }}</span>
                        </div>
                    </div>

                    <!-- Catatan Tambahan Petugas -->
                    @if($selectedLog->notes)
                        <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Catatan Petugas / Keterangan</div>
                            <p class="text-slate-700 italic">"{{ $selectedLog->notes }}"</p>
                        </div>
                    @endif

                    <!-- Pelanggaran Kasus (Jika Ada) -->
                    @if($selectedLog->violation)
                        <div class="p-3.5 {{ $selectedLog->violation->isOpen() ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-emerald-50 border-emerald-200 text-emerald-900' }} rounded-xl border space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="font-bold text-xs flex items-center space-x-1">
                                    <svg class="w-4 h-4 {{ $selectedLog->violation->isOpen() ? 'text-rose-600' : 'text-emerald-600' }}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                    <span>Kasus Pelanggaran: {{ \App\Enums\AnomalyType::tryFrom($selectedLog->violation->type)?->label() ?? $selectedLog->violation->type }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $selectedLog->violation->isOpen() ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $selectedLog->violation->isOpen() ? 'KASUS TERBUKA' : 'DITANGANI' }}
                                </span>
                            </div>

                            <p class="text-[11px] leading-relaxed">{{ $selectedLog->violation->description }}</p>

                            @if($selectedLog->violation->isHandled())
                                <div class="p-2.5 bg-white/80 rounded-lg border border-emerald-200 text-[11px] text-slate-700 space-y-1">
                                    <div class="font-bold text-emerald-800">
                                        Ditindaklanjuti oleh {{ $selectedLog->violation->handler?->name ?? 'Petugas' }} pada {{ $selectedLog->violation->handled_at?->translatedFormat('d F Y H:i') ?? '-' }}
                                    </div>
                                    @if($selectedLog->violation->handled_note)
                                        <p class="italic text-slate-600">"{{ $selectedLog->violation->handled_note }}"</p>
                                    @endif
                                </div>
                            @endif

                            {{-- Aksi Tindak Lanjut / Buka Kembali dalam Modal Detail --}}
                            <div class="pt-1 flex items-center justify-end gap-2">
                                @if($selectedLog->violation->isOpen())
                                    @can('handle-anomaly')
                                        <button wire:click="openHandleModal({{ $selectedLog->violation->id }})"
                                                type="button"
                                                class="px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-slate-800 hover:bg-slate-900 shadow-sm transition">
                                            Tindak Lanjuti Kasus
                                        </button>
                                    @endcan
                                @elseif($selectedLog->violation->isHandled())
                                    @can('reopen-anomaly')
                                        <button wire:click="openReopenModal({{ $selectedLog->violation->id }})"
                                                type="button"
                                                class="px-3 py-1.5 rounded-lg text-xs font-bold text-amber-800 bg-amber-100 hover:bg-amber-200 border border-amber-300 shadow-sm transition">
                                            Buka Kembali Kasus
                                        </button>
                                    @endcan
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 text-[11px] text-slate-500">
                        <strong>Kepatuhan Hukum:</strong> Sesuai CONVENTIONS Bagian 3, data log ini berstatus permanen (append-only) dan tidak dapat dimodifikasi atau dihapus untuk menjaga keabsahan barang bukti.
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end">
                    <button wire:click="closeDetailModal"
                            type="button"
                            class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 rounded-xl font-bold text-xs transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modals Tindak Lanjut & Buka Kembali Anomali --}}
    @include('livewire.partials.anomaly-modals')

</div>
