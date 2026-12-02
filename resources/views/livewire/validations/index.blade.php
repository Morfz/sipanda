<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Validasi Harian Ka.KPLP</h1>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Wewenang Ka.KPLP
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Verifikasi resmi rekapitulasi harian lalu lintas handphone pegawai Pos P2U dan penguncian data audit secara permanen.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('logs') }}" 
               class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                <svg class="w-4 h-4 me-1.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                Lihat Log Scan P2U
            </a>
        </div>
    </div>

    <!-- Banner Status Validasi Hari Ini (Tindakan Kilat Ka.KPLP) -->
    @if ($todayValidation)
        @if ($todayValidation->isValidated())
            <div class="p-5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center space-x-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-200/80 text-emerald-800 mb-1">
                            Status Hari Ini: Sah & Terkunci
                        </div>
                        <h2 class="text-base sm:text-lg font-black text-emerald-950">
                            Rekapitulasi Hari Ini ({{ today()->translatedFormat('l, d F Y') }}) Telah Divalidasi
                        </h2>
                        <p class="text-xs text-emerald-700 mt-0.5">
                            Divalidasi oleh <strong>{{ $todayValidation->validator?->name ?? 'Ka.KPLP' }}</strong> pada {{ $todayValidation->validated_at?->format('H:i') }} {{ \App\Models\Setting::timezoneAbbr() }}. Seluruh data log scan terkunci permanen.
                        </p>
                    </div>
                </div>
                <button type="button" 
                        wire:click="openReviewModal({{ $todayValidation->id }})"
                        class="px-4 py-2 text-xs font-bold rounded-xl text-emerald-800 bg-emerald-100 hover:bg-emerald-200 border border-emerald-300 transition shrink-0 self-start sm:self-center">
                    Lihat Rincian Validasi
                </button>
            </div>
        @else
            <div class="p-5 rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-950 shadow-md shadow-amber-500/5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center space-x-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-200 text-amber-800 mb-1">
                            Tindakan Diperlukan Hari Ini
                        </div>
                        <h2 class="text-base sm:text-lg font-black text-slate-900">
                            Rekapitulasi Pos P2U Hari Ini ({{ today()->translatedFormat('l, d F Y') }}) Menunggu Validasi
                        </h2>
                        <p class="text-xs text-amber-800 mt-0.5">
                            Silakan lakukan peninjauan keluar-masuk handphone dan sahkan validasi harian untuk menutup rekapitulasi.
                        </p>
                    </div>
                </div>
                <button type="button" 
                        wire:click="openReviewModal({{ $todayValidation->id }})"
                        class="px-5 py-2.5 text-xs font-black rounded-xl text-white bg-amber-600 hover:bg-amber-700 shadow-md shadow-amber-600/30 transition shrink-0 self-start sm:self-center flex items-center space-x-1.5">
                    <span>Tinjau & Validasi Hari Ini</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        @endif
    @endif

    <!-- Flash Message Notification -->
    @if (session('status'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">&times;</button>
        </div>
    @endif

    @if (session('warning'))
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <svg class="w-5 h-5 text-amber-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('warning') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-amber-600 hover:text-amber-900">&times;</button>
        </div>
    @endif

    <!-- 3 Kartu Ringkasan Status Validasi (Dapat Diklik Sebagai Filter) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

        <!-- Kartu 1: Menunggu Validasi -->
        <div wire:click="$set('filterStatus', 'PENDING')" 
             title="Klik untuk memfilter hanya tanggal yang menunggu validasi"
             class="bg-white rounded-2xl p-5 border shadow-sm relative overflow-hidden cursor-pointer hover:shadow-md transition {{ $filterStatus === 'PENDING' ? 'border-amber-400 ring-2 ring-amber-300' : 'border-slate-200' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Menunggu Validasi</span>
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-amber-600 tracking-tight">{{ $summary['total_pending'] }}</span>
                <span class="text-xs text-slate-400 font-medium">hari</span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1">Perlu ditinjau dan divalidasi oleh Ka.KPLP (Klik untuk filter)</p>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-amber-500"></div>
        </div>

        <!-- Kartu 2: Divalidasi / Terkunci -->
        <div wire:click="$set('filterStatus', 'VALIDATED')" 
             title="Klik untuk memfilter hanya tanggal yang telah divalidasi"
             class="bg-white rounded-2xl p-5 border shadow-sm relative overflow-hidden cursor-pointer hover:shadow-md transition {{ $filterStatus === 'VALIDATED' ? 'border-emerald-400 ring-2 ring-emerald-300' : 'border-slate-200' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Telah Divalidasi</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-emerald-600 tracking-tight">{{ $summary['total_validated'] }}</span>
                <span class="text-xs text-slate-400 font-medium">hari</span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1">Data terkunci permanen untuk integritas barang bukti (Klik untuk filter)</p>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-emerald-500"></div>
        </div>

        <!-- Kartu 3: Ditolak -->
        <div wire:click="$set('filterStatus', 'REJECTED')" 
             title="Klik untuk memfilter hanya tanggal yang ditolak"
             class="bg-white rounded-2xl p-5 border shadow-sm relative overflow-hidden cursor-pointer hover:shadow-md transition {{ $filterStatus === 'REJECTED' ? 'border-rose-400 ring-2 ring-rose-300' : 'border-slate-200' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Ditolak Ka.KPLP</span>
                <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-black text-rose-600 tracking-tight">{{ $summary['total_rejected'] }}</span>
                <span class="text-xs text-slate-400 font-medium">hari</span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1">Memerlukan tindak lanjut oleh regu pengamanan (Klik untuk filter)</p>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-rose-500"></div>
        </div>

    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
            <!-- Filter Status -->
            <div>
                <label for="filterStatus" class="sr-only">Status Validasi</label>
                <select id="filterStatus" wire:model.live="filterStatus" class="text-xs font-semibold rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="ALL">Semua Status</option>
                    <option value="PENDING">Menunggu Validasi</option>
                    <option value="VALIDATED">Telah Divalidasi</option>
                    <option value="REJECTED">Ditolak</option>
                </select>
            </div>

            <!-- Rentang Tanggal -->
            <div class="flex items-center gap-2">
                <input type="date" 
                       wire:model.live="startDate" 
                       placeholder="Dari Tanggal"
                       class="text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                <span class="text-xs text-slate-400">s.d.</span>
                <input type="date" 
                       wire:model.live="endDate" 
                       placeholder="Sampai Tanggal"
                       class="text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            @if($filterStatus !== 'ALL' || !empty($startDate) || !empty($endDate))
                <button type="button" 
                        wire:click="$set('filterStatus', 'ALL'); $set('startDate', ''); $set('endDate', '');"
                        class="text-xs font-semibold text-rose-600 hover:text-rose-800">
                    Reset Filter
                </button>
            @endif
        </div>

        <div class="text-xs text-slate-500">
            Menampilkan <strong>{{ $validations->total() }}</strong> tanggal rekapitulasi
        </div>
    </div>

    <!-- Petunjuk Interaktif -->
    <div class="flex items-center justify-between text-xs text-slate-500 px-1">
        <div class="flex items-center gap-1.5 text-slate-700 bg-indigo-50/80 px-3 py-1.5 rounded-xl border border-indigo-100">
            <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span><strong>Cara Memvalidasi:</strong> Klik langsung baris tanggal yang ingin divalidasi (atau klik tombol <em>Tinjau & Validasi</em>) untuk membuka rekapitulasi hari tersebut.</span>
        </div>
        <div class="text-xs text-slate-400 hidden sm:block">
            Menampilkan <strong>{{ $validations->total() }}</strong> tanggal
        </div>
    </div>

    <!-- Tabel Daftar Rekapitulasi Harian -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-200 text-center">
                    <tr>
                        <th class="py-3.5 px-5 text-center">Tanggal Rekapitulasi</th>
                        <th class="py-3.5 px-2 text-center w-16">Masuk</th>
                        <th class="py-3.5 px-2 text-center w-16">Keluar</th>
                        <th class="py-3.5 px-2 text-center w-16">Total</th>
                        <th class="py-3.5 px-3 text-center w-24">Anomali</th>
                        <th class="py-3.5 px-4 text-center w-36">Status Validasi</th>
                        <th class="py-3.5 px-4 text-center w-44">Validator</th>
                        <th class="py-3.5 px-5 text-center w-44">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($validations as $item)
                        @php
                            $dKey = $item->date->toDateString();
                            $stats = $scanStats[$dKey] ?? ['in' => 0, 'out' => 0, 'total' => 0, 'anomalies' => 0];
                            $isLocked = $item->isValidated();
                        @endphp
                        <tr wire:click="openReviewModal({{ $item->id }})" 
                            title="Klik untuk membuka & validasi rekapitulasi tanggal {{ $item->date->translatedFormat('d F Y') }}"
                            class="hover:bg-indigo-50/70 transition cursor-pointer group">
                            <td class="py-3.5 px-5">
                                <span class="font-bold text-slate-900 group-hover:text-indigo-600 transition block text-sm">
                                    {{ $item->date->translatedFormat('l, d F Y') }}
                                </span>
                                <span class="text-[10px] text-slate-400 font-mono">{{ $dKey }}</span>
                            </td>

                            <td class="py-3.5 px-2 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-50 text-emerald-700">
                                    {{ $stats['in'] }}
                                </span>
                            </td>

                            <td class="py-3.5 px-2 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-blue-50 text-blue-700">
                                    {{ $stats['out'] }}
                                </span>
                            </td>

                            <td class="py-3.5 px-2 text-center whitespace-nowrap font-bold text-slate-800">
                                {{ $stats['total'] }}
                            </td>

                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                @if($stats['anomalies'] > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">
                                        {{ $stats['anomalies'] }} Kasus
                                    </span>
                                @else
                                    <span class="text-slate-400 text-xs">Nihil</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($item->status === \App\Enums\ValidationStatus::VALIDATED)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                                        </svg>
                                        Divalidasi
                                    </span>
                                @elseif($item->status === \App\Enums\ValidationStatus::REJECTED)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                        Ditolak
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200 group-hover:bg-amber-200 transition">
                                        Menunggu Validasi
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4">
                                @if($item->validator)
                                    <div class="font-bold text-slate-900 text-xs leading-tight">
                                        {{ $item->validator->trashed() ? $item->validator->name . ' (diarsipkan)' : $item->validator->name }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                        {{ $item->validated_at ? $item->validated_at->format('d/m/Y H:i') : '-' }} {{ \App\Models\Setting::timezoneAbbr() }}
                                    </div>
                                    @if($item->notes)
                                        <div class="text-[10px] text-slate-500 italic truncate max-w-[170px] mt-0.5" title="{{ $item->notes }}">
                                            "{{ $item->notes }}"
                                        </div>
                                    @endif
                                @else
                                    <span class="text-slate-400 italic text-xs">Belum ditinjau</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                <button type="button" 
                                        wire:click.stop="openReviewModal({{ $item->id }})" 
                                        class="inline-flex items-center justify-center px-3.5 py-1.5 rounded-xl text-xs font-bold transition shadow-sm {{ $isLocked ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700 shadow-indigo-100' }}">
                                    @if($isLocked)
                                        <svg class="w-3.5 h-3.5 me-1 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        Lihat Rincian
                                    @else
                                        <svg class="w-3.5 h-3.5 me-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        Tinjau & Validasi
                                    @endif
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                Tidak ada data rekapitulasi harian yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($validations->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $validations->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tinjau & Validasi Harian Ka.KPLP -->
    @if($showReviewModal && $selectedValidation)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-review-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" wire:click="closeReviewModal"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full border border-slate-200">
                
                <!-- Modal Header -->
                <div class="bg-slate-900 text-white p-6 flex items-start justify-between">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/10 text-slate-200 mb-2">
                            <span>Berita Acara Rekapitulasi Pos P2U</span>
                        </div>
                        <h2 class="text-xl font-black text-white tracking-tight" id="modal-review-title">
                            Rekapitulasi Harian: {{ $selectedValidation->date->translatedFormat('l, d F Y') }}
                        </h2>
                        <p class="text-xs text-slate-300 mt-0.5">
                            Verifikasi keluar-masuk handphone pegawai {{ \App\Models\Setting::institutionName() }}.
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        @if($selectedValidation->isValidated())
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500 text-white shadow-sm">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                                </svg>
                                Terkunci Permanen
                            </span>
                        @endif

                        <button type="button" wire:click="closeReviewModal" class="text-slate-400 hover:text-white p-1">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-6 max-h-[72vh] overflow-y-auto">

                    @if($waFlashMessage)
                        <div class="p-4 rounded-2xl border flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 {{ $waFlashType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : ($waFlashType === 'warning' ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-blue-50 border-blue-200 text-blue-800') }}">
                            <div class="flex items-center space-x-2">
                                <span class="text-base">
                                    @if($waFlashType === 'success') ✓ @elseif($waFlashType === 'warning') ⚠️ @else ℹ️ @endif
                                </span>
                                <span class="text-xs font-semibold">{{ $waFlashMessage }}</span>
                            </div>
                            <div class="flex items-center space-x-2 shrink-0">
                                @if($waShareUrl)
                                    <a href="{{ $waShareUrl }}" 
                                       target="_blank" 
                                       class="inline-flex items-center px-3 py-1.5 text-xs font-bold rounded-lg bg-teal-600 hover:bg-teal-700 text-white shadow-xs transition">
                                        Buka di WhatsApp Web &rarr;
                                    </a>
                                @endif
                                <button type="button" 
                                        wire:click="dismissWaFlash" 
                                        class="text-xs text-slate-400 hover:text-slate-600 px-2 py-1">
                                    &times;
                                </button>
                            </div>
                        </div>
                    @endif

                    <!-- Kartu Ringkasan Angka Hari Terpilih -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Scan Masuk</span>
                            <span class="text-2xl font-black text-emerald-600 block mt-1">{{ $modalDetails['in_count'] }}</span>
                            <span class="text-[10px] text-slate-400">Total check-in</span>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Scan Keluar</span>
                            <span class="text-2xl font-black text-blue-600 block mt-1">{{ $modalDetails['out_count'] }}</span>
                            <span class="text-[10px] text-slate-400">Total check-out</span>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Total Scan</span>
                            <span class="text-2xl font-black text-slate-900 block mt-1">{{ $modalDetails['total_scans'] }}</span>
                            <span class="text-[10px] text-slate-400">Aktivitas barcode</span>
                        </div>

                        <div class="p-4 rounded-xl {{ $modalDetails['anomalies_count'] > 0 ? 'bg-rose-50 border-rose-200' : 'bg-slate-50 border-slate-200' }}">
                            <span class="text-[11px] font-bold {{ $modalDetails['anomalies_count'] > 0 ? 'text-rose-700' : 'text-slate-500' }} uppercase tracking-wider block">Anomali</span>
                            <span class="text-2xl font-black {{ $modalDetails['anomalies_count'] > 0 ? 'text-rose-600' : 'text-slate-700' }} block mt-1">
                                {{ $modalDetails['anomalies_count'] }}
                            </span>
                            <span class="text-[10px] text-slate-400">{{ $modalDetails['anomalies_count'] > 0 ? 'Insiden terdeteksi' : 'Nihil insiden' }}</span>
                        </div>
                    </div>

                    <!-- Informasi Validator Jika Sudah Divalidasi -->
                    @if($selectedValidation->isValidated())
                        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 space-y-1">
                            <div class="font-bold text-emerald-800 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                                Telah Divalidasi oleh Ka.KPLP: {{ $selectedValidation->validator ? ($selectedValidation->validator->trashed() ? $selectedValidation->validator->name . ' (diarsipkan)' : $selectedValidation->validator->name) : 'Validator' }}
                            </div>
                            <div>Waktu Validasi: <strong>{{ $selectedValidation->validated_at ? $selectedValidation->validated_at->translatedFormat('d F Y, H:i:s') . ' ' . \App\Models\Setting::timezoneAbbr() : '-' }}</strong></div>
                            <div>Catatan Berita Acara: <em class="text-slate-700">"{{ $selectedValidation->notes }}"</em></div>
                        </div>
                    @elseif($selectedValidation->isRejected())
                        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-900 space-y-1">
                            <div class="font-bold text-rose-800 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-rose-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                </svg>
                                Ditolak oleh Ka.KPLP: {{ $selectedValidation->validator ? ($selectedValidation->validator->trashed() ? $selectedValidation->validator->name . ' (diarsipkan)' : $selectedValidation->validator->name) : 'Validator' }}
                            </div>
                            <div>Alasan Penolakan: <strong class="text-rose-700">"{{ $selectedValidation->notes }}"</strong></div>
                        </div>
                    @endif

                    <!-- Daftar Kasus Anomali Hari Tersebut -->
                    @if($modalDetails['violations']->isNotEmpty())
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-rose-700 mb-2 flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                Anomali / Pelanggaran Terdeteksi Pada Hari Ini ({{ $modalDetails['violations']->count() }})
                            </h3>

                            <div class="space-y-2">
                                @foreach($modalDetails['violations'] as $violation)
                                    <div class="p-3 rounded-xl border border-rose-200 bg-rose-50/50 text-xs flex flex-col md:flex-row md:items-center justify-between gap-2">
                                        <div class="space-y-0.5">
                                            <div class="flex items-center gap-2">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-200 text-rose-800">
                                                    {{ \App\Enums\AnomalyType::tryFrom($violation->type)?->label() ?? $violation->type }}
                                                </span>
                                                <span class="text-[10px] text-slate-500 font-mono">
                                                    {{ $violation->created_at ? $violation->created_at->format('H:i:s') : '-' }} {{ \App\Models\Setting::timezoneAbbr() }}
                                                </span>
                                            </div>
                                            <p class="font-semibold text-slate-800">{{ $violation->description }}</p>
                                            @if($violation->employee)
                                                <p class="text-[11px] text-slate-500">
                                                    Pegawai: <strong>{{ $violation->employee->full_name }}</strong> ({{ $violation->employee->nip }})
                                                </p>
                                            @endif
                                        </div>

                                        <div class="shrink-0 text-right">
                                            @if($violation->status === 'handled')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                    Telah Ditangani
                                                </span>
                                                <span class="block text-[10px] text-slate-400 mt-0.5">
                                                    oleh {{ $violation->handler?->name ?? 'Petugas' }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">
                                                    Belum Ditangani
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Rincian Log Scan Hari Tersebut -->
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                            Cuplikan Riwayat Pemindaian Pos P2U (Maksimal 20 Log Terakhir)
                        </h3>

                        <div class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-200">
                                    <tr>
                                        <th class="py-2 px-3">Jam</th>
                                        <th class="py-2 px-3">Pegawai / HP</th>
                                        <th class="py-2 px-2 text-center">Arah</th>
                                        <th class="py-2 px-2 text-center">Fisik</th>
                                        <th class="py-2 px-3">Petugas P2U</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700">
                                    @forelse($modalDetails['logs'] as $log)
                                        <tr class="hover:bg-slate-50/50">
                                            <td class="py-2 px-3 font-mono font-bold text-slate-800">
                                                {{ $log->scanned_at ? $log->scanned_at->format('H:i:s') : '-' }}
                                            </td>
                                            <td class="py-2 px-3">
                                                <div class="font-bold text-slate-900">{{ $log->employee?->full_name ?? 'Tidak Terdaftar' }}</div>
                                                <div class="text-[10px] text-slate-400">{{ $log->phone?->device_name ?? $log->raw_token }}</div>
                                            </td>
                                            <td class="py-2 px-2 text-center">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $log->direction?->value === 'IN' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                                    {{ $log->direction?->value ?? '-' }}
                                                </span>
                                            </td>
                                            <td class="py-2 px-2 text-center">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $log->inspection_result?->value === 'OK' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                                    {{ $log->inspection_result?->value ?? '-' }}
                                                </span>
                                            </td>
                                            <td class="py-2 px-3 text-slate-500">
                                                {{ $log->scanner ? ($log->scanner->trashed() ? $log->scanner->name . ' (diarsipkan)' : $log->scanner->name) : '-' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-6 text-center text-slate-400">
                                                Belum ada data scan pada tanggal ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Formulir Aksi Validasi / Penolakan (Hanya jika belum VALIDATED) -->
                    @if(!$selectedValidation->isValidated())
                        <div class="p-5 rounded-2xl border-2 border-indigo-100 bg-indigo-50/40 space-y-4">
                            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                                <svg class="w-4 h-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Tindakan Verifikasi & Keputusan Ka.KPLP
                            </h3>

                            @if(!$showRejectConfirmation)
                                <div>
                                    <label for="validationNotes" class="block text-xs font-bold text-slate-700 mb-1">
                                        Catatan Berita Acara Validasi (Opsional)
                                    </label>
                                    <textarea id="validationNotes" 
                                              wire:model="validationNotes" 
                                              rows="2" 
                                              class="w-full text-xs rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" 
                                              placeholder="Contoh: Rekapitulasi harian telah diverifikasi lengkap dan tertib..."></textarea>
                                </div>

                                <div class="mt-3 p-3 bg-emerald-50/70 border border-emerald-100 rounded-xl">
                                    <label class="flex items-center space-x-2 text-xs text-slate-700 cursor-pointer">
                                        <input type="checkbox" wire:model="sendWaOnValidate" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                                        <span class="font-bold text-slate-800">Kirim rekapitulasi harian ke WhatsApp</span>
                                        <span class="text-slate-500 text-[11px]">(Otomatis kirim ringkasan ke grup WhatsApp saat disahkan)</span>
                                    </label>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                                    <button type="button" 
                                            wire:click="showRejectForm" 
                                            class="px-4 py-2 rounded-xl text-xs font-bold text-rose-700 bg-white border border-rose-300 hover:bg-rose-50 transition shadow-sm">
                                        Tolak Rekapitulasi
                                    </button>

                                    <button type="button" 
                                            wire:click="validateDaily" 
                                            class="inline-flex items-center px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md transition transform hover:-translate-y-0.5">
                                        <svg class="w-4 h-4 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Validasi & Kunci Log Harian
                                    </button>
                                </div>
                            @else
                                <!-- Form Penolakan (Wajib Catatan) -->
                                <div class="p-4 rounded-xl bg-white border border-rose-300 space-y-3">
                                    <div class="text-xs font-bold text-rose-800">
                                        Konfirmasi Penolakan Validasi Harian
                                    </div>
                                    <p class="text-[11px] text-slate-500">
                                        Sesuai aturan bisnis Bagian 5 & M7, penolakan <strong>wajib</strong> disertai catatan alasan untuk ditindaklanjuti oleh regu pengamanan P2U.
                                    </p>

                                    <div>
                                        <label for="rejectionNotes" class="block text-xs font-bold text-slate-700 mb-1">
                                            Catatan Alasan Penolakan <span class="text-rose-500">*</span>
                                        </label>
                                        <textarea id="rejectionNotes" 
                                                  wire:model="rejectionNotes" 
                                                  rows="3" 
                                                  class="w-full text-xs rounded-xl border-rose-300 shadow-sm focus:border-rose-500 focus:ring-rose-500" 
                                                  placeholder="Jelaskan alasan penolakan, misalnya: Terdapat 1 HP STILL_INSIDE yang belum dilaporkan status fisiknya..."></textarea>
                                        @error('rejectionNotes')
                                            <span class="text-rose-600 text-[11px] font-semibold mt-1 block">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="flex items-center justify-end gap-3 pt-1">
                                        <button type="button" 
                                                wire:click="cancelReject" 
                                                class="px-3.5 py-1.5 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200">
                                            Batal
                                        </button>
                                        <button type="button" 
                                                wire:click="rejectDaily" 
                                                class="px-4 py-1.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-sm">
                                            Simpan Penolakan
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                </div>

                <!-- Modal Footer -->
                <div class="bg-slate-50 px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-slate-200">
                    <div class="w-full sm:w-auto flex flex-wrap items-center gap-2">
                        @if($selectedValidation->status === \App\Enums\ValidationStatus::PENDING)
                            <button type="button" 
                                    wire:click="sendWhatsAppValidatorReminder"
                                    wire:loading.attr="disabled"
                                    class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-2 text-xs font-bold rounded-xl text-white bg-amber-600 hover:bg-amber-700 shadow-sm transition disabled:opacity-50">
                                <span class="me-1.5">🔔</span>
                                <span wire:loading.remove wire:target="sendWhatsAppValidatorReminder">Kirim Pengingat ke WA</span>
                                <span wire:loading wire:target="sendWhatsAppValidatorReminder">Mengirim Pengingat...</span>
                            </button>
                        @endif

                        <button type="button" 
                                wire:click="sendWhatsAppDailyRecap"
                                wire:loading.attr="disabled"
                                class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-2 text-xs font-bold rounded-xl text-white bg-teal-600 hover:bg-teal-700 shadow-sm transition disabled:opacity-50">
                            <svg class="w-4 h-4 me-1.5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                            </svg>
                            <span wire:loading.remove wire:target="sendWhatsAppDailyRecap">Kirim Rekap ke WA</span>
                            <span wire:loading wire:target="sendWhatsAppDailyRecap">Mengirim Rekap...</span>
                        </button>
                    </div>

                    <div class="flex items-center space-x-2">
                        <button type="button" 
                                wire:click="closeReviewModal" 
                                class="px-5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition shadow-sm">
                            Tutup
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
    @endif

</div>
