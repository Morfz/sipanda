<div data-qr-prefix="{{ \App\Models\Setting::qrPrefix() }}" x-data="{
    sessionExpired: false,
    httpError: null,
    isSubmitting: false,
    debounceTimer: null,
    audioCtx: null,
    scanValue: '',

    init() {
        this.focusInput();

        // Kembalikan fokus ke input scan setelah klik apapun di halaman (termasuk tombol OK / Reset), kecuali di dalam modal
        window.addEventListener('click', (e) => {
            if (!e.target.closest('input, textarea, select')) {
                setTimeout(() => this.focusInput(), 120);
            }
        });

        // Kembalikan fokus saat jendela browser aktif kembali atau Livewire memancarkan event refocus
        window.addEventListener('focus', () => this.focusInput());
        window.addEventListener('refocus-scan-input', () => {
            this.$nextTick(() => this.focusInput());
        });

        // Tangkap ketikan scanner USB secara global bila fokus sedang terlepas dari input scan (dan tidak ada modal terbuka)
        window.addEventListener('keydown', (e) => {
            if (this.sessionExpired || this.$wire.showFlagModal || this.$wire.showManualModal) {
                return;
            }

            const active = document.activeElement;
            if (active && (active === this.$refs.barcodeInput || active.closest('input, textarea, select, [contenteditable]'))) {
                return;
            }

            if (e.key === 'Enter' && this.scanValue.trim().length > 0) {
                e.preventDefault();
                this.triggerSubmit();
                return;
            }

            if (e.key && e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
                e.preventDefault();
                this.focusInput();
                this.scanValue += e.key;
                this.handleInput({ target: { value: this.scanValue } });
            }
        });

        window.addEventListener('play-scan-sound', (event) => {
            this.playAudio(event.detail.type);
        });

        // Tangani jika sesi kedaluwarsa atau terjadi kegagalan HTTP (4xx, 5xx, 419)
        const registerHook = () => {
            if (typeof Livewire !== 'undefined' && Livewire.hook) {
                Livewire.hook('request', ({ fail }) => {
                    fail(({ status, preventDefault }) => {
                        this.isSubmitting = false;
                        if (status === 419 || status === 401) {
                            preventDefault();
                            this.sessionExpired = true;
                        } else if (status === 403) {
                            preventDefault();
                            this.httpError = {
                                title: 'Akses Ditolak (403)',
                                message: 'Anda tidak memiliki hak otorisasi untuk melakukan pemindaian barcode di Pos P2U.',
                                label: 'OTORISASI DITOLAK'
                            };
                            this.playAudio('error');
                        } else if (status >= 500) {
                            preventDefault();
                            this.httpError = {
                                title: 'Kesalahan Sistem Server (' + status + ')',
                                message: 'Terjadi kegagalan server internal saat memproses pemindaian barcode. Silakan hubungi Administrator.',
                                label: 'GALAT SERVER'
                            };
                            this.playAudio('error');
                        } else if (status >= 400) {
                            preventDefault();
                            this.httpError = {
                                title: 'Permintaan Ditolak (' + status + ')',
                                message: 'Permintaan pemindaian tidak dapat diproses oleh sistem (' + status + ').',
                                label: 'PERMINTAAN GAGAL'
                            };
                            this.playAudio('error');
                        }
                    });
                });
            }
        };
        registerHook();
        document.addEventListener('livewire:init', registerHook);
        window.addEventListener('session-expired', () => {
            this.sessionExpired = true;
        });
    },

    handleInput(e) {
        const val = e.target.value;
        this.scanValue = val;
        this.httpError = null;

        clearTimeout(this.debounceTimer);

        // Picu submit instan jika token cocok format resmi (case-insensitive terhadap Caps Lock)
        const rawPrefix = (this.$el.dataset.qrPrefix || 'SIPANDA-');
        const escapedPrefix = rawPrefix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const officialPattern = new RegExp('^(' + escapedPrefix + '|SIPANDA-|SPION-)[A-Za-z0-9]{16}$', 'i');
        const trimmed = val.trim();
        if (officialPattern.test(trimmed)) {
            this.triggerSubmit();
            return;
        }

        // Fallback untuk scanner USB yang tidak mengirim tombol Enter atau token berformat kustom
        const fallbackPattern = new RegExp('^(' + escapedPrefix + '|SIPANDA-|SPION-)[A-Za-z0-9]{6,}$', 'i');
        if (fallbackPattern.test(trimmed)) {
            this.debounceTimer = setTimeout(() => this.triggerSubmit(), 350);
        }
    },

    triggerSubmit() {
        const val = this.scanValue.trim();
        if (!val || this.isSubmitting) return;

        clearTimeout(this.debounceTimer);
        this.isSubmitting = true;
        this.httpError = null;

        // Kosongkan nilai input segera untuk pemindaian berikutnya
        this.scanValue = '';
        if (this.$refs.barcodeInput) {
            this.$refs.barcodeInput.value = '';
        }

        Promise.resolve(this.$wire.submitScan(val))
            .catch(() => {})
            .finally(() => {
                this.isSubmitting = false;
                this.$nextTick(() => this.focusInput());
            });
    },

    clearError() {
        this.httpError = null;
        this.focusInput();
    },

    focusInput() {
        if (this.sessionExpired || this.$wire?.showFlagModal || this.$wire?.showManualModal) {
            return;
        }
        if (this.$refs.barcodeInput) {
            this.$refs.barcodeInput.focus();
        }
    },
    playAudio(type) {
        try {
            const ctx = this.audioCtx ??= new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);

            if (type === 'success') {
                // Nada tinggi harmonis (880 Hz / A5)
                osc.type = 'sine';
                osc.frequency.setValueAtTime(880, ctx.currentTime);
                gain.gain.setValueAtTime(0.3, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.18);
                osc.start(ctx.currentTime);
                osc.stop(ctx.currentTime + 0.18);
            } else {
                // Nada rendah peringatan buzzer (220 Hz / A3)
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(220, ctx.currentTime);
                gain.gain.setValueAtTime(0.4, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.35);
                osc.start(ctx.currentTime);
                osc.stop(ctx.currentTime + 0.35);
            }
        } catch (e) {
            console.log('AudioContext tidak didukung atau diblokir:', e);
        }
    }
}" 
@keydown.window.f2.prevent="$wire.openManualModal()"
class="max-w-7xl mx-auto">

    {{-- Overlay Layar Penuh Sesi Berakhir (419 / 401 / Nonaktif) --}}
    <div x-show="sessionExpired" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-950/95 backdrop-blur-md flex items-center justify-center p-4">
        <div class="max-w-md w-full bg-slate-900 border border-slate-700/80 rounded-2xl p-6 sm:p-8 text-center shadow-2xl">
            <div class="w-16 h-16 bg-amber-500/10 border border-amber-500/20 text-amber-400 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>

            <div class="inline-block px-3 py-1 bg-amber-500/10 text-amber-300 text-xs font-bold rounded-full mb-3 tracking-wider uppercase border border-amber-500/20">
                Sesi Tidak Aktif
            </div>

            <h2 class="text-xl font-bold text-white mb-2">Sesi berakhir, silakan masuk kembali</h2>
            <p class="text-sm text-slate-300 leading-relaxed mb-6">
                Masa aktif sesi kerja Anda di Pos P2U telah berakhir atau akun dinonaktifkan demi perlindungan keamanan data Lapas.
            </p>

            <a href="{{ route('login') }}" 
               class="inline-flex items-center justify-center w-full py-3 px-5 bg-blue-600 hover:bg-blue-500 text-white font-bold text-base rounded-xl transition shadow-lg gap-2 cursor-pointer">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
                Masuk Kembali
            </a>

            <div class="mt-6 pt-4 border-t border-slate-800 text-[11px] text-slate-400">
                SIPANDA &bull; {{ \App\Models\Setting::institutionName() }}<br>
                Kementerian Imigrasi dan Pemasyarakatan RI
            </div>
        </div>
    </div>

    {{-- Flash Message Error / Status --}}
    @if (session('error'))
        <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <svg class="w-5 h-5 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-600 hover:text-rose-900">&times;</button>
        </div>
    @endif

    {{-- Form Input Barcode (Autofocus Utama) --}}
    <form @submit.prevent="triggerSubmit" class="mb-5">
        <div class="relative bg-white p-3 rounded-2xl border-2 border-slate-300 shadow-sm flex items-center space-x-3 focus-within:border-indigo-600 focus-within:ring-4 focus-within:ring-indigo-100 transition">
            <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                </svg>
            </div>
            
            <input type="text" 
                   x-ref="barcodeInput"
                   x-model="scanValue"
                   @input="handleInput($event)"
                   @keydown.enter.prevent="triggerSubmit"
                   autocomplete="off"
                   autofocus
                   placeholder="SIAP SCAN — Arahkan scanner barcode USB ke stiker QR atau ketik kode token lalu Enter..."
                   class="flex-1 border-0 bg-transparent text-base sm:text-lg font-mono font-bold text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0">

            <div class="flex items-center space-x-2">
                <template x-if="scanValue.trim().length > 0">
                    <button type="button"
                            @click="triggerSubmit"
                            title="Klik atau tekan tombol Enter untuk memproses pemindaian"
                            class="inline-flex items-center px-3 py-1.5 text-xs font-bold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
                        <span>Scan</span>
                        <kbd class="ms-1.5 px-1.5 py-0.5 text-[10px] font-mono bg-indigo-800/60 rounded">Enter</kbd>
                    </button>
                </template>

                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold"
                      :class="isSubmitting ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'">
                    <span class="w-2 h-2 rounded-full me-1.5"
                          :class="isSubmitting ? 'bg-amber-500 animate-spin' : 'bg-emerald-500 animate-pulse'"></span>
                    <span x-text="isSubmitting ? 'MEMPROSES...' : 'SCANNER AKTIF'"></span>
                </span>

                <button type="button" 
                        wire:click="openManualModal"
                        title="Tekan F2 di keyboard atau klik untuk cari manual jika barcode rusak"
                        class="inline-flex items-center px-3 py-1.5 text-xs font-semibold rounded-xl text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 transition">
                    <svg class="w-3.5 h-3.5 me-1 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    Cari Manual <kbd class="ms-1.5 px-1.5 py-0.5 text-[10px] font-mono font-bold bg-white border border-slate-300 rounded shadow-xs">F2</kbd>
                </button>
            </div>
        </div>
        @error('scanInput')
            <p class="text-xs text-rose-600 font-bold mt-1.5 px-3 flex items-center space-x-1">
                <svg class="w-4 h-4 inline-block flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <span>{{ $message }}</span>
            </p>
        @enderror
    </form>

    {{-- Bilah Pintasan Keyboard & Status Pembantu untuk Petugas P2U --}}
    <div class="mt-1 mb-6 flex flex-wrap items-center justify-between text-xs text-slate-500 px-3.5 py-2.5 bg-slate-100/80 border border-slate-200/90 rounded-2xl gap-2 shadow-xs">
        <div class="flex items-center space-x-3">
            <span class="inline-flex items-center space-x-1.5">
                <kbd class="px-1.5 py-0.5 font-mono text-[11px] bg-white border border-slate-300 rounded text-slate-700 font-bold shadow-xs">F2</kbd>
                <span class="font-medium text-slate-700">Pencarian Manual (Barcode Rusak)</span>
            </span>
            <span class="text-slate-300">&bull;</span>
            <span class="inline-flex items-center space-x-1.5">
                <kbd class="px-1.5 py-0.5 font-mono text-[11px] bg-white border border-slate-300 rounded text-slate-700 font-bold shadow-xs">F11</kbd>
                <span class="font-medium text-slate-700">Layar Penuh (Fullscreen)</span>
            </span>
        </div>
        <div class="flex items-center space-x-3 text-slate-500 text-[11px]">
            <span class="inline-flex items-center text-emerald-700 font-semibold">
                <svg class="w-3.5 h-3.5 text-emerald-600 me-1 inline-block shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                Scanner USB Siap Digunakan
            </span>
            <span class="text-slate-300">&bull;</span>
            <span class="inline-flex items-center text-slate-600">
                <svg class="w-3.5 h-3.5 text-slate-400 me-1 inline-block shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                </svg>
                Bel Suara Aktif
            </span>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- PANEL GALAT HTTP / OTORISASI / JARINGAN (TANGKAPAN LIVEWIRE HOOK) --}}
    {{-- ========================================================================= --}}
    <div x-show="httpError" x-cloak class="mb-8">
        <div class="bg-rose-600 text-white rounded-3xl p-8 sm:p-10 shadow-2xl">
            <div class="flex flex-col sm:flex-row items-center justify-between pb-6 border-b border-white/20 mb-6 gap-3">
                <div class="flex items-center space-x-3.5">
                    <div class="w-14 h-14 rounded-2xl bg-white/20 flex items-center justify-center text-3xl font-bold flex-shrink-0">
                        <svg class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-rose-200 block" x-text="httpError?.label || 'PERINGATAN SISTEM'"></span>
                        <h2 class="text-2xl sm:text-3xl font-black tracking-tight" x-text="httpError?.title"></h2>
                    </div>
                </div>

                <div class="text-right">
                    <span class="bg-black/30 px-3.5 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider block">
                        PEMERIKSAAN DITOLAK
                    </span>
                    <span class="text-xs text-rose-200 block mt-1">Waktu: {{ now()->format('H:i:s') }} {{ \App\Models\Setting::timezoneAbbr() }}</span>
                </div>
            </div>

            <p class="text-white/95 text-base my-6 leading-relaxed" x-text="httpError?.message"></p>

            <div class="flex justify-end">
                <button type="button" 
                        @click="clearError()"
                        class="px-6 py-2.5 bg-white text-rose-700 font-extrabold text-sm rounded-xl hover:bg-rose-50 shadow-md transition">
                    Tutup Peringatan & Siap Scan Berikutnya
                </button>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- LAYAR UTAMA PEMERIKSAAN SCAN POS P2U --}}
    {{-- ========================================================================= --}}
    <div x-show="!httpError" class="mb-8">
        @if ($screenState === 'STANDBY')
            {{-- Mode Siaga (Standby) --}}
            <div class="bg-gradient-to-br from-slate-900 to-indigo-950 text-white rounded-3xl p-8 sm:p-12 text-center shadow-xl border border-slate-800">
                <div class="w-20 h-20 rounded-3xl bg-indigo-600/30 text-indigo-400 mx-auto flex items-center justify-center mb-5 border border-indigo-500/30">
                    <svg class="w-10 h-10 animate-pulse" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                    </svg>
                </div>

                <span class="text-xs font-bold uppercase tracking-widest text-indigo-300 block mb-1">
                    POS PINTU UTAMA (P2U) &bull; SISTEM PENGAWASAN HANDPHONE
                </span>
                <h2 class="text-3xl sm:text-4xl font-black tracking-tight text-white mb-3">
                    SIAP MEMINDAI BARCODE
                </h2>
                <p class="max-w-xl mx-auto text-sm text-slate-300">
                    Arahkan scanner USB ke stiker QR pada handphone pegawai. Sistem akan menentukan arah keluar/masuk secara otomatis dan menampilkan data pencocokan visual.
                </p>

                <div class="mt-8 flex justify-center items-center space-x-6 text-xs text-slate-400">
                    <div class="flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span>Arah Otomatis (In/Out)</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-indigo-400"></span>
                        <span>Cegah Scan Ganda (&lt;10 detik)</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                        <span>Verifikasi Fisik HP</span>
                    </div>
                </div>
            </div>

        @elseif ($screenState === 'SUCCESS' || ($screenState === 'FLAGGED' && $resultData['success']))
            {{-- Mode Sukses / Berhasil Scan (Hijau Terang / Merah jika ditandai) --}}
            <div class="rounded-3xl p-6 sm:p-8 shadow-2xl transition-all {{ $resultData['color'] === 'red' ? 'bg-rose-600 text-white' : ($resultData['color'] === 'yellow' ? 'bg-amber-500 text-white' : 'bg-emerald-600 text-white') }}">
                
                {{-- Header Arah & Status --}}
                <div class="flex flex-col sm:flex-row items-center justify-between pb-6 border-b border-white/20 mb-6 gap-3">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center font-bold text-2xl flex-shrink-0">
                            @if ($resultData['direction'] === 'IN')
                                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                                </svg>
                            @else
                                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                            @endif
                        </div>
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-white/80 block">ARAH PEMINDAIAN</span>
                            <span class="text-2xl sm:text-3xl font-black tracking-tight">
                                {{ $resultData['directionLabel'] }} ({{ $resultData['direction'] }})
                            </span>
                        </div>
                    </div>

                    <div class="text-right">
                        <span class="inline-block bg-white/20 px-4 py-1.5 rounded-full text-xs sm:text-sm font-extrabold uppercase tracking-wide">
                            {{ $resultData['message'] }}
                        </span>
                        <span class="text-xs text-white/80 block mt-1">Waktu: {{ $resultData['timestamp'] }} {{ \App\Models\Setting::timezoneAbbr() }}</span>
                    </div>
                </div>

                {{-- Konten Utama: 2 Kolom (Data Pegawai & Data Fisik HP) --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-white/10 p-6 rounded-2xl backdrop-blur-sm border border-white/20 mb-6">
                    {{-- Kolom 1: Identitas Pegawai & Foto --}}
                    <div class="flex items-start space-x-5 border-b md:border-b-0 md:border-r border-white/20 pb-5 md:pb-0 md:pr-5">
                        {{-- Foto Pegawai --}}
                        <div class="flex-shrink-0">
                            @if ($resultData['employee']['photo_url'])
                                <img src="{{ $resultData['employee']['photo_url'] }}" 
                                     alt="{{ $resultData['employee']['full_name'] }}" 
                                     class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl object-cover border-2 border-white shadow-md">
                            @else
                                <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl bg-white text-indigo-900 font-black text-2xl flex items-center justify-center border-2 border-white shadow-md">
                                    {{ $resultData['employee']['initials'] }}
                                </div>
                            @endif
                        </div>

                        {{-- Teks Pegawai --}}
                        <div class="flex-1 min-w-0">
                            <span class="text-xs font-bold uppercase tracking-wider text-white/70 block">Identitas Pegawai:</span>
                            <h3 class="text-xl sm:text-2xl font-black leading-tight text-white truncate">
                                {{ $resultData['employee']['full_name'] }}
                            </h3>
                            <p class="font-mono text-sm font-bold text-white/90 mt-1">
                                NIP: {{ $resultData['employee']['nip'] }}
                            </p>
                            <div class="mt-2 space-y-0.5 text-xs text-white/80">
                                <div>Jabatan: <strong>{{ $resultData['employee']['position'] }}</strong></div>
                                <div>Unit Kerja: <strong>{{ $resultData['employee']['unit'] }}</strong></div>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom 2: Spesifikasi Fisik HP (Untuk Verifikasi Fisik Petugas P2U) --}}
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-white/70 block mb-2">
                            Pencocokan Fisik Handphone:
                        </span>

                        <div class="bg-black/20 p-4 rounded-xl border border-white/20 space-y-2 text-sm">
                            <div class="flex justify-between items-center">
                                <span class="text-white/80">Merek & Model:</span>
                                <strong class="text-white font-bold text-base">{{ $resultData['phone']['brand'] }} {{ $resultData['phone']['model'] }}</strong>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-white/80">Warna Fisik:</span>
                                <strong class="text-white font-bold text-base bg-white/20 px-2.5 py-0.5 rounded-lg">{{ $resultData['phone']['color'] }}</strong>
                            </div>
                            <div class="flex justify-between items-center font-mono text-xs">
                                <span class="text-white/80">Kode Token:</span>
                                <span class="text-white font-bold">{{ $resultData['phone']['qr_token'] }}</span>
                            </div>
                        </div>

                        <p class="text-[11px] text-white/80 mt-2 italic">
                            * Petugas P2U wajib mencocokkan merek dan warna fisik handphone di tangan pegawai sebelum mempersilakan lewat.
                        </p>
                    </div>
                </div>

                {{-- Tombol Aksi Petugas --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <button type="button" 
                            wire:click="confirmOk"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-white text-slate-900 font-extrabold text-sm rounded-xl hover:bg-slate-100 shadow-lg transition">
                        <svg class="w-5 h-5 me-2 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        [OK] Pemeriksaan Selesai
                    </button>

                    <button type="button" 
                            wire:click="openFlagModal"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center px-5 py-3 bg-black/30 hover:bg-black/50 text-white font-bold text-sm rounded-xl border border-white/30 transition">
                        <svg class="w-5 h-5 me-2 text-rose-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        Tandai Bermasalah
                    </button>
                </div>
            </div>

        @else
            {{-- Mode Peringatan / Gagal / Anomali (Merah Terang) --}}
            <div class="bg-rose-600 text-white rounded-3xl p-8 sm:p-10 shadow-2xl">
                <div class="flex flex-col sm:flex-row items-center justify-between pb-6 border-b border-white/20 mb-6 gap-3">
                    <div class="flex items-center space-x-3.5">
                        <div class="w-14 h-14 rounded-2xl bg-white/20 flex items-center justify-center text-3xl font-bold flex-shrink-0">
                            <svg class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-rose-200 block">PERINGATAN ANOMALI PEMINDAIAN</span>
                            <h2 class="text-2xl sm:text-3xl font-black tracking-tight">
                                {{ $resultData['message'] ?? 'Peringatan Pemindaian' }}
                            </h2>
                        </div>
                    </div>

                    <div class="text-right">
                        <span class="bg-black/30 px-3.5 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider block">
                            {{ ($resultData['anomalyLabel'] ?? null) ?: 'PEMERIKSAAN DITOLAK' }}
                        </span>
                        <span class="text-xs text-rose-200 block mt-1">Waktu: {{ $resultData['timestamp'] ?? now()->format('H:i:s') }} {{ \App\Models\Setting::timezoneAbbr() }}</span>
                    </div>
                </div>

                {{-- Informasi Anomali Tambahan jika ada info HP/Pegawai --}}
                @if (isset($resultData['employee']) && $resultData['employee'])
                    <div class="bg-white/10 p-5 rounded-2xl border border-white/20 mb-6 flex items-center space-x-4">
                        <div class="w-14 h-14 rounded-xl bg-white text-rose-700 font-bold flex items-center justify-center text-base flex-shrink-0">
                            {{ $resultData['employee']['initials'] }}
                        </div>
                        <div>
                            <strong class="text-lg font-bold block">{{ $resultData['employee']['full_name'] }}</strong>
                            <span class="font-mono text-xs text-rose-200">{{ $resultData['employee']['nip'] }} ({{ $resultData['employee']['unit'] }})</span>
                            <span class="text-xs text-white/90 block mt-0.5">Perangkat: {{ $resultData['phone']['device_name'] ?? '-' }}</span>
                        </div>
                    </div>
                @endif

                <div class="flex justify-end">
                    <button type="button" 
                            wire:click="resetToStandby"
                            class="px-6 py-2.5 bg-white text-rose-700 font-extrabold text-sm rounded-xl hover:bg-rose-50 shadow-md transition">
                        Reset Layar & Siap Scan Berikutnya
                    </button>
                </div>
            </div>
        @endif
    </div>

    {{-- ========================================================================= --}}
    {{-- TABEL 10 RIWAYAT PEMINDAIAN TERAKHIR (MONITORING P2U) --}}
    {{-- ========================================================================= --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-indigo-600 animate-pulse"></span>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                    10 Pemindaian Terakhir di Pos P2U
                </h3>
            </div>
            <a href="{{ route('logs') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 transition">
                Lihat Semua Riwayat Log &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-100/70 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">Waktu Scan</th>
                        <th class="px-4 py-2.5 text-center">Arah</th>
                        <th class="px-4 py-2.5">Pegawai Pemilik</th>
                        <th class="px-4 py-2.5">Perangkat Handphone</th>
                        <th class="px-4 py-2.5">Token Barcode</th>
                        <th class="px-4 py-2.5 text-center">Status / Anomali</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentScans as $rLog)
                        <tr class="hover:bg-slate-50 transition">
                            {{-- Waktu --}}
                            <td class="px-4 py-3 font-mono font-bold text-slate-800">
                                {{ $rLog->scanned_at->format('H:i:s') }}
                                <span class="text-[10px] text-slate-400 block font-normal">{{ $rLog->scanned_at->format('d/m/Y') }}</span>
                            </td>

                            {{-- Arah --}}
                            <td class="px-4 py-3 text-center">
                                @if ($rLog->direction?->value === 'IN')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full font-extrabold bg-emerald-100 text-emerald-800">
                                        MASUK
                                    </span>
                                @elseif ($rLog->direction?->value === 'OUT')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full font-extrabold bg-indigo-100 text-indigo-800">
                                        KELUAR
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full font-bold bg-slate-100 text-slate-500">
                                        -
                                    </span>
                                @endif
                            </td>

                            {{-- Pegawai --}}
                            <td class="px-4 py-3">
                                @if ($rLog->employee)
                                    <span class="font-bold text-slate-900 block leading-tight">{{ $rLog->employee->full_name }}</span>
                                    <span class="text-[10px] font-mono text-slate-500">{{ $rLog->employee->nip }} ({{ $rLog->employee->unit }})</span>
                                @else
                                    <span class="text-slate-400 italic">Tidak Diketahui</span>
                                @endif
                            </td>

                            {{-- Perangkat --}}
                            <td class="px-4 py-3 font-medium text-slate-800">
                                {{ $rLog->phone?->device_name ?: '-' }}
                            </td>

                            {{-- Token --}}
                            <td class="px-4 py-3 font-mono text-[11px] font-bold text-slate-700">
                                {{ $rLog->raw_token }}
                            </td>

                            {{-- Status / Anomali --}}
                            <td class="px-4 py-3 text-center">
                                @if ($rLog->anomaly_type)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full font-bold bg-rose-100 text-rose-800 text-[10px]">
                                        {{ $rLog->anomaly_type->label() }}
                                    </span>
                                @elseif ($rLog->isFlagged())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full font-bold bg-amber-100 text-amber-800 text-[10px]">
                                        Ditandai Bermasalah
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800 text-[10px]">
                                        Lolos Sesuai
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-400">
                                Belum ada aktivitas pemindaian pada sesi ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- MODAL TANDAI MASALAH OLEH PETUGAS P2U --}}
    {{-- ========================================================================= --}}
    @if ($showFlagModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
                     wire:click="$set('showFlagModal', false)"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-200">
                    <form wire:submit.prevent="saveFlag">
                        <div class="bg-white p-6">
                            <div class="flex items-start space-x-3.5 mb-4">
                                <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">Tandai Fisik HP Bermasalah</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Catat ketidaksesuaian fisik perangkat dengan data terdaftar atau indikasi kecurigaan.
                                    </p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Keterangan / Alasan Ditandai <span class="text-rose-500">*</span>
                                </label>
                                <textarea wire:model="flagNotes" 
                                          rows="3"
                                          placeholder="Contoh: Warna casing berbeda, layar tertutup stiker mencurigakan, IMEI tidak cocok..."
                                          class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500"
                                          required></textarea>
                            </div>
                        </div>

                        <div class="bg-slate-50 px-6 py-3.5 flex items-center justify-end space-x-2 border-t border-slate-100">
                            <button type="button" 
                                    wire:click="$set('showFlagModal', false)"
                                    class="px-4 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" 
                                    class="px-4 py-2 text-xs font-semibold rounded-xl text-white bg-rose-600 hover:bg-rose-700 shadow-sm transition">
                                Simpan Tanda Masalah
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL FALLBACK PENCARIAN MANUAL (JIKA QR RUSAK) --}}
    {{-- ========================================================================= --}}
    @if ($showManualModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" 
             role="dialog" 
             aria-modal="true"
             @keydown.window.escape.prevent="$wire.set('showManualModal', false)">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
                     wire:click="$set('showManualModal', false)"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-200">
                    <div class="bg-white p-6">
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Pencarian Scan Manual</h3>
                                <p class="text-xs text-slate-500">Gunakan bila stiker QR rusak, buram, atau barcode scanner bermasalah</p>
                            </div>
                            <button type="button" wire:click="$set('showManualModal', false)" class="text-slate-400 hover:text-slate-600 p-1" title="Tutup [Esc]">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {{-- Input Pencarian Nama / NIP --}}
                        <div class="mb-4">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Ketik Nama Lengkap atau NIP Pegawai
                            </label>
                            <input type="text" 
                                   autofocus
                                   wire:model.live.debounce.250ms="manualSearch"
                                   placeholder="Contoh: Budi Santoso atau 1985..."
                                   class="w-full px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        {{-- Hasil Pencarian Pegawai & HP --}}
                        <div class="space-y-3 max-h-72 overflow-y-auto">
                            @forelse ($manualEmployees as $mEmp)
                                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                                    <div class="flex items-center justify-between mb-2 pb-2 border-b border-slate-200/60">
                                        <div>
                                            <strong class="text-xs text-slate-900 font-bold block">{{ $mEmp->full_name }}</strong>
                                            <span class="font-mono text-[10px] text-slate-500">{{ $mEmp->nip }} &bull; {{ $mEmp->unit }}</span>
                                        </div>
                                    </div>

                                    @if ($mEmp->phones->isEmpty())
                                        <p class="text-[11px] text-slate-400 italic">Pegawai ini belum memiliki HP berstatus Disetujui.</p>
                                    @else
                                        <div class="space-y-2">
                                            @foreach ($mEmp->phones as $mPhone)
                                                <div class="flex items-center justify-between bg-white p-2.5 rounded-lg border border-slate-200 text-xs">
                                                    <div>
                                                        <strong class="text-slate-900">{{ $mPhone->device_name }}</strong>
                                                        <div class="flex items-center space-x-2 text-[10px] text-slate-500">
                                                            <span class="font-mono">{{ $mPhone->qr_token }}</span>
                                                            <span>&bull;</span>
                                                            <span>Lokasi saat ini: <strong class="{{ $mPhone->current_location === 'inside' ? 'text-amber-600' : 'text-slate-700' }}">{{ $mPhone->current_location === 'inside' ? 'DI DALAM' : 'DI LUAR' }}</strong></span>
                                                        </div>
                                                    </div>

                                                    <button type="button" 
                                                            wire:click="executeManualScan({{ $mPhone->id }})"
                                                            class="px-3 py-1.5 text-xs font-bold rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
                                                        Scan ({{ $mPhone->current_location === 'inside' ? 'KELUAR' : 'MASUK' }})
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @empty
                                @if (strlen(trim($manualSearch)) >= 2)
                                    <p class="text-center text-xs text-slate-400 py-4">Tidak ditemukan pegawai dengan kata kunci tersebut.</p>
                                @else
                                    <p class="text-center text-xs text-slate-400 py-4">Ketik minimal 2 karakter untuk mencari pegawai.</p>
                                @endif
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-slate-50 px-6 py-3.5 flex items-center justify-end border-t border-slate-100">
                        <button type="button" 
                                wire:click="$set('showManualModal', false)"
                                class="inline-flex items-center px-4 py-2 text-xs font-semibold rounded-xl text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition shadow-xs">
                            <span>Tutup</span>
                            <kbd class="ms-1.5 px-1.5 py-0.5 text-[10px] font-mono bg-slate-100 border border-slate-300 rounded text-slate-600">Esc</kbd>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
