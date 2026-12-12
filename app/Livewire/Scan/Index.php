<?php

namespace App\Livewire\Scan;

use App\Enums\AnomalyType;
use App\Enums\InspectionResult;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Violation;
use App\Services\ScanResult;
use App\Services\ScanService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Index extends Component
{
    // Input Barcode (Autofocus)
    public string $scanInput = '';

    // Status Layar: 'STANDBY', 'SUCCESS', 'FLAGGED', 'ANOMALY', 'DOUBLE_SCAN', 'FAILED'
    #[Locked]
    public string $screenState = 'STANDBY';
    #[Locked]
    public ?array $resultData = null;

    // Modal Tandai Masalah Manual
    public bool $showFlagModal = false;
    #[Locked]
    public ?int $targetLogId = null;
    public string $flagNotes = '';

    // Modal Fallback Pencarian Manual (Jika QR Rusak / Kotor)
    public bool $showManualModal = false;
    public string $manualSearch = '';

    public function mount(): void
    {
        Gate::authorize('perform-scan');
    }

    /**
     * Jalankan pemindaian barcode.
     */
    public function submitScan(ScanService $scanService, ?string $rawToken = null): void
    {
        Gate::authorize('perform-scan');
        if ($rawToken !== null) {
            $this->scanInput = $rawToken;
        }

        $token = trim($this->scanInput);
        $this->scanInput = '';

        if (empty($token)) {
            return;
        }

        if (mb_strlen($token) > 100) {
            $this->addError('scanInput', 'Panjang kode barcode melebihi batas maksimal 100 karakter.');
            return;
        }

        if (!auth()->check()) {
            abort(403, 'Sesi petugas tidak valid atau telah berakhir.');
        }

        $result = $scanService->processScan(
            rawToken: $token,
            officerUserId: auth()->id(),
            notes: null,
            isFlagged: false
        );

        $this->applyScanResult($result);
    }

    /**
     * Terapkan hasil scan ke tampilan antarmuka dan bunyikan audio.
     */
    protected function applyScanResult(ScanResult $result): void
    {
        $this->screenState = $result->status;

        $this->resultData = [
            'success' => $result->success,
            'status' => $result->status,
            'message' => $result->message,
            'color' => $result->color,
            'direction' => $result->direction?->value,
            'directionLabel' => $result->direction?->label(),
            'anomalyType' => $result->anomalyType?->value,
            'anomalyLabel' => $result->anomalyType?->label(),
            'phone' => $result->phone ? [
                'id' => $result->phone->id,
                'device_name' => $result->phone->device_name,
                'brand' => $result->phone->brand,
                'model' => $result->phone->model,
                'color' => $result->phone->color,
                'qr_token' => $result->phone->qr_token,
                'current_location' => $result->phone->current_location,
            ] : null,
            'employee' => $result->employee ? [
                'id' => $result->employee->id,
                'full_name' => $result->employee->full_name,
                'nip' => $result->employee->nip,
                'position' => $result->employee->position,
                'unit' => $result->employee->unit,
                'photo_url' => $result->employee->photo_url,
                'initials' => $result->employee->initials,
            ] : null,
            'log_id' => $result->log?->id,
            'timestamp' => now()->format('H:i:s'),
        ];

        // Bunyikan audio Web Audio API via event peramban dan kembalikan fokus ke input scan
        $soundType = $result->isSuccess() && !$result->hasAnomaly() ? 'success' : 'error';
        $this->dispatch('play-scan-sound', type: $soundType);
        $this->dispatch('refocus-scan-input');
    }

    /**
     * Petugas mengonfirmasi [OK] pada hasil pemeriksaan fisik.
     */
    public function confirmOk(): void
    {
        $this->resetToStandby();
    }

    /**
     * Buka modal petugas menandai fisik HP bermasalah.
     */
    public function openFlagModal(): void
    {
        Gate::authorize('perform-scan');
        if ($this->resultData && isset($this->resultData['log_id']) && $this->screenState !== 'STANDBY') {
            $this->targetLogId = (int) $this->resultData['log_id'];
            $this->flagNotes = '';
            $this->showFlagModal = true;
        }
    }

    /**
     * Simpan penandaan masalah oleh petugas P2U.
     */
    public function saveFlag(): void
    {
        Gate::authorize('perform-scan');
        // Validasi keamanan: cegah IDOR dan pastikan log yang ditandai adalah hasil scan aktif yang belum di-reset
        $activeLogId = $this->resultData['log_id'] ?? null;
        if (!$activeLogId || (int) $this->targetLogId !== (int) $activeLogId || $this->screenState === 'STANDBY') {
            $this->showFlagModal = false;
            $this->reset(['targetLogId', 'flagNotes']);
            return;
        }

        $this->validate([
            'flagNotes' => ['nullable', 'string', 'max:500'],
        ]);

        $lockedBlocked = false;

        DB::transaction(function () use (&$lockedBlocked) {
            $log = PhoneLog::with(['phone', 'employee'])->find($this->targetLogId);
            if (! $log) {
                return;
            }

            // Cegah penandaan jika log pada tanggal terkait telah divalidasi dan dikunci oleh Kasubsi Keamanan
            if ($log->isLocked()) {
                $lockedBlocked = true;
                return;
            }

            $alreadyFlagged = $log->anomaly_type === AnomalyType::MANUAL_FLAG
                || Violation::where('phone_log_id', $log->id)
                    ->where('type', AnomalyType::MANUAL_FLAG->value)
                    ->exists();

            if ($alreadyFlagged) {
                return;
            }

            $log->inspection_result = InspectionResult::FLAGGED;
            $log->anomaly_type = AnomalyType::MANUAL_FLAG;
            $notesPrefix = $this->flagNotes ? ': ' . trim($this->flagNotes) : '';
            $log->notes = trim(($log->notes ? $log->notes . ' | ' : '') . '[Ditandai Petugas P2U' . $notesPrefix . ']');
            $log->save();

            Violation::create([
                'phone_log_id' => $log->id,
                'employee_id' => $log->employee_id,
                'phone_id' => $log->phone_id,
                'type' => AnomalyType::MANUAL_FLAG->value,
                'description' => "Petugas P2U menandai fisik HP bermasalah: '{$log->phone?->device_name}' milik '{$log->employee?->full_name}'. Catatan: " . ($this->flagNotes ?: 'Tanpa keterangan tambahan'),
                'status' => 'open',
            ]);

            // Perbarui tampilan status layar
            if ($this->resultData) {
                $this->resultData['color'] = 'red';
                $this->resultData['message'] = 'Pemeriksaan Ditandai Bermasalah!';
                $this->resultData['anomalyLabel'] = 'Ditandai Petugas (Manual Flag)';
                $this->screenState = 'FLAGGED';
            }
        });

        if ($lockedBlocked) {
            $this->showFlagModal = false;
            $this->reset(['targetLogId', 'flagNotes']);
            session()->flash('error', 'Log pemindaian pada tanggal ini telah divalidasi dan dikunci oleh Kasubsi Keamanan.');
            $this->dispatch('refocus-scan-input');
            return;
        }

        $this->showFlagModal = false;
        $this->reset(['targetLogId', 'flagNotes']);
        $this->dispatch('refocus-scan-input');
    }

    /**
     * Buka modal pencarian manual jika QR rusak / kotor.
     */
    public function openManualModal(): void
    {
        Gate::authorize('perform-scan');
        $this->manualSearch = '';
        $this->showManualModal = true;
    }

    /**
     * Eksekusi scan manual terhadap handphone yang dipilih.
     */
    public function executeManualScan(int $phoneId, ScanService $scanService): void
    {
        Gate::authorize('perform-scan');
        $phone = Phone::with('employee')->find($phoneId);

        // Validasi keamanan: hanya HP yang berstatus APPROVED yang dapat dipindai manual
        if ($phone && $phone->isApproved()) {
            $this->showManualModal = false;

            if (!auth()->check()) {
                abort(403, 'Sesi petugas tidak valid atau telah berakhir.');
            }

            $result = $scanService->processScan(
                rawToken: $phone->qr_token,
                officerUserId: auth()->id(),
                notes: 'Pemindaian manual (Fallback QR Rusak / Tidak Terbaca)'
            );
            $this->applyScanResult($result);
        }
    }

    /**
     * Reset layar kembali ke mode Standby.
     */
    public function resetToStandby(): void
    {
        $this->screenState = 'STANDBY';
        $this->resultData = null;
        $this->dispatch('refocus-scan-input');
    }

    public function render(ScanService $scanService): View
    {
        $recentScans = $scanService->getRecentScans(10);

        // Kueri pencarian manual jika modal terbuka
        $manualEmployees = [];
        if ($this->showManualModal && strlen(trim($this->manualSearch)) >= 2) {
            $manualEmployees = Employee::with(['phones' => fn ($q) => $q->approved()])
                ->active()
                ->search($this->manualSearch)
                ->limit(6)
                ->get();
        }

        return view('livewire.scan.index', [
            'recentScans' => $recentScans,
            'manualEmployees' => $manualEmployees,
        ])->layout('layouts.app', [
            'title' => 'Layar Pemindaian Barcode Pos P2U — SIPANDA',
        ]);
    }
}
