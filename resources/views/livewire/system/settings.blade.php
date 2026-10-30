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

    <form wire:submit="saveSettings" class="space-y-6">

        <!-- Bagian 1: Identitas Instansi & Kop Surat Laporan Resmi -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <span class="w-2 h-5 rounded-full bg-indigo-600 inline-block"></span>
                    <span>Identitas Instansi & Kop Surat Laporan</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">Data ini dicantumkan pada kop naskah dinas cetak laporan PDF dan ekspor Excel resmi</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Nama Instansi -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Nama Resmi Instansi Pemasyarakatan <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           wire:model="institution_name" 
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    @error('institution_name') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Alamat Instansi -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Alamat Lengkap Kantor <span class="text-rose-500">*</span>
                    </label>
                    <textarea wire:model="institution_address" 
                              rows="2"
                              class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"></textarea>
                    @error('institution_address') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Kontak Telepon / Email -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Kontak & Telepon <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           wire:model="institution_phone" 
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    @error('institution_phone') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Nama Pos Penjagaan -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Nama Pos Pengawasan Utama <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           wire:model="post_name" 
                           class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    @error('post_name') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <!-- Bagian 2: Batasan Operasional Pengawasan -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <span class="w-2 h-5 rounded-full bg-emerald-600 inline-block"></span>
                    <span>Kebijakan & Batasan Operasional</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">Menentukan ambang batas pendaftaran perangkat handphone dinas/pribadi pegawai</p>
            </div>

            <div class="max-w-xs">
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
                <p class="text-[11px] text-slate-500 mt-1.5">Sistem akan otomatis menolak permohonan registrasi HP baru jika pegawai telah mencapai kuota ini.</p>
            </div>
        </div>

        <!-- Bagian 3: Pejabat Berwenang Penandatangan Laporan -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <span class="w-2 h-5 rounded-full bg-purple-600 inline-block"></span>
                    <span>Pejabat Penandatangan Laporan Otomatis</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">Dicantumkan pada blok tanda tangan berita acara dan rekapitulasi pengawasan harian/bulanan</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Kepala Kesatuan Pengamanan Lapas (Ka.KPLP) -->
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-3">
                    <h4 class="text-xs font-bold text-indigo-900 uppercase tracking-wider">Pemeriksa: Kepala Kesatuan Pengamanan Lapas (Ka.KPLP)</h4>
                    
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                        <input type="text" 
                               wire:model="kakplp_name" 
                               class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        @error('kakplp_name') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">NIP Ka.KPLP <span class="text-rose-500">*</span></label>
                        <input type="text" 
                               wire:model="kakplp_nip" 
                               class="w-full text-xs font-mono rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        @error('kakplp_nip') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Kepala Lembaga Pemasyarakatan (Kalapas) -->
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-3">
                    <h4 class="text-xs font-bold text-purple-900 uppercase tracking-wider">Mengetahui: Kepala Lembaga Pemasyarakatan (Kalapas)</h4>
                    
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                        <input type="text" 
                               wire:model="kalapas_name" 
                               class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        @error('kalapas_name') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">NIP Kalapas <span class="text-rose-500">*</span></label>
                        <input type="text" 
                               wire:model="kalapas_nip" 
                               class="w-full text-xs font-mono rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        @error('kalapas_nip') <span class="text-[10px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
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

</div>
