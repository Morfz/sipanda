<div class="space-y-6">

    <!-- Notifikasi Flash -->
    @if (session()->has('success'))
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 shadow-sm flex items-start space-x-3">
            <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-sm font-bold text-emerald-900">Pengaturan Diperbarui</h4>
                <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 shadow-sm flex items-start space-x-3">
            <div class="w-8 h-8 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-sm font-bold text-rose-900">Perhatian</h4>
                <p class="text-xs text-rose-700 mt-0.5">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    <!-- KARTU PRATINJAU LANGSUNG KOP SURAT (LIVE PREVIEW) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <span class="w-2 h-5 rounded-full bg-indigo-600 inline-block"></span>
                    <span>Pratinjau Kop Surat Resmi Naskah Dinas (Real-Time)</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">Tampilan langsung kop naskah dinas dan blok tanda tangan pada cetakan dokumen PDF dan ekspor Excel</p>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 self-start sm:self-auto">
                Pratinjau Otomatis
            </span>
        </div>

        <!-- Kanvas Kop Surat Dinamis -->
        <div class="bg-slate-50 rounded-xl p-5 border border-slate-200 shadow-inner">
            <div class="bg-white rounded-lg p-5 border border-slate-200 shadow-sm max-w-4xl mx-auto">
                <!-- Header Kop Tabel -->
                <div class="border-b-[3px] border-double border-slate-900 pb-3 mb-3">
                    <table class="w-full">
                        <tr>
                            <td class="w-20 align-middle text-left pe-3">
                                @if ($new_logo)
                                    <img src="{{ $new_logo->temporaryUrl() }}" alt="Pratinjau Logo" class="w-16 h-16 object-contain">
                                @elseif ($current_logo_url)
                                    <img src="{{ $current_logo_url }}" alt="Logo Instansi" class="w-16 h-16 object-contain">
                                @else
                                    <img src="{{ asset('images/logo-kemenimipas.png') }}" alt="Logo Instansi" class="w-16 h-16 object-contain">
                                @endif
                            </td>
                            <td class="align-middle text-center">
                                <h2 class="text-xs font-bold text-slate-900 tracking-wide uppercase">
                                    {{ !empty($institution_ministry) ? $institution_ministry : 'KEMENTERIAN IMIGRASI DAN PEMASYARAKATAN REPUBLIK INDONESIA' }}
                                </h2>
                                <h3 class="text-[11px] font-bold text-slate-800 tracking-wide uppercase mt-0.5">
                                    {{ !empty($institution_regional_office) ? $institution_regional_office : 'KANTOR WILAYAH KALIMANTAN SELATAN' }}
                                </h3>
                                <h1 class="text-sm font-black text-slate-950 tracking-wider uppercase mt-0.5">
                                    {{ !empty($institution_name) ? $institution_name : 'LEMBAGA PEMASYARAKATAN NARKOTIKA KELAS IIA BANJARMASIN' }}
                                </h1>
                                <p class="text-[10px] text-slate-600 mt-1">
                                    {{ !empty($institution_address) ? $institution_address : 'Alamat kantor instansi' }}
                                </p>
                                <p class="text-[10px] text-slate-500">
                                    @if(!empty($institution_phone)) <span>Telepon: {{ $institution_phone }}</span> @endif
                                    @if(!empty($institution_email)) <span> &bull; Email: {{ $institution_email }}</span> @endif
                                    @if(!empty($institution_website)) <span> &bull; Laman: {{ $institution_website }}</span> @endif
                                </p>
                            </td>
                            <td class="w-20"></td>
                        </tr>
                    </table>
                </div>

                <!-- Judul Naskah Contoh -->
                <div class="text-center my-3">
                    <h4 class="text-xs font-bold uppercase underline text-slate-900">LAPORAN PENGAWASAN KELUAR-MASUK HANDPHONE PEGAWAI (SIPANDA)</h4>
                    <p class="text-[10px] text-slate-500 mt-0.5">Pos Pemeriksaan: <strong>{{ !empty($post_name) ? $post_name : 'Pos Pintu Utama (P2U)' }}</strong></p>
                </div>

                <!-- Pratinjau Blok Tanda Tangan -->
                <div class="grid grid-cols-2 gap-8 text-center text-xs mt-6 pt-3 border-t border-dashed border-slate-200">
                    <div>
                        <p class="text-slate-600">Mengetahui / Memeriksa,</p>
                        <p class="font-bold text-slate-800 mt-0.5">{{ !empty($kakplp_title) ? $kakplp_title : 'Kepala Kesatuan Pengamanan Lapas (Ka.KPLP)' }}</p>
                        <div class="h-12 flex items-center justify-center text-[10px] text-slate-300 italic">(Tanda Tangan)</div>
                        <p class="font-bold text-slate-900 underline">{{ !empty($kakplp_name) ? $kakplp_name : 'Nama Pejabat Ka.KPLP' }}</p>
                        <p class="text-[11px] text-slate-600 font-mono">NIP. {{ !empty($kakplp_nip) ? $kakplp_nip : '19xxxxxxxxxxxxxxx' }}</p>
                    </div>
                    <div>
                        <p class="text-slate-600">{{ !empty($institution_city) ? $institution_city : 'Kota' }}, {{ now()->translatedFormat('d F Y') }}</p>
                        <p class="font-bold text-slate-800 mt-0.5">{{ !empty($kalapas_title) ? $kalapas_title : 'Kepala Lembaga Pemasyarakatan' }}</p>
                        <div class="h-12 flex items-center justify-center text-[10px] text-slate-300 italic">(Tanda Tangan)</div>
                        <p class="font-bold text-slate-900 underline">{{ !empty($kalapas_name) ? $kalapas_name : 'Nama Pejabat Kalapas' }}</p>
                        <p class="text-[11px] text-slate-600 font-mono">NIP. {{ !empty($kalapas_nip) ? $kalapas_nip : '19xxxxxxxxxxxxxxx' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form wire:submit="saveSettings" class="space-y-6">

        <!-- Bagian 1: Hierarki Kementerian & Kantor Wilayah (Baris 1 & 2 Kop Surat) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <span class="w-2 h-5 rounded-full bg-blue-600 inline-block"></span>
                    <span>Hierarki Kementerian & Kantor Wilayah (Header Kop Naskah Dinas)</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">Dicetak pada baris ke-1 dan ke-2 di bagian teratas kop naskah dinas resmi laporan PDF</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Kementerian / Lembaga Induk -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Kementerian / Lembaga Induk (Baris 1 Kop) <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           wire:model.live.debounce.300ms="institution_ministry" 
                           placeholder="Contoh: KEMENTERIAN IMIGRASI DAN PEMASYARAKATAN REPUBLIK INDONESIA"
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-semibold uppercase">
                    @error('institution_ministry') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-[11px] text-slate-400 mt-1">Gunakan huruf kapital sesuai pedoman tata naskah dinas kementerian.</p>
                </div>

                <!-- Kantor Wilayah -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Kantor Wilayah / Kanwil (Baris 2 Kop) <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           wire:model.live.debounce.300ms="institution_regional_office" 
                           placeholder="Contoh: KANTOR WILAYAH KALIMANTAN SELATAN"
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-semibold uppercase">
                    @error('institution_regional_office') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-[11px] text-slate-400 mt-1">Dapat disesuaikan secara bebas sesuai wilayah kerja Lapas/Rutan (mis. KANTOR WILAYAH KALIMANTAN SELATAN, KANTOR WILAYAH JAWA BARAT, dll).</p>
                </div>
            </div>
        </div>

        <!-- Bagian 2: Identitas Satuan Kerja (Satker / UPT) & Pos Pengawasan -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <span class="w-2 h-5 rounded-full bg-indigo-600 inline-block"></span>
                    <span>Identitas Satuan Kerja (UPT) & Pos Pemeriksaan</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">Informasi satuan kerja operasional, alamat kantor, kontak dinas, dan penamaan pos pengawasan</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Nama Resmi Satker -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Nama Resmi Satuan Kerja / Lapas (Baris 3 Kop) <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           wire:model.live.debounce.300ms="institution_name" 
                           placeholder="Contoh: Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin"
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-bold">
                    @error('institution_name') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Nama Singkat Satker -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Nama Singkat Satuan Kerja <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           wire:model.live.debounce.300ms="institution_short_name" 
                           placeholder="Contoh: Lapas Narkotika Banjarmasin"
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-medium">
                    @error('institution_short_name') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-[11px] text-slate-400 mt-1">Ditampilkan pada judul bilah navigasi kiri (sidebar) dan header aplikasi.</p>
                </div>

                <!-- Kota Domisili Penerbitan Dokumen -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Kota / Domisili Penerbitan Dokumen <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           wire:model.live.debounce.300ms="institution_city" 
                           placeholder="Contoh: Banjarmasin"
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-medium">
                    @error('institution_city') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-[11px] text-slate-400 mt-1">Dicantumkan pada titimangsa blok tanda tangan berita acara (mis. "Banjarmasin, 16 November 2026").</p>
                </div>

                <!-- Alamat Lengkap Kantor -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Alamat Lengkap Kantor <span class="text-rose-500">*</span>
                    </label>
                    <textarea wire:model.live.debounce.300ms="institution_address" 
                              rows="2"
                              placeholder="Contoh: Jl. Pangeran Drajat No. 59, Kesambi, Kota Banjarmasin, Kalimantan Selatan 45133"
                              class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"></textarea>
                    @error('institution_address') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Nomor Telepon / Fax -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Nomor Telepon / Kontak <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           wire:model.live.debounce.300ms="institution_phone" 
                           placeholder="Contoh: (0231) 203875"
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    @error('institution_phone') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Alamat Surel / Email Resmi -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Alamat Surel (Email) Resmi
                    </label>
                    <input type="email" 
                           wire:model.live.debounce.300ms="institution_email" 
                           placeholder="Contoh: lapasnarkotika.banjarmasin@kemenkumham.go.id"
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-mono">
                    @error('institution_email') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Laman Web / Situs Resmi -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Laman Web (Website) Resmi
                    </label>
                    <input type="text" 
                           wire:model.live.debounce.300ms="institution_website" 
                           placeholder="Contoh: lapasbanjarmasin.kemenkumham.go.id"
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-mono">
                    @error('institution_website') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Nama Pos Pengawasan Utama -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Nama Pos Pengawasan Utama <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           wire:model.live.debounce.300ms="post_name" 
                           placeholder="Contoh: Pos Pintu Utama (P2U)"
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-medium">
                    @error('post_name') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <!-- Bagian 3: Logo Instansi (Kop Surat Laporan) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <span class="w-2 h-5 rounded-full bg-amber-500 inline-block"></span>
                    <span>Logo Instansi (Kop Surat Laporan)</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">Logo resmi yang ditampilkan di sisi kiri kop naskah dinas PDF laporan pengawasan</p>
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6">
                <!-- Pratinjau Logo Saat Ini -->
                <div class="w-24 h-24 rounded-2xl border border-slate-200 bg-slate-50 p-2 flex items-center justify-center shrink-0 shadow-xs">
                    @if ($new_logo)
                        <img src="{{ $new_logo->temporaryUrl() }}" alt="Logo Baru" class="max-w-full max-h-full object-contain">
                    @elseif ($current_logo_url)
                        <img src="{{ $current_logo_url }}" alt="Logo Instansi" class="max-w-full max-h-full object-contain">
                    @else
                        <img src="{{ asset('images/logo-kemenimipas.png') }}" alt="Logo Instansi" class="max-w-full max-h-full object-contain">
                    @endif
                </div>

                <!-- Input Unggah & Tombol Reset -->
                <div class="flex-1 space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Unggah Logo Instansi Kustom (Opsional)
                        </label>
                        <input type="file" 
                               wire:model="new_logo" 
                               accept="image/png,image/jpeg,image/webp"
                               class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        @error('new_logo') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        <p class="text-[11px] text-slate-400 mt-1">Format gambar: PNG (transparan disarankan), JPG, atau WEBP. Ukuran maksimal 2 MB.</p>
                    </div>

                    <div class="flex items-center space-x-3">
                        <button type="button" 
                                wire:click="resetLogo" 
                                class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-lg text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 transition">
                            <svg class="w-3.5 h-3.5 me-1.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            Kembalikan ke Logo Bawaan Kementerian
                        </button>

                        <div wire:loading wire:target="new_logo" class="text-xs text-indigo-600 font-semibold flex items-center">
                            <svg class="animate-spin w-3.5 h-3.5 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            Mengunggah logo...
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bagian 4: Pejabat Berwenang Penandatangan Laporan Otomatis -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <span class="w-2 h-5 rounded-full bg-purple-600 inline-block"></span>
                    <span>Pejabat Penandatangan Laporan Otomatis</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">Dicantumkan pada blok tanda tangan berita acara dan rekapitulasi pengawasan harian/bulanan</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Pemeriksa: Ka.KPLP / Ka.KPR -->
                <div class="bg-slate-50 p-5 rounded-xl border border-slate-200 space-y-3">
                    <h4 class="text-xs font-bold text-indigo-900 uppercase tracking-wider flex items-center space-x-1.5">
                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                        <span>Pemeriksa (Pihak Pertama)</span>
                    </h4>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Sebutan Jabatan <span class="text-rose-500">*</span></label>
                        <input type="text" 
                               wire:model.live.debounce.300ms="kakplp_title" 
                               placeholder="Contoh: Kepala Kesatuan Pengamanan Lapas (Ka.KPLP)"
                               class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-semibold">
                        @error('kakplp_title') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        <p class="text-[10px] text-slate-400 mt-0.5">Dapat diganti misal menjadi "Kepala Kesatuan Pengamanan Rutan (Ka.KPR)".</p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                        <input type="text" 
                               wire:model.live.debounce.300ms="kakplp_name" 
                               placeholder="Contoh: Dedi Supriyadi, S.H."
                               class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        @error('kakplp_name') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">NIP Pemeriksa <span class="text-rose-500">*</span></label>
                        <input type="text" 
                               wire:model.live.debounce.300ms="kakplp_nip" 
                               placeholder="Contoh: 198204152003121002"
                               class="w-full text-xs font-mono rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        @error('kakplp_nip') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Pengesah: Kalapas / Karutan -->
                <div class="bg-slate-50 p-5 rounded-xl border border-slate-200 space-y-3">
                    <h4 class="text-xs font-bold text-purple-900 uppercase tracking-wider flex items-center space-x-1.5">
                        <span class="w-2 h-2 rounded-full bg-purple-600"></span>
                        <span>Pengesah (Pihak Kedua / Pimpinan)</span>
                    </h4>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Sebutan Jabatan <span class="text-rose-500">*</span></label>
                        <input type="text" 
                               wire:model.live.debounce.300ms="kalapas_title" 
                               placeholder="Contoh: Kepala Lembaga Pemasyarakatan"
                               class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm font-semibold">
                        @error('kalapas_title') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        <p class="text-[10px] text-slate-400 mt-0.5">Dapat diganti misal menjadi "Kepala Rumah Tahanan Negara" atau "Kepala Balai Pemasyarakatan".</p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                        <input type="text" 
                               wire:model.live.debounce.300ms="kalapas_name" 
                               placeholder="Contoh: Yusup Gunawan, A.Md.I.P., S.H., M.H."
                               class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        @error('kalapas_name') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">NIP Pengesah <span class="text-rose-500">*</span></label>
                        <input type="text" 
                               wire:model.live.debounce.300ms="kalapas_nip" 
                               placeholder="Contoh: 197505121998031001"
                               class="w-full text-xs font-mono rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        @error('kalapas_nip') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <!-- Bagian 5: Kebijakan Operasional & Batasan Sistem -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <span class="w-2 h-5 rounded-full bg-emerald-600 inline-block"></span>
                    <span>Kebijakan Operasional & Batasan Sistem</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">Konfigurasi batasan handphone, retensi cadangan data, dan format kode QR</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Batas Maksimal HP -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Batas Maksimal HP per Pegawai <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex items-center space-x-3">
                        <input type="number" 
                               min="1" 
                               max="5" 
                               wire:model="max_phones_per_employee" 
                               class="w-24 text-sm font-bold text-center rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        <span class="text-xs text-slate-500">Perangkat (Standar SOP: 2)</span>
                    </div>
                    @error('max_phones_per_employee') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-[11px] text-slate-400 mt-1.5">Sistem menolak registrasi baru jika kuota pegawai tercapai.</p>
                </div>

                <!-- Retensi Cadangan Data -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Masa Retensi Cadangan Data <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex items-center space-x-3">
                        <input type="number" 
                               min="1" 
                               max="365" 
                               wire:model="backup_retention_days" 
                               class="w-24 text-sm font-bold text-center rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        <span class="text-xs text-slate-500">Hari (Default: 30)</span>
                    </div>
                    @error('backup_retention_days') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-[11px] text-slate-400 mt-1.5">Arsip cadangan lama yang melewati batas ini akan dibersihkan otomatis.</p>
                </div>

                <!-- Prefiks Kode QR -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Prefiks Token QR Baru <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           wire:model="qr_prefix" 
                           placeholder="SIPANDA-"
                           class="w-full text-xs font-mono font-bold rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    @error('qr_prefix') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-[11px] text-slate-400 mt-1.5">Standar token: <strong>SIPANDA-</strong> (kompatibel penuh dengan stiker SPION-).</p>
                </div>

                <!-- Zona Waktu Sistem -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Zona Waktu Sistem <span class="text-rose-500">*</span>
                    </label>
                    <select wire:model="app_timezone"
                            class="w-full text-xs font-bold rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        <option value="Asia/Makassar">Asia/Makassar (WITA - UTC+8 / Banjarmasin)</option>
                        <option value="Asia/Jakarta">Asia/Jakarta (WIB - UTC+7)</option>
                        <option value="Asia/Jayapura">Asia/Jayapura (WIT - UTC+9)</option>
                    </select>
                    @error('app_timezone') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-[11px] text-slate-400 mt-1.5">Standar Banjarmasin: <strong>WITA (Asia/Makassar)</strong>.</p>
                </div>
            </div>
        </div>

        <!-- Bagian 6: Notifikasi WhatsApp -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <span class="w-2 h-5 rounded-full bg-green-500 inline-block"></span>
                    <span>Notifikasi WhatsApp</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">Kirim notifikasi otomatis ke grup WhatsApp setiap ada scan masuk/keluar. Membutuhkan service sidecar Node.js (<code class="bg-slate-100 px-1 rounded text-[11px]">services/whatsapp/start-wa.bat</code>).</p>
            </div>

            {{-- Toggle aktif/nonaktif --}}
            <div class="flex items-center justify-between p-4 bg-slate-50 rounded-xl border border-slate-200">
                <div>
                    <p class="text-sm font-bold text-slate-800">Aktifkan Notifikasi WhatsApp</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Jika dinonaktifkan, tidak ada pesan yang dikirim meski service berjalan.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" wire:model.live="whatsapp_enabled" class="sr-only peer">
                    <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:bg-green-500 transition-colors"></div>
                    <div class="absolute left-0.5 top-0.5 bg-white w-5 h-5 rounded-full shadow transition-all peer-checked:translate-x-5"></div>
                </label>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- URL Service Node.js --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        URL Service Node.js
                        @if($whatsapp_enabled) <span class="text-rose-500">*</span> @endif
                    </label>
                    <input type="text"
                           wire:model="whatsapp_node_url"
                           placeholder="http://127.0.0.1:3721"
                           class="w-full text-xs font-mono rounded-lg border-slate-300 focus:border-green-500 focus:ring-green-500 shadow-sm">
                    @error('whatsapp_node_url') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-[11px] text-slate-400 mt-1">Default: http://127.0.0.1:3721</p>
                </div>

                {{-- API Key --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        API Key Service (Opsional)
                    </label>
                    <input type="password"
                           wire:model="whatsapp_api_key"
                           placeholder="Kosongkan jika WA_API_KEY tidak diset"
                           class="w-full text-xs font-mono rounded-lg border-slate-300 focus:border-green-500 focus:ring-green-500 shadow-sm">
                    @error('whatsapp_api_key') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                {{-- ID Grup / Nomor Tujuan --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        ID Grup / Nomor WhatsApp Tujuan
                        @if($whatsapp_enabled) <span class="text-rose-500">*</span> @endif
                    </label>
                    <input type="text"
                           wire:model="whatsapp_group_id"
                           placeholder="Contoh grup: 628xxx-123456@g.us | Contoh individu: 628123456789"
                           class="w-full text-xs font-mono rounded-lg border-slate-300 focus:border-green-500 focus:ring-green-500 shadow-sm">
                    @error('whatsapp_group_id') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-[11px] text-slate-400 mt-1">
                        Untuk grup: ID terlihat setelah <strong>Cek Status</strong> saat WhatsApp terhubung.
                        Format grup: <code class="bg-slate-100 px-1 rounded">628xxx-yyy@g.us</code> atau tanpa suffix.
                    </p>
                </div>
            </div>

            {{-- Toggle notifikasi --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-200">
                    <div>
                        <p class="text-xs font-bold text-slate-800">Notifikasi Setiap Scan</p>
                        <p class="text-[11px] text-slate-500">Kirim pesan setiap scan Cek In / Cek Out berhasil</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" wire:model="whatsapp_notify_scan" class="sr-only peer">
                        <div class="w-9 h-5 bg-slate-300 rounded-full peer peer-checked:bg-green-500 transition-colors"></div>
                        <div class="absolute left-0.5 top-0.5 bg-white w-4 h-4 rounded-full shadow transition-all peer-checked:translate-x-4"></div>
                    </label>
                </div>

                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-200">
                    <div>
                        <p class="text-xs font-bold text-slate-800">Notifikasi Anomali</p>
                        <p class="text-[11px] text-slate-500">Kirim pesan saat ada anomali terdeteksi</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" wire:model="whatsapp_notify_anomaly" class="sr-only peer">
                        <div class="w-9 h-5 bg-slate-300 rounded-full peer peer-checked:bg-amber-500 transition-colors"></div>
                        <div class="absolute left-0.5 top-0.5 bg-white w-4 h-4 rounded-full shadow transition-all peer-checked:translate-x-4"></div>
                    </label>
                </div>

                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-200">
                    <div>
                        <p class="text-xs font-bold text-slate-800">Rekapitulasi ke WhatsApp</p>
                        <p class="text-[11px] text-slate-500">Kirim rekapitulasi harian beserta dokumen PDF</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" wire:model="whatsapp_notify_daily_recap" class="sr-only peer">
                        <div class="w-9 h-5 bg-slate-300 rounded-full peer peer-checked:bg-indigo-600 transition-colors"></div>
                        <div class="absolute left-0.5 top-0.5 bg-white w-4 h-4 rounded-full shadow transition-all peer-checked:translate-x-4"></div>
                    </label>
                </div>
            </div>

            {{-- Cek Status & Uji Coba --}}
            <div class="border-t border-slate-100 pt-4 space-y-3">
                <p class="text-xs font-bold text-slate-700 uppercase tracking-wider">Alat Uji Koneksi</p>

                <div class="flex flex-wrap gap-2">
                    <button type="button"
                            wire:click="checkWhatsappStatus"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center px-4 py-2 text-xs font-bold rounded-xl text-white bg-slate-600 hover:bg-slate-700 transition shadow-sm">
                        <svg wire:loading wire:target="checkWhatsappStatus" class="animate-spin w-3.5 h-3.5 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span wire:loading.remove wire:target="checkWhatsappStatus">Cek Status Service</span>
                        <span wire:loading wire:target="checkWhatsappStatus">Mengecek...</span>
                    </button>

                    <button type="button"
                            wire:click="sendWhatsappTest"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center px-4 py-2 text-xs font-bold rounded-xl text-white bg-green-600 hover:bg-green-700 transition shadow-sm">
                        <svg wire:loading wire:target="sendWhatsappTest" class="animate-spin w-3.5 h-3.5 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        <span wire:loading.remove wire:target="sendWhatsappTest">Kirim Pesan Uji</span>
                        <span wire:loading wire:target="sendWhatsappTest">Mengirim...</span>
                    </button>

                    <button type="button"
                            wire:click="fetchWhatsappGroups"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center px-4 py-2 text-xs font-bold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 transition shadow-sm">
                        <svg wire:loading wire:target="fetchWhatsappGroups" class="animate-spin w-3.5 h-3.5 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span wire:loading.remove wire:target="fetchWhatsappGroups">Ambil Daftar Grup</span>
                        <span wire:loading wire:target="fetchWhatsappGroups">Memuat Grup...</span>
                    </button>
                </div>

                {{-- Hasil Daftar Grup --}}
                @if($waGroupsResult !== null)
                    <div class="rounded-xl p-3 text-xs border {{ ($waGroupsResult['success'] ?? false) ? 'bg-indigo-50 border-indigo-200 text-indigo-950' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                        @if($waGroupsResult['success'] ?? false)
                            @php $groups = $waGroupsResult['groups'] ?? []; @endphp
                            <p class="font-bold mb-2">📋 Daftar Grup yang Diikuti Nomor Bot ({{ count($groups) }} grup ditemukan):</p>
                            @if(empty($groups))
                                <p class="text-[11px] text-indigo-700">Nomor bot belum tergabung ke grup WhatsApp mana pun. Silakan buat grup di WhatsApp HP Anda dan undang nomor bot ini ke dalam grup.</p>
                            @else
                                <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                                    @foreach($groups as $grp)
                                        <div class="flex items-center justify-between p-2 bg-white rounded-lg border border-indigo-100 shadow-xs">
                                            <div>
                                                <p class="font-bold text-slate-800">{{ $grp['name'] }}</p>
                                                <p class="text-[10px] font-mono text-slate-500">{{ $grp['id'] }} • {{ $grp['participants_count'] }} anggota</p>
                                            </div>
                                            <button type="button"
                                                    wire:click="selectWhatsappGroup('{{ $grp['id'] }}')"
                                                    class="px-2.5 py-1 text-[11px] font-bold text-indigo-700 hover:text-white bg-indigo-50 hover:bg-indigo-600 rounded-md border border-indigo-200 transition">
                                                Gunakan Grup Ini
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="text-[10px] text-indigo-700 mt-2">💡 Klik <strong>"Gunakan Grup Ini"</strong> untuk otomatis mengisi kolom ID grup di atas, lalu klik <strong>"Simpan Perubahan Pengaturan"</strong>.</p>
                            @endif
                        @else
                            <p class="font-bold mb-1">❌ Gagal mengambil daftar grup</p>
                            <p class="font-mono">{{ $waGroupsResult['error'] ?? 'Galat tidak diketahui' }}</p>
                            <p class="mt-1 text-[11px]">Pastikan nomor bot sudah terhubung dan QR code sudah di-scan.</p>
                        @endif
                    </div>
                @endif

                {{-- Hasil Cek Status --}}
                @if($waStatus !== null)
                    <div class="rounded-xl p-3 text-xs border {{ ($waStatus['success'] ?? false) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                        @if($waStatus['success'] ?? false)
                            @php $st = $waStatus['status'] ?? '—'; @endphp
                            <p class="font-bold mb-1">✅ Service terjangkau — Status: <span class="font-mono">{{ $st }}</span></p>
                            @if($st === 'connected')
                                <p>WhatsApp <strong>terhubung</strong> dan siap mengirim pesan.</p>
                            @elseif($st === 'qr_pending')
                                <p class="font-bold text-amber-800">⚠️ QR Code menunggu scan. Buka terminal service dan scan QR dengan WhatsApp di HP petugas/admin.</p>
                            @else
                                <p>Service berjalan tetapi WhatsApp belum terhubung (status: {{ $st }}). Pastikan QR sudah di-scan.</p>
                            @endif
                        @else
                            <p class="font-bold mb-1">❌ Gagal terhubung ke service</p>
                            <p class="font-mono">{{ $waStatus['error'] ?? 'Galat tidak diketahui' }}</p>
                            <p class="mt-1 text-[11px]">Pastikan service sudah dijalankan via <strong>start-wa.bat</strong>.</p>
                        @endif
                    </div>
                @endif

                {{-- Hasil Uji Kirim --}}
                @if($waTestResult !== null)
                    <div class="rounded-xl p-3 text-xs border {{ ($waTestResult['success'] ?? false) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                        @if($waTestResult['success'] ?? false)
                            <p class="font-bold">✅ Pesan uji berhasil dikirim ke {{ $whatsapp_group_id }}.</p>
                            <p class="text-[11px] mt-0.5">Periksa grup WhatsApp — pesan seharusnya sudah masuk.</p>
                        @else
                            <p class="font-bold mb-1">❌ Gagal mengirim pesan uji</p>
                            <p class="font-mono">{{ $waTestResult['error'] ?? 'Galat tidak diketahui' }}</p>
                        @endif
                    </div>
                @endif
            </div>

            <!-- JADWAL OTOMASI: PENGINGAT VALIDASI & PENGIRIMAN LAPORAN -->
            <div class="border-t border-slate-100 pt-5 space-y-5">
                <div>
                    <h4 class="text-sm font-bold text-slate-900 flex items-center space-x-2">
                        <span class="w-2 h-4 rounded-full bg-amber-500 inline-block"></span>
                        <span>Jadwal Pengiriman Otomatis (Task Scheduler)</span>
                    </h4>
                    <p class="text-xs text-slate-500 mt-0.5">Atur jam pengiriman pesan pengingat validasi untuk Ka.KPLP dan jam pengiriman berkas laporan harian PDF ke grup WhatsApp.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                    <!-- Kartu 1: Pengingat Validasi Ka.KPLP -->
                    <div class="bg-amber-50/50 rounded-xl p-5 border border-amber-200/80 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-amber-100">
                            <div>
                                <h5 class="text-xs font-bold text-amber-950 uppercase tracking-wider flex items-center space-x-1.5">
                                    <span>🔔 Pengingat Validasi Ka.KPLP</span>
                                </h5>
                                <p class="text-[11px] text-amber-800 mt-0.5">Mengingatkan Ka.KPLP jika ada rekapitulasi harian yang belum disahkan.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" wire:model.live="whatsapp_reminder_enabled" class="sr-only peer">
                                <div class="w-10 h-5.5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:bg-amber-500 transition-colors"></div>
                                <div class="absolute left-0.5 top-0.5 bg-white w-4.5 h-4.5 rounded-full shadow transition-all peer-checked:translate-x-4.5"></div>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Pilihan Jam Pengiriman Reminder -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Jam Pengiriman Pengingat <span class="text-rose-500">*</span>
                                </label>
                                <div class="flex items-center space-x-2">
                                    <input type="time" 
                                           wire:model="whatsapp_reminder_time"
                                           class="w-full text-xs font-mono font-bold rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 shadow-sm bg-white">
                                    <span class="text-xs font-bold text-slate-500">{{ \App\Models\Setting::timezoneAbbr() }}</span>
                                </div>
                                @error('whatsapp_reminder_time') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                                <p class="text-[10px] text-slate-500 mt-1">Standar pergantian regu: <strong>17:00</strong> {{ \App\Models\Setting::timezoneAbbr() }}.</p>
                            </div>

                            <!-- Nomor / Grup Override Pengingat -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Nomor/ID Tujuan Khusus
                                </label>
                                <input type="text" 
                                       wire:model="whatsapp_reminder_target"
                                       placeholder="Kosong = Kirim ke grup utama"
                                       class="w-full text-xs font-mono rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 shadow-sm bg-white">
                                @error('whatsapp_reminder_target') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                                <p class="text-[10px] text-slate-500 mt-1">Bisa diisi nomor pribadi Ka.KPLP (mis. 62812xxx).</p>
                            </div>
                        </div>

                        <!-- Tombol Uji Pengingat -->
                        <div class="pt-2 border-t border-amber-100 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[11px] text-amber-900 font-medium">Uji coba format pesan pengingat ke validator:</span>
                            <button type="button"
                                    wire:click="sendValidatorReminderTest"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center px-3 py-1.5 text-xs font-bold rounded-lg text-white bg-amber-600 hover:bg-amber-700 shadow-xs transition">
                                <svg wire:loading wire:target="sendValidatorReminderTest" class="animate-spin w-3.5 h-3.5 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span wire:loading.remove wire:target="sendValidatorReminderTest">Kirim Uji Pengingat</span>
                                <span wire:loading wire:target="sendValidatorReminderTest">Mengirim...</span>
                            </button>
                        </div>

                        @if($waReminderTestResult !== null)
                            <div class="rounded-lg p-2.5 text-xs border {{ ($waReminderTestResult['success'] ?? false) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                                @if($waReminderTestResult['success'] ?? false)
                                    <p class="font-bold">✅ Pesan pengingat berhasil dikirim!</p>
                                    <p class="text-[10px] mt-0.5">Pesan pengingat simulasi validasi telah diteruskan ke WhatsApp.</p>
                                @else
                                    <p class="font-bold">❌ Gagal kirim pengingat</p>
                                    <p class="font-mono text-[10px]">{{ $waReminderTestResult['error'] ?? 'Galat tidak diketahui' }}</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Kartu 2: Pengiriman Laporan Harian Otomatis Beserta PDF -->
                    <div class="bg-indigo-50/50 rounded-xl p-5 border border-indigo-200/80 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-indigo-100">
                            <div>
                                <h5 class="text-xs font-bold text-indigo-950 uppercase tracking-wider flex items-center space-x-1.5">
                                    <span>📄 Pengiriman Laporan Harian (PDF)</span>
                                </h5>
                                <p class="text-[11px] text-indigo-800 mt-0.5">Kirim berkas PDF resmi rekapitulasi harian secara otomatis ke grup.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" wire:model.live="whatsapp_report_enabled" class="sr-only peer">
                                <div class="w-10 h-5.5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:bg-indigo-600 transition-colors"></div>
                                <div class="absolute left-0.5 top-0.5 bg-white w-4.5 h-4.5 rounded-full shadow transition-all peer-checked:translate-x-4.5"></div>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Pilihan Jam Pengiriman Laporan -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Jam Pengiriman Laporan <span class="text-rose-500">*</span>
                                </label>
                                <div class="flex items-center space-x-2">
                                    <input type="time" 
                                           wire:model="whatsapp_report_time"
                                           class="w-full text-xs font-mono font-bold rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm bg-white">
                                    <span class="text-xs font-bold text-slate-500">{{ \App\Models\Setting::timezoneAbbr() }}</span>
                                </div>
                                @error('whatsapp_report_time') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                                <p class="text-[10px] text-slate-500 mt-1">Standar tutup buku harian: <strong>23:55</strong> {{ \App\Models\Setting::timezoneAbbr() }}.</p>
                            </div>

                            <!-- Nomor / Grup Override Laporan -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Nomor/ID Tujuan Khusus
                                </label>
                                <input type="text" 
                                       wire:model="whatsapp_report_target"
                                       placeholder="Kosong = Kirim ke grup utama"
                                       class="w-full text-xs font-mono rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm bg-white">
                                @error('whatsapp_report_target') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                                <p class="text-[10px] text-slate-500 mt-1">Bisa diisi ID grup pimpinan/laporan khusus.</p>
                            </div>
                        </div>

                        <!-- Tombol Uji Laporan Harian -->
                        <div class="pt-2 border-t border-indigo-100 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[11px] text-indigo-900 font-medium">Uji coba pengiriman laporan harian hari ini beserta PDF:</span>
                            <button type="button"
                                    wire:click="sendDailyReportTest"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center px-3 py-1.5 text-xs font-bold rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition">
                                <svg wire:loading wire:target="sendDailyReportTest" class="animate-spin w-3.5 h-3.5 me-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span wire:loading.remove wire:target="sendDailyReportTest">Kirim Uji Laporan (PDF)</span>
                                <span wire:loading wire:target="sendDailyReportTest">Membuat PDF & Mengirim...</span>
                            </button>
                        </div>

                        @if($waReportTestResult !== null)
                            <div class="rounded-lg p-2.5 text-xs border {{ ($waReportTestResult['success'] ?? false) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                                @if($waReportTestResult['success'] ?? false)
                                    <p class="font-bold">✅ Berkas PDF laporan & pesan rekap berhasil dikirim!</p>
                                    <p class="text-[10px] mt-0.5">Dokumen PDF resmi laporan pengawasan hari ini telah terkirim ke WhatsApp.</p>
                                @else
                                    <p class="font-bold">❌ Gagal kirim laporan</p>
                                    <p class="font-mono text-[10px]">{{ $waReportTestResult['error'] ?? 'Galat tidak diketahui' }}</p>
                                @endif
                            </div>
                        @endif
                    </div>

                </div>
            </div>
        </div>

        <!-- Tombol Simpan -->
        <div class="flex items-center justify-end">
            <button type="submit" 
                    wire:loading.attr="disabled"
                    class="inline-flex items-center px-6 py-2.5 text-xs font-bold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 shadow-md shadow-indigo-600/30 transition">
                <svg wire:loading.class="animate-spin" class="w-4 h-4 me-1.5 text-indigo-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span wire:loading.remove wire:target="saveSettings">Simpan Perubahan Pengaturan</span>
                <span wire:loading wire:target="saveSettings">Menyimpan...</span>
            </button>
        </div>

    </form>

    <!-- Bagian 8: Pembersihan Data Demo / Reset Bersih (Super Admin) -->
    <div class="bg-rose-50/70 border border-rose-200 rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex items-start justify-between flex-wrap gap-4">
            <div>
                <h3 class="text-base font-bold text-rose-950 flex items-center space-x-2">
                    <span class="w-2 h-5 rounded-full bg-rose-600 inline-block"></span>
                    <span>Pembersihan Data Demo / Dummy (Reset Basis Data Bersih)</span>
                </h3>
                <p class="text-xs text-rose-700 mt-1 leading-relaxed">
                    Fitur ini digunakan saat sistem siap digunakan secara resmi (go-live). Seluruh data simulasi pengujian (pegawai dummy, handphone dummy, riwayat scan, anomali, dan berita acara) akan dihapus secara permanen sehingga website bersih 100% tanpa isi data percobaan.
                </p>
                <div class="mt-2 text-[11px] text-rose-600 font-medium">
                    ⚠️ <strong>Akun Super Admin</strong>, hak akses peran, dan seluruh <strong>Pengaturan Instansi</strong> yang telah Anda simpan akan tetap dipertahankan.
                </div>
            </div>

            <button type="button"
                    wire:click="openCleanModal"
                    class="px-5 py-2.5 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 active:bg-rose-800 rounded-xl shadow-sm transition flex items-center space-x-2 shrink-0">
                <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                <span>Bersihkan Seluruh Data Demo</span>
            </button>
        </div>
    </div>

    <!-- Modal Konfirmasi Pembersihan Data Demo -->
    @if($showCleanModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
             wire:keydown.escape="closeCleanModal">
            <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full border border-slate-200 overflow-hidden transform transition-all">
                <div class="p-6 bg-rose-600 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold">Konfirmasi Pembersihan Data Demo</h3>
                            <p class="text-xs text-rose-100">Tindakan ini tidak dapat dibatalkan</p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeCleanModal" class="text-rose-200 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    @if($databaseSummary)
                        <div class="bg-slate-50 rounded-xl p-3 border border-slate-200 text-xs text-slate-700">
                            <p class="font-bold text-slate-800 mb-1">Rincian data yang akan dihapus:</p>
                            <div class="grid grid-cols-2 gap-2 text-[11px]">
                                <div>• Pegawai Demo: <strong>{{ $databaseSummary['employees'] }} orang</strong></div>
                                <div>• Handphone Demo: <strong>{{ $databaseSummary['phones'] }} unit</strong></div>
                                <div>• Log Pemindaian: <strong>{{ $databaseSummary['logs'] }} transaksi</strong></div>
                                <div>• Berita Acara: <strong>{{ $databaseSummary['validations'] }} tanggal</strong></div>
                                <div>• Catatan Anomali: <strong>{{ $databaseSummary['violations'] }} kasus</strong></div>
                            </div>
                        </div>
                    @endif

                    <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-900 leading-relaxed">
                        <strong>Perhatian:</strong> Seluruh tabel pegawai, ponsel, log scan, dan validasi harian akan dikosongkan. Akun Super Admin Anda tetap aman.
                    </div>

                    <div class="flex items-center space-x-2 pt-1">
                        <input type="checkbox" id="wipeUsersInClean" wire:model="wipeUsersInClean" class="rounded text-rose-600 focus:ring-rose-500">
                        <label for="wipeUsersInClean" class="text-xs text-slate-700 font-medium cursor-pointer">
                            Hapus juga akun pengguna demo tambahan (hanya pertahankan akun Super Admin)
                        </label>
                    </div>

                    <div class="pt-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Ketik kata <span class="text-rose-600 font-mono font-black">BERSIHKAN</span> untuk konfirmasi:
                        </label>
                        <input type="text"
                               wire:model="cleanConfirmationText"
                               placeholder="BERSIHKAN"
                               class="w-full text-xs font-mono font-bold tracking-wider rounded-xl border-slate-300 focus:border-rose-500 focus:ring-rose-500">
                        @error('cleanConfirmationText')
                            <span class="text-[11px] text-rose-600 mt-1 block font-semibold">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end space-x-3">
                    <button type="button"
                            wire:click="closeCleanModal"
                            class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-800 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition">
                        Batal
                    </button>
                    <button type="button"
                            wire:click="executeCleanDemoData"
                            wire:loading.attr="disabled"
                            class="px-5 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow transition flex items-center space-x-1.5">
                        <span wire:loading.remove wire:target="executeCleanDemoData">Ya, Kosongkan Basis Data</span>
                        <span wire:loading wire:target="executeCleanDemoData">Membersihkan Data...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
