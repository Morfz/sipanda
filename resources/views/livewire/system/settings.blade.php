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

        <!-- Bagian 4: Notifikasi WhatsApp -->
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
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
                        <p class="text-[11px] text-slate-500">Kirim pesan saat ada anomali atau pelanggaran terdeteksi</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" wire:model="whatsapp_notify_anomaly" class="sr-only peer">
                        <div class="w-9 h-5 bg-slate-300 rounded-full peer peer-checked:bg-amber-500 transition-colors"></div>
                        <div class="absolute left-0.5 top-0.5 bg-white w-4 h-4 rounded-full shadow transition-all peer-checked:translate-x-4"></div>
                    </label>
                </div>

                {{-- Opsi Kirim Rekapitulasi Harian ke WA --}}
                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-200">
                    <div>
                        <p class="text-xs font-bold text-slate-800">Kirim Rekapitulasi ke WhatsApp</p>
                        <p class="text-[11px] text-slate-500">Aktifkan opsi & fitur pengiriman rekapitulasi harian / laporan ke grup WhatsApp</p>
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
