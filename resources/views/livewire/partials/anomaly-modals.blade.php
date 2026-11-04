{{-- Modal Penanganan Anomali / Pelanggaran Terbuka --}}
@if($showHandleModal && $selectedViolation)
<div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="handle-modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" wire:click="closeHandleModal"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200">
            <form wire:submit.prevent="saveHandleViolation">
                <div class="bg-white p-6 sm:p-7">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-bold text-slate-900" id="handle-modal-title">
                                Konfirmasi Tindak Lanjut Kasus Anomali
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Kasus #{{ $selectedViolation->id }} &bull; {{ \App\Enums\AnomalyType::tryFrom($selectedViolation->type)?->label() ?? $selectedViolation->type }}
                            </p>
                        </div>
                        <button type="button" wire:click="closeHandleModal" class="text-slate-400 hover:text-slate-600">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="mt-4 space-y-4 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-bold text-slate-800">Ringkasan Kasus / Insiden:</div>
                            <div class="text-slate-600 leading-relaxed">{{ $selectedViolation->description }}</div>
                            @if($selectedViolation->employee)
                                <div class="text-slate-500 pt-1">
                                    Pemilik: <strong>{{ $selectedViolation->employee->full_name }}</strong> ({{ $selectedViolation->employee->nip }}) &bull; Unit: {{ $selectedViolation->employee->unit }}
                                </div>
                            @endif
                            <div class="text-[11px] text-slate-400">
                                Waktu Kejadian: {{ $selectedViolation->created_at ? $selectedViolation->created_at->translatedFormat('d F Y H:i:s') : '-' }}
                            </div>
                        </div>

                        <div>
                            <label for="handleNotes" class="block font-bold text-slate-700 mb-1">
                                Catatan Tindak Lanjut / Klarifikasi Petugas (Wajib, minimal 10 karakter) <span class="text-rose-500">*</span>
                            </label>
                            <textarea id="handleNotes" 
                                      wire:model="handleNotes" 
                                      rows="3" 
                                      class="w-full text-xs rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" 
                                      placeholder="Contoh: Sudah diklarifikasi ke petugas jaga dan pegawai terkait, fisik HP disesuaikan..."></textarea>
                            @error('handleNotes')
                                <span class="text-rose-600 text-[11px] font-semibold mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" 
                            wire:click="closeHandleModal" 
                            class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-300 hover:bg-slate-50 shadow-sm transition">
                        Batal
                    </button>
                    <button type="submit" 
                            class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 shadow-sm transition">
                        Simpan Tindak Lanjut
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Modal Buka Kembali Kasus Anomali --}}
@if($showReopenModal && $selectedReopenViolation)
<div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="reopen-modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" wire:click="closeReopenModal"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200">
            <form wire:submit.prevent="saveReopenViolation">
                <div class="bg-white p-6 sm:p-7">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-bold text-slate-900" id="reopen-modal-title">
                                Buka Kembali Kasus Anomali
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Kasus #{{ $selectedReopenViolation->id }} &bull; {{ \App\Enums\AnomalyType::tryFrom($selectedReopenViolation->type)?->label() ?? $selectedReopenViolation->type }}
                            </p>
                        </div>
                        <button type="button" wire:click="closeReopenModal" class="text-slate-400 hover:text-slate-600">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="mt-4 space-y-4 text-xs">
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 space-y-1.5 text-amber-900">
                            <div class="font-bold">Informasi Penanganan Sebelumnya:</div>
                            <div class="text-[11px]">
                                Ditindaklanjuti oleh: <strong>{{ $selectedReopenViolation->handler?->name ?? 'Petugas' }}</strong> pada {{ $selectedReopenViolation->handled_at?->translatedFormat('d F Y H:i:s') ?? '-' }}
                            </div>
                            @if($selectedReopenViolation->handled_note)
                                <div class="text-[11px] bg-white/70 p-2 rounded border border-amber-200 text-slate-700 italic">
                                    "{{ $selectedReopenViolation->handled_note }}"
                                </div>
                            @endif
                        </div>

                        <div>
                            <label for="reopenNotes" class="block font-bold text-slate-700 mb-1">
                                Alasan Pembukaan Kembali Kasus (Wajib, minimal 10 karakter) <span class="text-rose-500">*</span>
                            </label>
                            <textarea id="reopenNotes" 
                                      wire:model="reopenNotes" 
                                      rows="3" 
                                      class="w-full text-xs rounded-xl border-slate-300 shadow-sm focus:border-amber-500 focus:ring-amber-500" 
                                      placeholder="Contoh: Ditemukan bukti baru bahwa fisik HP belum diserahkan ke pos pengamanan..."></textarea>
                            @error('reopenNotes')
                                <span class="text-rose-600 text-[11px] font-semibold mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" 
                            wire:click="closeReopenModal" 
                            class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-300 hover:bg-slate-50 shadow-sm transition">
                        Batal
                    </button>
                    <button type="submit" 
                            class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 shadow-sm transition">
                        Konfirmasi Buka Kembali
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
