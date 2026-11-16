<div class="space-y-6">

    <!-- Toolbar Parameter & Ekspor Laporan -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Konfigurasi Parameter Laporan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pilih rentang waktu, kategori data, dan format berkas ekspor naskah dinas</p>
            </div>

            <!-- Tombol Ekspor PDF & Excel -->
            <div class="flex items-center space-x-2.5 self-start sm:self-auto">
                @php
                    $exportQuery = http_build_query([
                        'type' => $reportType,
                        'date_from' => $dateFrom,
                        'date_to' => $dateTo,
                        'employee_id' => $employeeId,
                        'unit' => $unit,
                    ]);
                @endphp

                <!-- Ekspor PDF -->
                <a href="{{ route('reports.export.pdf') }}?{{ $exportQuery }}" 
                   target="_blank"
                   class="inline-flex items-center px-4 py-2 text-xs font-bold rounded-xl text-white bg-rose-600 hover:bg-rose-700 shadow-sm shadow-rose-600/30 transition">
                    <svg class="w-4 h-4 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Unduh PDF (Kop Resmi)
                </a>

                <!-- Ekspor Excel -->
                <a href="{{ route('reports.export.excel') }}?{{ $exportQuery }}" 
                   class="inline-flex items-center px-4 py-2 text-xs font-bold rounded-xl text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/30 transition">
                    <svg class="w-4 h-4 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Unduh Excel (.xlsx)
                </a>

                <!-- Kirim Rekap ke WA -->
                <button type="button"
                        wire:click="sendWhatsAppRecap"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center px-4 py-2 text-xs font-bold rounded-xl text-white bg-teal-600 hover:bg-teal-700 shadow-sm shadow-teal-600/30 transition disabled:opacity-50">
                    <svg class="w-4 h-4 me-1.5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                    </svg>
                    <span wire:loading.remove wire:target="sendWhatsAppRecap">Kirim Rekap ke WA</span>
                    <span wire:loading wire:target="sendWhatsAppRecap">Mengirim...</span>
                </button>
            </div>
        </div>

        {{-- Banner Notifikasi Pengiriman WhatsApp --}}
        @if($waFlashMessage)
            <div class="mb-4 p-4 rounded-2xl border flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 {{ $waFlashType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : ($waFlashType === 'warning' ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-blue-50 border-blue-200 text-blue-800') }}">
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

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Pilihan Jenis Laporan -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                    Jenis Laporan <span class="text-rose-500">*</span>
                </label>
                <select wire:model.live="reportType" 
                        class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-medium">
                    <option value="daily">Laporan Harian (1 Hari)</option>
                    <option value="weekly">Laporan Mingguan (7 Hari)</option>
                    <option value="monthly">Laporan Bulanan</option>
                    <option value="employee">Rekapitulasi per Pegawai</option>
                    <option value="unit">Rekapitulasi per Unit Kerja</option>
                    <option value="anomaly">Laporan Khusus Anomali & Kasus</option>
                </select>
            </div>

            <!-- Dari Tanggal -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                    Tanggal Awal <span class="text-rose-500">*</span>
                </label>
                <input type="date" 
                       wire:model.live="dateFrom" 
                       class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
            </div>

            <!-- Sampai Tanggal -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                    Tanggal Akhir <span class="text-rose-500">*</span>
                </label>
                <input type="date" 
                       wire:model.live="dateTo" 
                       class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
            </div>

            <!-- Filter Khusus: Pegawai atau Unit -->
            @if ($reportType === 'employee')
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pilih Pegawai Lapas</label>
                    <select wire:model.live="employeeId" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        <option value="">Semua Pegawai</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->nip }})</option>
                        @endforeach
                    </select>
                </div>
            @elseif ($reportType === 'unit')
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pilih Unit Kerja</label>
                    <select wire:model.live="unit" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        <option value="">Semua Unit</option>
                        @foreach ($units as $u)
                            <option value="{{ $u }}">{{ $u }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="flex items-end">
                    <div class="text-[11px] text-slate-500 bg-slate-50 p-2.5 rounded-xl border border-slate-200 w-full">
                        <span class="font-bold text-slate-700">Penjadwalan Otomatis:</span> Laporan harian dibuat tiap <strong>23:55 {{ \App\Models\Setting::timezoneAbbr() }}</strong> dan diarsipkan di server.
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Ringkasan Eksekutif Hasil Laporan -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
        <!-- 1. Total Scan -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Scan</span>
            <span class="text-xl font-black text-slate-900 block mt-1">{{ $reportData['stats']['total_scans'] }}</span>
            <span class="text-[10px] text-slate-500">Aktivitas di Pos</span>
        </div>

        <!-- 2. Masuk (IN) -->
        <div class="bg-white rounded-xl border border-emerald-200 p-4 shadow-sm">
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider block">Total Masuk</span>
            <span class="text-xl font-black text-emerald-700 block mt-1">{{ $reportData['stats']['total_in'] }}</span>
            <span class="text-[10px] text-emerald-600">Scan Arah IN</span>
        </div>

        <!-- 3. Keluar (OUT) -->
        <div class="bg-white rounded-xl border border-indigo-200 p-4 shadow-sm">
            <span class="text-[10px] font-bold text-indigo-600 uppercase tracking-wider block">Total Keluar</span>
            <span class="text-xl font-black text-indigo-700 block mt-1">{{ $reportData['stats']['total_out'] }}</span>
            <span class="text-[10px] text-indigo-600">Scan Arah OUT</span>
        </div>

        <!-- 4. Anomali -->
        <div class="bg-white rounded-xl border border-rose-200 p-4 shadow-sm">
            <span class="text-[10px] font-bold text-rose-600 uppercase tracking-wider block">Total Anomali</span>
            <span class="text-xl font-black text-rose-700 block mt-1">{{ $reportData['stats']['total_anomalies'] }}</span>
            <span class="text-[10px] text-rose-600">Perlu Pengawasan</span>
        </div>

        <!-- 5. HP Unik -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">HP Unik</span>
            <span class="text-xl font-black text-slate-900 block mt-1">{{ $reportData['stats']['unique_phones'] }}</span>
            <span class="text-[10px] text-slate-500">Perangkat Berbeda</span>
        </div>

        <!-- 6. Validasi Ka.KPLP -->
        <div class="bg-white rounded-xl border border-purple-200 p-4 shadow-sm">
            <span class="text-[10px] font-bold text-purple-600 uppercase tracking-wider block">Validasi Ka.KPLP</span>
            <span class="text-sm font-bold text-purple-900 block mt-1 truncate">
                {{ $reportData['stats']['validation_status'] ?? '-' }}
            </span>
            <span class="text-[10px] text-purple-600">Status Berita Acara</span>
        </div>
    </div>

    <!-- Pratinjau Tabel Laporan -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-slate-50">
            <div>
                <h4 class="text-sm font-bold text-slate-900">
                    Pratinjau Data: {{ $reportData['type_name'] }}
                </h4>
                <p class="text-xs text-slate-500">Periode: <strong>{{ $reportData['period_label'] }}</strong> &bull; Total Baris: {{ count($reportData['logs']) }}</p>
            </div>
            <div class="flex items-center space-x-2 text-xs text-slate-600">
                <img src="{{ asset('images/logo-kemenimipas.png') }}" alt="Logo Instansi" class="w-6 h-6 object-contain">
                <span>Kop: <strong>{{ $reportData['institution']['name'] }}</strong></span>
            </div>
        </div>

        @if ($reportData['logs']->isEmpty())
            <div class="p-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h4 class="text-sm font-semibold text-slate-700">Tidak Ada Data Pemindaian</h4>
                <p class="text-xs text-slate-500 mt-1">Tidak ditemukan riwayat pemindaian barcode pada kriteria dan rentang tanggal yang dipilih.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-5 py-3">No</th>
                            <th class="px-5 py-3">Waktu ({{ \App\Models\Setting::timezoneAbbr() }})</th>
                            <th class="px-5 py-3">Pegawai</th>
                            <th class="px-5 py-3">NIP</th>
                            <th class="px-5 py-3">Unit</th>
                            <th class="px-5 py-3">Merek / Model HP</th>
                            <th class="px-5 py-3">Arah</th>
                            <th class="px-5 py-3">Fisik</th>
                            <th class="px-5 py-3">Status / Anomali</th>
                            <th class="px-5 py-3">Petugas Pos</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($reportData['logs']->take(50) as $index => $log)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-5 py-3 text-slate-500">{{ $index + 1 }}</td>
                                <td class="px-5 py-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                    {{ $log->scanned_at ? $log->scanned_at->format('d/m/Y H:i:s') : '-' }}
                                </td>
                                <td class="px-5 py-3 font-semibold text-slate-900 whitespace-nowrap">
                                    {{ $log->phone?->employee?->name ?? 'Tidak Terdaftar' }}
                                </td>
                                <td class="px-5 py-3 font-mono text-[11px] text-slate-600">
                                    {{ $log->phone?->employee?->nip ?? '-' }}
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">
                                        {{ $log->phone?->employee?->unit ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-slate-700">
                                    {{ $log->phone?->brand_model ?? '-' }}
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    @if ($log->direction?->value === 'IN')
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            MASUK
                                        </span>
                                    @else
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800">
                                            KELUAR
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    @if ($log->inspection_result?->value === 'FLAGGED')
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">
                                            FLAG
                                        </span>
                                    @else
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700">
                                            OK
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($log->anomaly_type)
                                        <span class="font-bold text-rose-700">{{ $log->anomaly_type->label() }}</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600 whitespace-nowrap">
                                    {{ $log->scanner ? ($log->scanner->trashed() ? $log->scanner->name . ' (diarsipkan)' : $log->scanner->name) : 'Petugas P2U' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if (count($reportData['logs']) > 50)
                <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 text-xs text-slate-500 text-center">
                    Menampilkan 50 baris pertama. Silakan unduh berkas <strong>PDF</strong> atau <strong>Excel</strong> untuk melihat seluruh {{ count($reportData['logs']) }} baris data.
                </div>
            @endif
        @endif
    </div>

</div>
