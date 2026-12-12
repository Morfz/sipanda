<?php

namespace App\Livewire\Validations;

use App\Enums\Direction;
use App\Enums\ValidationStatus;
use App\Livewire\Concerns\HandlesWhatsappFlash;
use App\Models\DailyValidation;
use App\Models\PhoneLog;
use App\Models\Setting;
use App\Models\Violation;
use App\Services\ReportService;
use App\Services\WhatsappService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Validasi Harian Kasubsi Keamanan')]
class Index extends Component
{
    use WithPagination, HandlesWhatsappFlash;

    public string $filterStatus = 'ALL';
    public string $startDate = '';
    public string $endDate = '';

    public bool $showReviewModal = false;
    #[Locked]
    public ?int $selectedValidationId = null;
    #[Locked]
    public ?DailyValidation $selectedValidation = null;

    public string $validationNotes = '';
    public string $rejectionNotes = '';
    public bool $showRejectConfirmation = false;
    public bool $sendWaOnValidate = true;

    public function mount(): void
    {
        Gate::authorize('validate-daily');
        $this->syncValidationDates();
    }

    /**
     * Sinkronisasi tanggal pemindaian log ke tabel daily_validations.
     */
    public function syncValidationDates(): void
    {
        $thresholdDate = now(config('app.timezone', 'Asia/Makassar'))->subDays(60)->toDateString();

        $candidateDates = PhoneLog::where('scanned_date', '>=', $thresholdDate)
            ->distinct()
            ->pluck('scanned_date')
            ->push(today()->toDateString())
            ->unique();

        $existingDates = DailyValidation::whereDate('date', '>=', $thresholdDate)
            ->pluck('date')
            ->map(fn ($d) => $d->toDateString())
            ->flip();

        foreach ($candidateDates as $dateString) {
            if (! isset($existingDates[$dateString])) {
                try {
                    DailyValidation::firstOrCreate(
                        ['date' => Carbon::parse($dateString)->startOfDay()],
                        ['status' => ValidationStatus::PENDING]
                    );
                } catch (UniqueConstraintViolationException) {
                    // Sudah dibuat proses paralel
                }
            }
        }
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['filterStatus', 'startDate', 'endDate'], true)) {
            $this->resetPage();
        }
    }

    public function openReviewModal(int $validationId): void
    {
        Gate::authorize('validate-daily');
        $this->selectedValidationId = $validationId;
        $this->selectedValidation = DailyValidation::with(['validator'])->find($validationId);
        $this->validationNotes = $this->selectedValidation?->notes ?? '';
        $this->rejectionNotes = '';
        $this->showRejectConfirmation = false;
        $this->showReviewModal = true;
    }

    public function closeReviewModal(): void
    {
        $this->showReviewModal = false;
        $this->reset(['selectedValidationId', 'selectedValidation', 'validationNotes', 'rejectionNotes']);
        $this->showRejectConfirmation = false;
    }

    public function validateDaily(): void
    {
        Gate::authorize('validate-daily');
        if (! $this->selectedValidation) {
            return;
        }

        $this->validate([
            'validationNotes' => ['nullable', 'string', 'max:500'],
        ]);

        $alreadyValidated = false;
        $dateString = $this->selectedValidation->date->toDateString();
        $notes = trim($this->validationNotes) ?: 'Data keluar-masuk handphone telah diverifikasi lengkap dan tertib.';

        DB::transaction(function () use (&$alreadyValidated, $dateString, $notes) {
            $fresh = DailyValidation::find($this->selectedValidation->id);
            if (! $fresh || $fresh->isValidated()) {
                $alreadyValidated = true;
                return;
            }

            $fresh->update([
                'status' => ValidationStatus::VALIDATED,
                'validated_by' => auth()->id(),
                'validated_at' => now(),
                'notes' => $notes,
            ]);

            PhoneLog::where('scanned_date', $dateString)
                ->update(['validation_id' => $fresh->id]);

            $this->selectedValidation = $fresh;
        });

        if ($alreadyValidated) {
            session()->flash('warning', 'Rekapitulasi tanggal ini sudah divalidasi dan dikunci sebelumnya.');
            $this->closeReviewModal();
            return;
        }

        activity('validations')
            ->causedBy(auth()->user())
            ->performedOn($this->selectedValidation)
            ->log("Kasubsi Keamanan memvalidasi dan mengunci rekapitulasi harian tanggal {$dateString}. Catatan: {$notes}");

        if ($this->sendWaOnValidate && WhatsappService::isEnabled()) {
            try {
                $reportData = app(ReportService::class)->getReportData([
                    'type' => 'daily',
                    'date_from' => $dateString,
                    'date_to' => $dateString,
                ]);
                app(WhatsappService::class)->sendRecap($reportData);
            } catch (\Throwable $e) {
                Log::warning('[WhatsApp] Gagal kirim rekap saat validasi: ' . $e->getMessage());
            }
        }

        session()->flash('status', "Rekapitulasi harian tanggal {$this->selectedValidation->date->format('d/m/Y')} berhasil divalidasi dan dikunci.");
        $this->closeReviewModal();
    }

    public function sendWhatsAppDailyRecap(ReportService $reportService, WhatsappService $whatsappService): void
    {
        Gate::authorize('validate-daily');
        if (! $this->selectedValidation) {
            return;
        }

        $dateString = $this->selectedValidation->date->toDateString();
        $reportData = $reportService->getReportData([
            'type' => 'daily',
            'date_from' => $dateString,
            'date_to' => $dateString,
        ]);

        $this->sendWhatsappAndFlash(
            $whatsappService->formatRecapMessage($reportData),
            fn () => $whatsappService->sendRecap($reportData),
            'Rekapitulasi tanggal ' . $this->selectedValidation->date->format('d/m/Y') . ' berhasil dikirim ke grup WhatsApp!',
            'Layanan bot WhatsApp belum aktif di Pengaturan. Gunakan tombol "Buka WhatsApp Web" untuk membagikan rekap.'
        );
    }

    public function sendWhatsAppValidatorReminder(WhatsappService $whatsappService): void
    {
        Gate::authorize('validate-daily');
        if (! $this->selectedValidation) {
            return;
        }

        $details = $this->getSelectedDateDetails();
        $summaryData = [
            'date' => $this->selectedValidation->date->toDateString(),
            'institution_name' => Setting::institutionName(),
            'post_name' => Setting::postName(),
            'kakplp_name' => Setting::kakplpName(),
            'kakplp_title' => Setting::kakplpTitle(),
            'total_scans' => $details['total_scans'],
            'total_in' => $details['in_count'],
            'total_out' => $details['out_count'],
            'total_anomalies' => $details['anomalies_count'],
        ];

        $this->sendWhatsappAndFlash(
            $whatsappService->formatValidatorReminderMessage($summaryData),
            fn () => $whatsappService->sendValidatorReminder($summaryData),
            'Pengingat validasi tanggal ' . $this->selectedValidation->date->format('d/m/Y') . ' berhasil dikirim ke WhatsApp Kasubsi Keamanan!',
            'Layanan bot WhatsApp belum aktif di Pengaturan. Gunakan tombol "Buka WhatsApp Web" untuk mengirim pengingat.'
        );
    }

    public function showRejectForm(): void
    {
        Gate::authorize('validate-daily');
        $this->showRejectConfirmation = true;
    }

    public function cancelReject(): void
    {
        Gate::authorize('validate-daily');
        $this->showRejectConfirmation = false;
        $this->rejectionNotes = '';
    }

    public function rejectDaily(): void
    {
        Gate::authorize('validate-daily');
        if (! $this->selectedValidation) {
            return;
        }

        if ($this->selectedValidation->isValidated()) {
            session()->flash('warning', 'Rekapitulasi tanggal ini sudah divalidasi dan dikunci, sehingga tidak dapat ditolak.');
            $this->closeReviewModal();
            return;
        }

        $this->validate([
            'rejectionNotes' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejectionNotes.required' => 'Catatan alasan penolakan wajib diisi untuk rekam audit Kasubsi Keamanan.',
            'rejectionNotes.min' => 'Catatan penolakan minimal 5 karakter.',
            'rejectionNotes.max' => 'Catatan penolakan maksimal 500 karakter.',
        ]);

        $dateString = $this->selectedValidation->date->toDateString();
        $notes = trim($this->rejectionNotes);

        $this->selectedValidation->update([
            'status' => ValidationStatus::REJECTED,
            'validated_by' => auth()->id(),
            'validated_at' => now(),
            'notes' => $notes,
        ]);

        activity('validations')
            ->causedBy(auth()->user())
            ->performedOn($this->selectedValidation)
            ->log("Kasubsi Keamanan menolak validasi harian tanggal {$dateString}. Alasan: {$notes}");

        session()->flash('status', "Rekapitulasi harian tanggal {$this->selectedValidation->date->format('d/m/Y')} ditandai ditolak. Petugas P2U perlu menindaklanjuti catatan.");
        $this->closeReviewModal();
    }

    /**
     * @return array{in_count: int, out_count: int, total_scans: int, anomalies_count: int, logs: \Illuminate\Support\Collection, violations: \Illuminate\Support\Collection}
     */
    public function getSelectedDateDetails(): array
    {
        if (! $this->selectedValidation) {
            return [
                'in_count' => 0,
                'out_count' => 0,
                'total_scans' => 0,
                'anomalies_count' => 0,
                'logs' => collect(),
                'violations' => collect(),
            ];
        }

        $dateString = $this->selectedValidation->date->toDateString();

        $agg = PhoneLog::where('scanned_date', $dateString)
            ->selectRaw('COUNT(*) as total_scans')
            ->selectRaw('SUM(CASE WHEN direction = ? THEN 1 ELSE 0 END) as in_count', [Direction::IN->value])
            ->selectRaw('SUM(CASE WHEN direction = ? THEN 1 ELSE 0 END) as out_count', [Direction::OUT->value])
            ->selectRaw('SUM(CASE WHEN anomaly_type IS NOT NULL THEN 1 ELSE 0 END) as anomalies_count')
            ->first();

        $logs = PhoneLog::with(['employee', 'phone', 'scanner'])
            ->where('scanned_date', $dateString)
            ->latest('scanned_at')
            ->limit(20)
            ->get();

        $violations = Violation::with(['employee', 'phone', 'handler'])
            ->where(fn ($q) => $q->whereDate('created_at', $dateString)
                ->orWhereHas('phoneLog', fn ($lq) => $lq->where('scanned_date', $dateString)))
            ->latest()
            ->get();

        return [
            'in_count' => (int) ($agg->in_count ?? 0),
            'out_count' => (int) ($agg->out_count ?? 0),
            'total_scans' => (int) ($agg->total_scans ?? 0),
            'anomalies_count' => (int) ($agg->anomalies_count ?? 0),
            'logs' => $logs,
            'violations' => $violations,
        ];
    }

    public function render(): View
    {
        $query = DailyValidation::with(['validator'])->orderByDesc('date');

        if ($this->filterStatus !== 'ALL') {
            $query->where('status', $this->filterStatus);
        }
        if (! empty($this->startDate)) {
            $query->whereDate('date', '>=', $this->startDate);
        }
        if (! empty($this->endDate)) {
            $query->whereDate('date', '<=', $this->endDate);
        }

        $validations = $query->paginate(15);
        $dates = $validations->pluck('date')->map(fn ($d) => $d->toDateString())->toArray();

        $scanStats = [];
        if (! empty($dates)) {
            $statsRows = PhoneLog::query()
                ->where('scanned_date', '>=', min($dates))
                ->where('scanned_date', '<=', max($dates))
                ->selectRaw('COALESCE(scanned_date, DATE(scanned_at)) as log_date')
                ->selectRaw('SUM(CASE WHEN direction = ? THEN 1 ELSE 0 END) as in_count', [Direction::IN->value])
                ->selectRaw('SUM(CASE WHEN direction = ? THEN 1 ELSE 0 END) as out_count', [Direction::OUT->value])
                ->selectRaw('COUNT(*) as total_count')
                ->selectRaw('SUM(CASE WHEN anomaly_type IS NOT NULL THEN 1 ELSE 0 END) as anomalies_count')
                ->groupBy('log_date')
                ->get();

            foreach ($statsRows as $row) {
                $scanStats[$row->log_date] = [
                    'in' => (int) $row->in_count,
                    'out' => (int) $row->out_count,
                    'total' => (int) $row->total_count,
                    'anomalies' => (int) $row->anomalies_count,
                ];
            }
        }

        return view('livewire.validations.index', [
            'validations' => $validations,
            'scanStats' => $scanStats,
            'modalDetails' => $this->getSelectedDateDetails(),
            'summary' => [
                'total_pending' => DailyValidation::where('status', ValidationStatus::PENDING->value)->count(),
                'total_validated' => DailyValidation::where('status', ValidationStatus::VALIDATED->value)->count(),
                'total_rejected' => DailyValidation::where('status', ValidationStatus::REJECTED->value)->count(),
            ],
            'todayValidation' => DailyValidation::with(['validator'])
                ->whereDate('date', today()->toDateString())
                ->first(),
        ]);
    }
}
