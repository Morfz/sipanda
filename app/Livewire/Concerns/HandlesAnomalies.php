<?php

namespace App\Livewire\Concerns;

use App\Models\Violation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

trait HandlesAnomalies
{
    /**
     * Properti modal penanganan kasus anomali.
     */
    public bool $showHandleModal = false;
    public ?int $selectedViolationId = null;
    public ?Violation $selectedViolation = null;
    public string $handleNotes = '';

    /**
     * Properti modal buka kembali kasus anomali.
     */
    public bool $showReopenModal = false;
    public ?int $selectedReopenViolationId = null;
    public ?Violation $selectedReopenViolation = null;
    public string $reopenNotes = '';

    /**
     * Buka modal penanganan kasus anomali terbuka.
     */
    public function openHandleModal(int $violationId): void
    {
        Gate::authorize('handle-anomaly');

        $this->selectedViolationId = $violationId;
        $this->selectedViolation = Violation::with(['employee', 'phone', 'phoneLog'])->findOrFail($violationId);
        $this->handleNotes = '';
        $this->showHandleModal = true;
    }

    /**
     * Simpan tindak lanjut kasus anomali.
     */
    public function saveHandleViolation(): void
    {
        Gate::authorize('handle-anomaly');

        $this->validate([
            'handleNotes' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'handleNotes.required' => 'Catatan tindak lanjut wajib diisi.',
            'handleNotes.string' => 'Catatan tindak lanjut harus berupa teks.',
            'handleNotes.min' => 'Catatan tindak lanjut minimal 10 karakter.',
            'handleNotes.max' => 'Catatan tindak lanjut maksimal 500 karakter.',
        ]);

        if (! $this->selectedViolationId) {
            $this->closeHandleModal();
            return;
        }

        $violation = Violation::findOrFail($this->selectedViolationId);

        // Idempotensi: jangan menimpa petugas penindak lanjut pertama
        if ($violation->status === 'handled') {
            $this->closeHandleModal();
            session()->flash('status', 'Kasus anomali ini sudah ditindaklanjuti sebelumnya.');
            return;
        }

        $trimmedNotes = trim($this->handleNotes);
        $violation->update([
            'status' => 'handled',
            'handled_by' => auth()->id(),
            'handled_at' => now(),
            'handled_note' => $trimmedNotes,
            'notes' => $trimmedNotes,
        ]);

        activity('violations')
            ->causedBy(auth()->user())
            ->performedOn($violation)
            ->withProperties([
                'action' => 'handle',
                'notes' => $trimmedNotes,
                'handled_by' => auth()->id(),
            ])
            ->log("Menindaklanjuti kasus anomali #{$violation->id} ({$violation->type}): {$trimmedNotes}");

        Cache::forget('dashboard.metrics');

        if (property_exists($this, 'selectedLog') && $this->selectedLog) {
            $this->selectedLog->refresh();
        }

        session()->flash('status', 'Kasus anomali berhasil ditandai telah ditangani.');
        $this->closeHandleModal();
    }

    /**
     * Tutup modal penanganan anomali.
     */
    public function closeHandleModal(): void
    {
        $this->showHandleModal = false;
        $this->selectedViolationId = null;
        $this->selectedViolation = null;
        $this->handleNotes = '';
        $this->resetErrorBag('handleNotes');
    }

    /**
     * Buka modal konfirmasi buka kembali anomali.
     */
    public function openReopenModal(int $violationId): void
    {
        Gate::authorize('reopen-anomaly');

        $this->selectedReopenViolationId = $violationId;
        $this->selectedReopenViolation = Violation::with(['employee', 'phone', 'phoneLog', 'handler'])->findOrFail($violationId);
        $this->reopenNotes = '';
        $this->showReopenModal = true;
    }

    /**
     * Simpan pembukaan kembali kasus anomali.
     */
    public function saveReopenViolation(): void
    {
        Gate::authorize('reopen-anomaly');

        $this->validate([
            'reopenNotes' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'reopenNotes.required' => 'Catatan pembukaan kembali wajib diisi.',
            'reopenNotes.string' => 'Catatan pembukaan kembali harus berupa teks.',
            'reopenNotes.min' => 'Catatan pembukaan kembali minimal 10 karakter.',
            'reopenNotes.max' => 'Catatan pembukaan kembali maksimal 500 karakter.',
        ]);

        if (! $this->selectedReopenViolationId) {
            $this->closeReopenModal();
            return;
        }

        $violation = Violation::findOrFail($this->selectedReopenViolationId);

        $previousHandlerId = $violation->handled_by;
        $previousHandledAt = $violation->handled_at;
        $trimmedNotes = trim($this->reopenNotes);

        $violation->update([
            'status' => 'open',
            'notes' => 'Dibuka kembali: ' . $trimmedNotes,
            'handled_note' => null,
            'handled_by' => null,
            'handled_at' => null,
        ]);

        activity('violations')
            ->causedBy(auth()->user())
            ->performedOn($violation)
            ->withProperties([
                'action' => 'reopen',
                'notes' => $trimmedNotes,
                'previous_handler_id' => $previousHandlerId,
                'previous_handled_at' => $previousHandledAt,
            ])
            ->log("Membuka kembali kasus anomali #{$violation->id} ({$violation->type}): {$trimmedNotes}");

        Cache::forget('dashboard.metrics');

        if (property_exists($this, 'selectedLog') && $this->selectedLog) {
            $this->selectedLog->refresh();
        }

        session()->flash('status', 'Kasus anomali berhasil dibuka kembali.');
        $this->closeReopenModal();
    }

    /**
     * Tutup modal buka kembali anomali.
     */
    public function closeReopenModal(): void
    {
        $this->showReopenModal = false;
        $this->selectedReopenViolationId = null;
        $this->selectedReopenViolation = null;
        $this->reopenNotes = '';
        $this->resetErrorBag('reopenNotes');
    }
}
