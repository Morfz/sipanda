<div>
    {{-- Header Halaman --}}
    <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-lg shadow-sm shadow-indigo-200">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Registrasi Handphone & Cetak QR</h1>
                    <p class="text-sm font-medium text-slate-500">
                        Persetujuan izin bawa HP pegawai, penerbitan barcode kriptografis, dan cetak stiker Pos P2U
                    </p>
                </div>
            </div>
        </div>

        {{-- Tombol Aksi Utama --}}
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" 
                    wire:click="openLimitModal"
                    class="inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 shadow-sm transition">
                <svg class="w-4 h-4 me-1.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Batas HP: <span class="font-bold text-indigo-600 ms-1">{{ $currentLimit }} Unit</span>
            </button>

            <a href="{{ route('phones.stickers.mass') }}" 
               target="_blank"
               title="Cetak barcode QR ke lembar stiker A4 (24 stiker per lembar, ukuran 64x38 mm)"
               class="inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 shadow-sm transition">
                <svg class="w-4 h-4 me-1.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Cetak Stiker Massal A4
            </a>

            <button type="button" 
                    wire:click="openCreateModal"
                    class="inline-flex items-center px-4 py-2 text-xs font-semibold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shadow-indigo-300 transition">
                <svg class="w-4 h-4 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Daftarkan HP Pegawai
            </button>
        </div>
    </div>

    {{-- Kartu Ringkasan Statistik --}}
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Total HP Terdaftar</span>
                <span class="text-2xl font-black text-slate-900">{{ number_format($totalPhones, 0, ',', '.') }}</span>
                <span class="text-xs text-slate-500 block mt-0.5">Perangkat dalam sistem</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center font-bold">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-amber-500 block mb-1">Menunggu Persetujuan</span>
                <span class="text-2xl font-black text-amber-600">{{ number_format($totalPending, 0, ',', '.') }}</span>
                <span class="text-xs text-amber-700 block mt-0.5">Perlu diverifikasi admin</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-500 block mb-1">Disetujui (QR Aktif)</span>
                <span class="text-2xl font-black text-emerald-600">{{ number_format($totalApproved, 0, ',', '.') }}</span>
                <span class="text-xs text-emerald-700 block mt-0.5">Siap scan di Pos P2U</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-rose-500 block mb-1">Ditolak / Dicabut</span>
                <span class="text-2xl font-black text-rose-600">{{ number_format($totalRevokedOrRejected, 0, ',', '.') }}</span>
                <span class="text-xs text-rose-700 block mt-0.5">Tidak berlaku di P2U</span>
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
                       placeholder="Cari nama pegawai, NIP, merek, model, token QR, atau IMEI..."
                       class="w-full pl-10 pr-4 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
            </div>

            {{-- Filter Status --}}
            <div class="md:col-span-3">
                <select wire:model.live="filterStatus"
                        class="w-full py-2 px-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    <option value="">Semua Status Izin</option>
                    <option value="PENDING">Menunggu Persetujuan</option>
                    <option value="APPROVED">Disetujui (Approved)</option>
                    <option value="REJECTED">Ditolak (Rejected)</option>
                    <option value="REVOKED">Izin Dicabut (Revoked)</option>
                </select>
            </div>

            {{-- Filter Unit Kerja Pegawai --}}
            <div class="md:col-span-2">
                <select wire:model.live="filterUnit"
                        class="w-full py-2 px-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                    <option value="">Semua Unit</option>
                    @foreach ($availableUnits as $u)
                        <option value="{{ $u }}">{{ $u }}</option>
                    @endforeach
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

    {{-- Banner Aksi Massal Seleksi Stiker QR --}}
    @if (count($selectedPhones) > 0)
        <div class="mb-4 p-4 bg-indigo-50/90 border border-indigo-200 rounded-2xl flex items-center justify-between flex-wrap gap-3 shadow-sm">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-sm shadow-sm">
                    {{ count($selectedPhones) }}
                </span>
                <div>
                    <div class="text-sm font-bold text-indigo-950">
                        {{ count($selectedPhones) }} Handphone Terpilih
                    </div>
                    <div class="text-xs text-indigo-700">
                        Siap dicetak stiker QR ke lembar kertas A4
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('phones.stickers.mass', ['ids' => implode(',', $selectedPhones)]) }}" 
                   target="_blank"
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    <svg class="w-4 h-4 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak Terpilih ({{ count($selectedPhones) }} Stiker)
                </a>

                <button type="button" 
                        wire:click="deselectAll"
                        class="px-3.5 py-2 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 transition">
                    Batal Pilih
                </button>
            </div>
        </div>
    @endif

    {{-- Tabel Master Registrasi HP --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="w-10 px-4 py-3.5 text-center">
                            @php
                                $canSelect = empty($filterStatus) || $filterStatus === 'approved';
                            @endphp
                            <input type="checkbox" 
                                   wire:model.live="selectAll" 
                                   @disabled(!$canSelect)
                                   title="{{ $canSelect ? 'Pilih semua HP berstatus Disetujui di halaman/kueri ini' : 'Seleksi stiker massal hanya berlaku untuk status Disetujui' }}"
                                   class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                        </th>
                        <th class="px-5 py-3.5">Pegawai Pemilik</th>
                        <th class="px-5 py-3.5">Perangkat Handphone</th>
                        <th class="px-5 py-3.5">Kode Token QR</th>
                        <th class="px-5 py-3.5 text-center">Status Izin</th>
                        <th class="px-5 py-3.5">Persetujuan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($phones as $phone)
                        @php
                            $isSelected = in_array((string)$phone->id, array_map('strval', $selectedPhones));
                        @endphp
                        <tr class="transition-colors {{ $isSelected ? 'bg-indigo-50/50' : 'hover:bg-slate-50/80' }}">
                            {{-- Checkbox Seleksi --}}
                            <td class="w-10 px-4 py-4 text-center">
                                @if ($phone->isApproved())
                                    <input type="checkbox" 
                                           wire:model.live="selectedPhones" 
                                           value="{{ $phone->id }}"
                                           class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4 cursor-pointer">
                                @else
                                    <input type="checkbox" 
                                           disabled 
                                           title="Hanya handphone berstatus Disetujui (Approved) yang dapat dicetak stikernya"
                                           class="rounded border-slate-200 text-slate-300 w-4 h-4 cursor-not-allowed opacity-40">
                                @endif
                            </td>
                            {{-- Pegawai Pemilik --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center space-x-3">
                                    @if ($phone->employee->photo_url)
                                        <img src="{{ $phone->employee->photo_url }}" 
                                             alt="{{ $phone->employee->full_name }}" 
                                             class="w-9 h-9 rounded-full object-cover border border-slate-200 flex-shrink-0">
                                    @else
                                        <div class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center text-xs flex-shrink-0">
                                            {{ $phone->employee->initials }}
                                        </div>
                                    @endif
                                    <div>
                                        <span class="font-bold text-slate-900 block leading-tight">{{ $phone->employee->full_name }}</span>
                                        <div class="flex items-center space-x-1.5 mt-0.5">
                                            <span class="font-mono text-[11px] text-slate-500">{{ $phone->employee->nip }}</span>
                                            <span class="text-slate-300">&bull;</span>
                                            <span class="text-[11px] font-semibold text-indigo-600">{{ $phone->employee->unit }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Spesifikasi Perangkat --}}
                            <td class="px-5 py-4">
                                <div>
                                    <span class="font-bold text-slate-900 block leading-tight">{{ $phone->brand }} {{ $phone->model }}</span>
                                    <div class="flex items-center space-x-2 text-xs text-slate-500 mt-0.5">
                                        <span>Warna: <strong>{{ $phone->color }}</strong></span>
                                        @if ($phone->imei)
                                            <span class="text-slate-300">&bull;</span>
                                            <span class="font-mono text-[11px]" title="IMEI: {{ $phone->imei }}">IMEI: {{ Str::limit($phone->imei, 8) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Token QR --}}
                            <td class="px-5 py-4">
                                <div class="inline-flex items-center space-x-1.5 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">
                                    <span class="font-mono text-xs font-bold text-slate-800">{{ $phone->qr_token }}</span>
                                </div>
                            </td>

                            {{-- Status Izin --}}
                            <td class="px-5 py-4 text-center">
                                @if ($phone->status->value === 'APPROVED')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 me-1.5"></span>
                                        Disetujui
                                    </span>
                                @elseif ($phone->status->value === 'PENDING')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 me-1.5"></span>
                                        Menunggu
                                    </span>
                                @elseif ($phone->status->value === 'REJECTED')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400 me-1.5"></span>
                                        Ditolak
                                    </span>
                                @elseif ($phone->status->value === 'REVOKED')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 me-1.5"></span>
                                        Dicabut
                                    </span>
                                @endif
                            </td>

                            {{-- Info Persetujuan --}}
                            <td class="px-5 py-4 text-xs text-slate-500">
                                @if ($phone->isApproved() && $phone->approver)
                                    <span class="font-semibold text-slate-800 block">{{ $phone->approver->name }}</span>
                                    <span class="text-[11px] text-slate-400">{{ $phone->approved_at?->format('d/m/Y H:i') }} {{ \App\Models\Setting::timezoneAbbr() }}</span>
                                @elseif ($phone->isPending())
                                    <span class="italic text-amber-600">Menunggu Verifikasi</span>
                                @else
                                    <span>-</span>
                                @endif
                            </td>

                            {{-- Tombol Aksi --}}
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex items-center space-x-1">
                                    {{-- Lihat Detail & QR --}}
                                    <button type="button" 
                                            wire:click="showDetail({{ $phone->id }})"
                                            class="p-1.5 text-indigo-600 hover:text-indigo-800 hover:bg-indigo-50 rounded-lg transition"
                                            title="Lihat Detail & Pratinjau QR">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>

                                    {{-- Aksi Persetujuan jika PENDING --}}
                                    @if ($phone->isPending())
                                        <button type="button" 
                                                wire:click="confirmAction({{ $phone->id }}, 'approve')"
                                                class="p-1.5 text-emerald-600 hover:text-emerald-800 hover:bg-emerald-50 rounded-lg transition"
                                                title="Setujui Izin HP (Approve)">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </button>

                                        <button type="button" 
                                                wire:click="confirmAction({{ $phone->id }}, 'reject')"
                                                class="p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition"
                                                title="Tolak Pendaftaran (Reject)">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    @endif

                                    {{-- Aksi jika APPROVED: Cetak Stiker, Ganti QR, Cabut Izin --}}
                                    @if ($phone->isApproved())
                                        <a href="{{ route('phones.sticker', $phone->id) }}" 
                                           target="_blank"
                                           class="p-1.5 text-indigo-600 hover:text-indigo-800 hover:bg-indigo-50 rounded-lg transition"
                                           title="Cetak Stiker QR (PDF)">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                        </a>

                                        <button type="button" 
                                                wire:click="confirmAction({{ $phone->id }}, 'reissue')"
                                                class="p-1.5 text-amber-600 hover:text-amber-800 hover:bg-amber-50 rounded-lg transition"
                                                title="Ganti / Perbarui Token QR (Jika stiker rusak/bocor)">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                            </svg>
                                        </button>

                                        <button type="button" 
                                                wire:click="confirmAction({{ $phone->id }}, 'revoke')"
                                                class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition"
                                                title="Cabut Izin Bawa HP (Revoke)">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                            </svg>
                                        </button>
                                    @endif

                                    {{-- Edit Spesifikasi --}}
                                    <button type="button" 
                                            wire:click="openEditModal({{ $phone->id }})"
                                            class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition"
                                            title="Ubah Spesifikasi HP">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>

                                    {{-- Hapus (Soft Delete) --}}
                                    <button type="button" 
                                            wire:click="confirmDelete({{ $phone->id }})"
                                            class="p-1.5 text-rose-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                            title="Hapus Handphone">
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
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                    <p class="font-bold text-slate-700">Belum ada handphone yang sesuai kriteria</p>
                                    <p class="text-xs text-slate-400 mt-1">Gunakan tombol "Daftarkan HP Pegawai" untuk mendaftarkan handphone baru.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Navigasi Paginasi --}}
        @if ($phones->hasPages())
            <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $phones->links() }}
            </div>
        @endif
    </div>

    {{-- ========================================================================= --}}
    {{-- MODAL PENDAFTARAN / UBAH HANDPHONE --}}
    {{-- ========================================================================= --}}
    @if ($showFormModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
                     wire:click="$set('showFormModal', false)"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200">
                    <form wire:submit.prevent="savePhone">
                        <div class="bg-white px-6 pt-6 pb-4">
                            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                                <div>
                                    <h3 class="text-lg font-bold text-slate-900">
                                        {{ $phoneId ? 'Ubah Spesifikasi Handphone' : 'Pendaftaran Handphone Pegawai' }}
                                    </h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Identitas fisik perangkat untuk pencocokan visual di Pos P2U</p>
                                </div>
                                <button type="button" wire:click="$set('showFormModal', false)" class="text-slate-400 hover:text-slate-600 p-1">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <div class="space-y-4">
                                {{-- Pilih Pegawai --}}
                                {{-- Pilih Pegawai Pemilik (Searchable Combobox) --}}
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Pegawai Pemilik <span class="text-rose-500">*</span>
                                    </label>
                                    @if ($phoneId)
                                        {{-- Mode edit: Pegawai tidak dapat diubah --}}
                                        <div class="px-3.5 py-2.5 text-sm bg-slate-100 border border-slate-200 rounded-xl font-semibold text-slate-700 flex items-center gap-2.5">
                                            <div class="w-8 h-8 rounded-lg bg-slate-200 text-slate-700 flex items-center justify-center text-xs font-bold shrink-0">
                                                {{ substr(Employee::find($employee_id)?->full_name ?? 'P', 0, 1) }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-900">{{ Employee::find($employee_id)?->full_name }}</div>
                                                <div class="text-xs text-slate-500 font-mono">NIP: {{ Employee::find($employee_id)?->nip }} &bull; {{ Employee::find($employee_id)?->unit }}</div>
                                            </div>
                                        </div>
                                    @else
                                        <div x-data="{
                                            employees: {{ $employeesList->toJson() }},
                                            selectedId: '{{ $employee_id }}',
                                            query: '',
                                            selectedUnit: '',
                                            isOpen: false,
                                            highlightedIndex: 0,

                                            init() {
                                                if (this.$wire.employee_id) {
                                                    this.selectedId = String(this.$wire.employee_id);
                                                }
                                                this.$watch('$wire.employee_id', (val) => {
                                                    this.selectedId = val ? String(val) : '';
                                                });
                                            },

                                            get selectedEmployee() {
                                                if (!this.selectedId) return null;
                                                return this.employees.find(e => String(e.id) === String(this.selectedId)) || null;
                                            },

                                            get filteredEmployees() {
                                                const q = this.query.trim().toLowerCase();
                                                const unit = this.selectedUnit.toLowerCase();

                                                return this.employees.filter(emp => {
                                                    const matchUnit = !unit || (emp.unit && emp.unit.toLowerCase() === unit);
                                                    if (!matchUnit) return false;

                                                    if (!q) return true;

                                                    const nameMatch = emp.full_name && emp.full_name.toLowerCase().includes(q);
                                                    const nipMatch = emp.nip && emp.nip.includes(q);
                                                    const posMatch = emp.position && emp.position.toLowerCase().includes(q);

                                                    return nameMatch || nipMatch || posMatch;
                                                });
                                            },

                                            select(emp) {
                                                this.selectedId = String(emp.id);
                                                this.$wire.set('employee_id', String(emp.id));
                                                this.isOpen = false;
                                                this.query = '';
                                                this.selectedUnit = '';
                                            },

                                            clear() {
                                                this.selectedId = '';
                                                this.$wire.set('employee_id', '');
                                                this.query = '';
                                                this.isOpen = true;
                                                this.$nextTick(() => {
                                                    if (this.$refs.searchInput) {
                                                        this.$refs.searchInput.focus();
                                                    }
                                                });
                                            },

                                            selectHighlighted() {
                                                const list = this.filteredEmployees;
                                                if (list.length > 0 && list[this.highlightedIndex]) {
                                                    this.select(list[this.highlightedIndex]);
                                                }
                                            },

                                            onArrowDown() {
                                                if (!this.isOpen) {
                                                    this.isOpen = true;
                                                    return;
                                                }
                                                const count = this.filteredEmployees.length;
                                                if (count > 0) {
                                                    this.highlightedIndex = (this.highlightedIndex + 1) % count;
                                                    this.scrollIntoView();
                                                }
                                            },

                                            onArrowUp() {
                                                if (!this.isOpen) {
                                                    this.isOpen = true;
                                                    return;
                                                }
                                                const count = this.filteredEmployees.length;
                                                if (count > 0) {
                                                    this.highlightedIndex = (this.highlightedIndex - 1 + count) % count;
                                                    this.scrollIntoView();
                                                }
                                            },

                                            scrollIntoView() {
                                                this.$nextTick(() => {
                                                    const container = this.$refs.listContainer;
                                                    const item = container?.children[this.highlightedIndex];
                                                    if (item && container) {
                                                        const top = item.offsetTop;
                                                        const bottom = top + item.offsetHeight;
                                                        if (top < container.scrollTop) {
                                                            container.scrollTop = top;
                                                        } else if (bottom > container.scrollTop + container.offsetHeight) {
                                                            container.scrollTop = bottom - container.offsetHeight;
                                                        }
                                                    }
                                                });
                                            }
                                        }" class="relative" @click.outside="isOpen = false">
                                            {{-- Input hidden sinkronisasi Livewire --}}
                                            <input type="hidden" wire:model="employee_id" :value="selectedId">

                                            {{-- KEADAAN 1: Pegawai Sudah Dipilih --}}
                                            <template x-if="selectedEmployee">
                                                <div class="flex items-center justify-between p-2.5 bg-indigo-50/70 border-2 border-indigo-200 rounded-xl transition">
                                                    <div class="flex items-center gap-2.5 min-w-0">
                                                        <div class="w-9 h-9 rounded-lg bg-indigo-600 text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-sm"
                                                             x-text="selectedEmployee.full_name ? selectedEmployee.full_name.substring(0, 2).toUpperCase() : 'PG'">
                                                        </div>
                                                        <div class="min-w-0">
                                                            <div class="font-bold text-slate-900 text-sm truncate" x-text="selectedEmployee.full_name"></div>
                                                            <div class="flex items-center gap-1.5 text-xs text-slate-500">
                                                                <span class="font-mono text-slate-600" x-text="'NIP: ' + selectedEmployee.nip"></span>
                                                                <span>&bull;</span>
                                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-indigo-100 text-indigo-700" 
                                                                      x-text="selectedEmployee.unit"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <button type="button" 
                                                            @click="clear()" 
                                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 bg-white hover:bg-indigo-100/70 border border-indigo-200 rounded-lg shadow-sm transition shrink-0 ml-2">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                        </svg>
                                                        Ganti Pegawai
                                                    </button>
                                                </div>
                                            </template>

                                            {{-- KEADAAN 2: Belum Dipilih / Sedang Mencari --}}
                                            <template x-if="!selectedEmployee">
                                                <div>
                                                    {{-- Input Pencarian --}}
                                                    <div class="relative">
                                                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                                            </svg>
                                                        </div>
                                                        <input type="text"
                                                               x-ref="searchInput"
                                                               x-model="query"
                                                               @focus="isOpen = true"
                                                               @keydown.arrow-down.prevent="onArrowDown()"
                                                               @keydown.arrow-up.prevent="onArrowUp()"
                                                               @keydown.enter.prevent="selectHighlighted()"
                                                               @keydown.escape="isOpen = false"
                                                               placeholder="Ketik nama atau NIP pegawai... (100+ pegawai didukung)"
                                                               class="w-full pl-10 pr-9 py-2.5 text-sm bg-slate-50 border rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('employee_id') border-rose-300 bg-rose-50/30 @else border-slate-200 @enderror">

                                                        {{-- Tombol bersihkan teks pencarian --}}
                                                        <button type="button" 
                                                                x-show="query.length > 0" 
                                                                @click="query = ''; $refs.searchInput.focus()" 
                                                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                            </svg>
                                                        </button>
                                                    </div>

                                                    {{-- Filter Cepat Unit Kerja --}}
                                                    <div class="flex items-center gap-1.5 mt-1.5 overflow-x-auto pb-0.5 text-[11px]">
                                                        <span class="text-slate-400 text-[10px] font-semibold uppercase tracking-wider mr-0.5 shrink-0">Filter:</span>
                                                        <button type="button" 
                                                                @click="selectedUnit = ''; isOpen = true"
                                                                :class="selectedUnit === '' ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                                                class="px-2 py-0.5 rounded-md transition shrink-0">
                                                            Semua Unit
                                                        </button>
                                                        @foreach ($availableUnits as $unit)
                                                            <button type="button"
                                                                    @click="selectedUnit = (selectedUnit === '{{ $unit }}' ? '' : '{{ $unit }}'); isOpen = true"
                                                                    :class="selectedUnit === '{{ $unit }}' ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                                                    class="px-2 py-0.5 rounded-md transition shrink-0">
                                                                {{ $unit }}
                                                            </button>
                                                        @endforeach
                                                    </div>

                                                    {{-- Daftar Hasil Dropdown --}}
                                                    <div x-show="isOpen"
                                                         x-transition:enter="transition ease-out duration-100"
                                                         x-transition:enter-start="opacity-0 transform scale-95"
                                                         x-transition:enter-end="opacity-100 transform scale-100"
                                                         x-transition:leave="transition ease-in duration-75"
                                                         x-transition:leave-start="opacity-100 transform scale-100"
                                                         x-transition:leave-end="opacity-0 transform scale-95"
                                                         class="absolute z-30 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl overflow-hidden">
                                                        
                                                        {{-- Header Hasil --}}
                                                        <div class="px-3 py-1.5 bg-slate-50 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                                                            <span>Ditemukan <strong class="text-indigo-600" x-text="filteredEmployees.length"></strong> pegawai</span>
                                                            <span class="text-[10px] text-slate-400">Gunakan panah &uarr;&darr; &amp; Enter</span>
                                                        </div>

                                                        {{-- Kontainer Item Pegawai --}}
                                                        <div x-ref="listContainer" class="max-h-56 overflow-y-auto divide-y divide-slate-100">
                                                            <template x-for="(emp, index) in filteredEmployees" :key="emp.id">
                                                                <div @click="select(emp)"
                                                                     @mouseenter="highlightedIndex = index"
                                                                     :class="{
                                                                         'bg-indigo-50/80 text-indigo-900 border-l-4 border-indigo-600': highlightedIndex === index,
                                                                         'hover:bg-slate-50 text-slate-800 border-l-4 border-transparent': highlightedIndex !== index
                                                                     }"
                                                                     class="px-3.5 py-2.5 cursor-pointer flex items-center justify-between transition text-left">
                                                                    <div class="flex items-center gap-2.5 min-w-0">
                                                                        <div class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-xs shrink-0"
                                                                             :class="highlightedIndex === index ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700'"
                                                                             x-text="emp.full_name ? emp.full_name.substring(0, 2).toUpperCase() : 'PG'">
                                                                        </div>
                                                                        <div class="min-w-0">
                                                                            <div class="font-bold text-sm truncate" x-text="emp.full_name"></div>
                                                                            <div class="text-xs text-slate-500 font-mono flex items-center gap-1.5">
                                                                                <span x-text="'NIP: ' + emp.nip"></span>
                                                                                <template x-if="emp.position">
                                                                                    <span class="text-slate-400 font-sans" x-text="'&bull; ' + emp.position"></span>
                                                                                </template>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider shrink-0 ml-2"
                                                                          :class="highlightedIndex === index ? 'bg-indigo-200 text-indigo-900' : 'bg-slate-100 text-slate-600'"
                                                                          x-text="emp.unit">
                                                                    </span>
                                                                </div>
                                                            </template>

                                                            {{-- Jika Pencarian Kosong --}}
                                                            <div x-show="filteredEmployees.length === 0" class="p-5 text-center text-slate-400">
                                                                <svg class="w-8 h-8 mx-auto text-slate-300 mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                                                </svg>
                                                                <p class="text-xs font-semibold text-slate-600">Tidak ada pegawai yang cocok</p>
                                                                <p class="text-[11px] text-slate-400 mt-0.5">Pastikan ejaan nama atau NIP sudah benar</p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    @endif
                                    @error('employee_id')
                                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Merek & Model HP --}}
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                            Merek HP <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="text" 
                                               wire:model="brand"
                                               placeholder="Contoh: Samsung, iPhone"
                                               class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('brand') border-rose-300 @enderror">
                                        @error('brand')
                                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                            Tipe / Model <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="text" 
                                               wire:model="model"
                                               placeholder="Contoh: Galaxy S23"
                                               class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('model') border-rose-300 @enderror">
                                        @error('model')
                                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                {{-- Warna Fisik & Nomor Kontak HP --}}
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                            Warna Fisik HP <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="text" 
                                               wire:model="color"
                                               placeholder="Contoh: Hitam, Biru"
                                               class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('color') border-rose-300 @enderror">
                                        @error('color')
                                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                            No. SIM Card (Opsional)
                                        </label>
                                        <input type="text" 
                                               wire:model="phone_number"
                                               placeholder="081234567890"
                                               class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    </div>
                                </div>

                                {{-- IMEI (Opsional) --}}
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Nomor IMEI (Opsional)
                                    </label>
                                    <input type="text" 
                                           wire:model="imei"
                                           placeholder="15 digit IMEI perangkat (tekan *#06# pada HP)"
                                           class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <p class="text-[11px] text-slate-400 mt-1">Sesuai UU PDP No. 27/2022, IMEI bersifat opsional dan hanya untuk pencatatan internal.</p>
                                </div>

                                {{-- Catatan --}}
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Catatan / Keterangan Khusus
                                    </label>
                                    <textarea wire:model="notes" 
                                              rows="2"
                                              placeholder="Misal: Casing bertransparan, layar retak halus di sudut kanan atas..."
                                              class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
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
                                <span wire:loading.remove wire:target="savePhone">Simpan Pendaftaran</span>
                                <span wire:loading wire:target="savePhone">Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL RINCIAN & PRATINJAU STIKER QR --}}
    {{-- ========================================================================= --}}
    @if ($showDetailModal && $selectedPhone)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
                     wire:click="$set('showDetailModal', false)"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-200">
                    <div class="bg-white p-6">
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">
                                    Kartu Identitas Stiker QR
                                </h3>
                                <p class="text-xs text-slate-500">Pratinjau fisik barcode untuk ditempel pada bodi handphone</p>
                            </div>
                            <button type="button" wire:click="$set('showDetailModal', false)" class="text-slate-400 hover:text-slate-600 p-1">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {{-- Tampilan Stiker Kartu --}}
                        <div class="p-4 bg-slate-50 border-2 border-slate-800 rounded-2xl mb-4 text-center">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">
                                SIPANDA &bull; {{ strtoupper(\App\Models\Setting::institutionName()) }}
                            </span>
                            
                            {{-- Gambar QR Code --}}
                            <div class="my-3 flex justify-center">
                                @if ($qrSvgUri)
                                    <img src="{{ $qrSvgUri }}" alt="QR Code" class="w-36 h-36 bg-white p-2 rounded-xl border border-slate-300 shadow-sm">
                                @endif
                            </div>

                            <span class="font-mono text-xs font-black text-indigo-700 bg-indigo-50 px-3 py-1 rounded-lg border border-indigo-200 block mb-2">
                                {{ $selectedPhone->qr_token }}
                            </span>

                            <div class="text-left bg-white p-3 rounded-xl border border-slate-200 text-xs space-y-1">
                                <div><span class="text-slate-400">Pegawai:</span> <strong class="text-slate-900">{{ $selectedPhone->employee->full_name }}</strong></div>
                                <div><span class="text-slate-400">NIP:</span> <span class="font-mono font-semibold">{{ $selectedPhone->employee->nip }}</span></div>
                                <div><span class="text-slate-400">Unit Kerja:</span> <span class="font-semibold text-indigo-700">{{ $selectedPhone->employee->unit }}</span></div>
                                <div><span class="text-slate-400">Perangkat:</span> <strong class="text-slate-900">{{ $selectedPhone->device_name }}</strong></div>
                                <div><span class="text-slate-400">Status Izin:</span> 
                                    @if ($selectedPhone->isApproved())
                                        <span class="font-bold text-emerald-600">Disetujui (QR Aktif)</span>
                                    @else
                                        <span class="font-bold text-amber-600">{{ $selectedPhone->status->label() }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if ($selectedPhone->notes)
                            <div class="p-3 bg-amber-50/60 rounded-xl border border-amber-100 text-xs text-amber-800">
                                <strong>Catatan:</strong> {{ $selectedPhone->notes }}
                            </div>
                        @endif
                    </div>

                    <div class="bg-slate-50 px-6 py-4 flex items-center justify-between border-t border-slate-100">
                        <button type="button" 
                                wire:click="$set('showDetailModal', false)"
                                class="px-4 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition">
                            Tutup
                        </button>

                        @if ($selectedPhone->isApproved())
                            <a href="{{ route('phones.sticker', $selectedPhone->id) }}" 
                               target="_blank"
                               class="inline-flex items-center px-4 py-2 text-xs font-semibold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
                                <svg class="w-4 h-4 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                                Cetak PDF Stiker
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL KONFIRMASI AKSI (APPROVE / REJECT / REVOKE / REISSUE) --}}
    {{-- ========================================================================= --}}
    @if ($showActionModal && $actionTargetPhone)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
                     wire:click="$set('showActionModal', false)"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-200">
                    <form wire:submit.prevent="executeAction">
                        <div class="bg-white p-6">
                            <div class="flex items-start space-x-3.5 mb-4">
                                @if ($actionType === 'approve')
                                    <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-slate-900">Setujui Izin Handphone?</h3>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Menyetujui pendaftaran perangkat <strong>{{ $actionTargetPhone->device_name }}</strong> milik <strong>{{ $actionTargetPhone->employee->full_name }}</strong>.
                                        </p>
                                    </div>
                                @elseif ($actionType === 'reject')
                                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-slate-900">Tolak Pendaftaran Handphone?</h3>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Menolak permohonan bawa handphone <strong>{{ $actionTargetPhone->device_name }}</strong>.
                                        </p>
                                    </div>
                                @elseif ($actionType === 'revoke')
                                    <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-slate-900">Cabut Izin Bawa Handphone?</h3>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Mencabut izin HP <strong>{{ $actionTargetPhone->device_name }}</strong>. Pemindaian stiker di Pos P2U otomatis ditolak.
                                        </p>
                                    </div>
                                @elseif ($actionType === 'reissue')
                                    <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-slate-900">Ganti / Terbitkan Ulang QR Token?</h3>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Membatalkan token lama (<strong>{{ $actionTargetPhone->qr_token }}</strong>) dan menerbitkan token acak baru.
                                        </p>
                                    </div>
                                @endif
                            </div>

                            {{-- Form Alasan untuk Penolakan / Pencabutan --}}
                            @if (in_array($actionType, ['reject', 'revoke']))
                                <div class="mt-3">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Alasan {{ $actionType === 'reject' ? 'Penolakan' : 'Pencabutan Izin' }} (Opsional)
                                    </label>
                                    <input type="text" 
                                           wire:model="actionReason"
                                           placeholder="Contoh: Pegawai mutasi tugas, HP rusak fisik, pelanggaran tata tertib..."
                                           class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                            @endif
                        </div>

                        <div class="bg-slate-50 px-6 py-3.5 flex items-center justify-end space-x-2 border-t border-slate-100">
                            <button type="button" 
                                    wire:click="$set('showActionModal', false)"
                                    class="px-4 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" 
                                    class="px-4 py-2 text-xs font-semibold rounded-xl text-white transition {{ $actionType === 'approve' ? 'bg-emerald-600 hover:bg-emerald-700' : ($actionType === 'reissue' ? 'bg-amber-600 hover:bg-amber-700' : 'bg-rose-600 hover:bg-rose-700') }}">
                                Konfirmasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL PENGATURAN BATAS MAKSIMAL HP PER PEGAWAI --}}
    {{-- ========================================================================= --}}
    @if ($showLimitModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
                     wire:click="$set('showLimitModal', false)"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-200">
                    <form wire:submit.prevent="saveLimit">
                        <div class="bg-white p-6">
                            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">
                                        Aturan Batas Kepemilikan HP
                                    </h3>
                                    <p class="text-xs text-slate-500">Konfigurasi batas maksimal perangkat per pegawai</p>
                                </div>
                                <button type="button" wire:click="$set('showLimitModal', false)" class="text-slate-400 hover:text-slate-600 p-1">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <div class="space-y-3">
                                <p class="text-xs text-slate-600 leading-relaxed">
                                    Sesuai aturan bisnis Bagian 4 dan Acceptance Criteria M3, setiap pegawai dibatasi jumlah handphone yang boleh didaftarkan ke dalam sistem SIPANDA.
                                </p>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Batas Maksimal Handphone (Unit)
                                    </label>
                                    <input type="number" 
                                           wire:model="maxPhonesLimit"
                                           min="1" 
                                           max="10"
                                           class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('maxPhonesLimit') border-rose-300 @enderror">
                                    @error('maxPhonesLimit')
                                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="p-3 bg-indigo-50/60 rounded-xl border border-indigo-100 text-[11px] text-indigo-900">
                                    Pengaturan saat ini: <strong>{{ $currentLimit }} handphone</strong> per pegawai. Perubahan batas berlaku seketika untuk pendaftaran berikutnya.
                                </div>
                            </div>
                        </div>

                        <div class="bg-slate-50 px-6 py-3.5 flex items-center justify-end space-x-2 border-t border-slate-100">
                            <button type="button" 
                                    wire:click="$set('showLimitModal', false)"
                                    class="px-4 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" 
                                    class="px-4 py-2 text-xs font-semibold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
                                Simpan Batas
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL KONFIRMASI HAPUS PERANGKAT HP --}}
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
                                <h3 class="text-base font-bold text-slate-900">Hapus Handphone?</h3>
                                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                    Apakah Anda yakin ingin menghapus data perangkat <strong class="text-slate-800">{{ $deletingDeviceName }}</strong>?
                                </p>
                                <p class="text-[11px] text-slate-400 mt-2 bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                                    Data ini menggunakan mekanisme <em>Soft Delete</em> (riwayat scan di Pos P2U tidak akan hilang demi keselamatan data audit).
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
                                wire:click="deletePhone"
                                class="px-4 py-2 text-xs font-semibold rounded-xl text-white bg-rose-600 hover:bg-rose-700 shadow-sm transition">
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
