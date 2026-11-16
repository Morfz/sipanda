<?php

namespace App\Livewire\Validations;

use App\Enums\Direction;
use App\Enums\ValidationStatus;
use App\Models\DailyValidation;
use App\Models\PhoneLog;
use App\Models\Violation;
use App\Services\ReportService;
use App\Services\WhatsappService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Validasi Harian Ka.KPLP')]
class Index extends Component
{
    use WithPagination;

    /**
     * Filter status validasi (ALL, PENDING, VALIDATED, REJECTED).
     */
    public string $filterStatus = 'ALL';

    /**
     * Filter rentang tanggal.
     */
    public string $startDate = '';
    public string $endDate = '';

    /**
     * Properti modal tinjau rekapitulasi harian.
     */
    public bool $showReviewModal = false;
    public ?int $selectedValidationId = null;
    public ?DailyValidation $selectedValidation = null;

    /**
     * Input formulir validasi / penolakan.
     */
    public string $validationNotes = '';
    public string $rejectionNotes = '';
    public bool $showRejectConfirmation = false;

    /**
     * Opsi & Notifikasi WhatsApp.
     */
    public bool $sendWaOnValidate = true;
    public ?string $waFlashMessage = null;
    public ?string $waFlashType = null;
    public ?string $waShareUrl = null;

    /**
     * Inisialisasi awal komponen dan sinkronisasi tanggal yang memiliki catatan log scan.
     */
    public function mount(): void
    {
        Gate::authorize('validate-daily');

        $this->syncValidationDates();
    }

    /**
     * Sinkronisasi berkala tanggal pemindaian log ke tabel daily_validations (netral database).
     */
    public function syncValidationDates(): void
    {
        // 1. Selalu pastikan hari ini terdaftar
        $todayStr = today()->toDateString();
        if (!DailyValidation::whereDate('date', $todayStr)->exists()) {
            DailyValidation::create([
                'date' => Carbon::parse($todayStr)->startOfDay(),
                'status' => ValidationStatus::PENDING,
            ]);
        }

        // 2. Periksa tanggal aktivitas log dalam 60 hari terakhir (agregasi SQL netral, kolom turunan scanned_date)
        $thresholdDate = now(config('app.timezone', 'Asia/Makassar'))->subDays(60)->toDateString();
        $recentLogDates = PhoneLog::where('scanned_date', '>=', $thresholdDate)
            ->distinct()
            ->pluck('scanned_date');

        foreach ($recentLogDates as $dateString) {
            if (!DailyValidation::whereDate('date', $dateString)->exists()) {
                DailyValidation::create([
                    'date' => Carbon::parse($dateString)->startOfDay(),
                    'status' => ValidationStatus::PENDING,
                ]);
            }
        }
    }

    /**
     * Reset pagination saat filter diubah.
     */
    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatedStartDate(): void
    {
        $this->resetPage();
    }

    public function updatedEndDate(): void
    {
        $this->resetPage();
    }

    /**
     * Buka modal tinjau rekapitulasi harian untuk tanggal yang dipilih.
     */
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

    /**
     * Tutup modal peninjauan rekapitulasi harian.
     */
    public function closeReviewModal(): void
    {
        $this->showReviewModal = false;
        $this->selectedValidationId = null;
        $this->selectedValidation = null;
        $this->validationNotes = '';
        $this->rejectionNotes = '';
        $this->showRejectConfirmation = false;
    }

    /**
     * Eksekusi aksi validasi harian oleh Ka.KPLP dan kunci seluruh log pada tanggal tersebut.
     */
    public function validateDaily(): void
    {
        Gate::authorize('validate-daily');

        if (!$this->selectedValidation) {
            return;
        }

        // Cegah validasi ulang jika sudah terkunci
        if ($this->selectedValidation->isValidated()) {
            session()->flash('warning', 'Rekapitulasi tanggal ini sudah divalidasi dan dikunci sebelumnya.');
            $this->closeReviewModal();
            return;
        }

        $dateString = $this->selectedValidation->date->toDateString();

        // 1. Perbarui status catatan validasi harian
        $notes = trim($this->validationNotes) ?: 'Data keluar-masuk handphone telah diverifikasi lengkap dan tertib.';
        $this->selectedValidation->update([
            'status' => ValidationStatus::VALIDATED,
            'validated_by' => auth()->id(),
            'validated_at' => now(),
            'notes' => $notes,
        ]);

        // 2. Kunci seluruh log pemindaian pada tanggal tersebut dengan mengaitkan validation_id
        PhoneLog::whereDate('scanned_at', $dateString)
            ->update(['validation_id' => $this->selectedValidation->id]);

        // 3. Catat audit trail Spatie Activitylog
        activity('validations')
            ->causedBy(auth()->user())
            ->performedOn($this->selectedValidation)
            ->log("Ka.KPLP memvalidasi dan mengunci rekapitulasi harian tanggal {$dateString}. Catatan: {$notes}");

        // 4. Kirim rekap ke WhatsApp jika opsi dicentang dan layanan aktif
        if ($this->sendWaOnValidate && WhatsappService::isEnabled()) {
            try {
                $reportService = app(ReportService::class);
                $whatsappService = app(WhatsappService::class);
                $reportData = $reportService->getReportData([
                    'type' => 'daily',
                    'date_from' => $dateString,
                    'date_to' => $dateString,
                ]);
                $whatsappService->sendRecap($reportData);
            } catch (\Throwable $e) {
                Log::warning('[WhatsApp] Gagal kirim rekap saat validasi: ' . $e->getMessage());
            }
        }

        session()->flash('status', "Rekapitulasi harian tanggal {$this->selectedValidation->date->format('d/m/Y')} berhasil divalidasi dan dikunci.");
        $this->closeReviewModal();
    }

    /**
     * Kirim rekapitulasi harian tanggal yang sedang dibuka ke WhatsApp.
     */
    public function sendWhatsAppDailyRecap(ReportService $reportService, WhatsappService $whatsappService): void
    {
        Gate::authorize('validate-daily');

        if (!$this->selectedValidation) {
            return;
        }

        $dateString = $this->selectedValidation->date->toDateString();
        $reportData = $reportService->getReportData([
            'type' => 'daily',
            'date_from' => $dateString,
            'date_to' => $dateString,
        ]);

        $message = $whatsappService->formatRecapMessage($reportData);
        $this->waShareUrl = $whatsappService->getShareUrl($message);

        if (WhatsappService::isEnabled()) {
            $result = $whatsappService->sendRecap($reportData);
            if ($result['success'] ?? false) {
                $this->waFlashMessage = 'Rekapitulasi tanggal ' . $this->selectedValidation->date->format('d/m/Y') . ' berhasil dikirim ke grup WhatsApp!';
                $this->waFlashType = 'success';
            } else {
                $err = $result['error'] ?? 'Layanan WhatsApp tidak terhubung';
                $this->waFlashMessage = "Gagal kirim otomatis ({$err}). Anda dapat membagikannya via tombol 'Buka WhatsApp Web'.";
                $this->waFlashType = 'warning';
            }
        } else {
            $this->waFlashMessage = 'Layanan bot WhatsApp belum aktif di Pengaturan. Gunakan tombol "Buka WhatsApp Web" untuk membagikan rekap.';
            $this->waFlashType = 'info';
        }
    }

    /**
     * Kirim pengingat validasi untuk tanggal yang sedang ditinjau ke WhatsApp.
     */
    public function sendWhatsAppValidatorReminder(WhatsappService $whatsappService): void
    {
        Gate::authorize('validate-daily');

        if (!$this->selectedValidation) {
            return;
        }

        $dateString = $this->selectedValidation->date->toDateString();
        $details = $this->getSelectedDateDetails();

        $summaryData = [
            'date' => $dateString,
            'institution_name' => \App\Models\Setting::institutionName(),
            'post_name' => \App\Models\Setting::postName(),
            'kakplp_name' => \App\Models\Setting::kakplpName(),
            'kakplp_title' => \App\Models\Setting::kakplpTitle(),
            'total_scans' => $details['total_scans'],
            'total_in' => $details['in_count'],
            'total_out' => $details['out_count'],
            'total_anomalies' => $details['anomalies_count'],
        ];

        $message = $whatsappService->formatValidatorReminderMessage($summaryData);
        $this->waShareUrl = $whatsappService->getShareUrl($message);

        if (WhatsappService::isEnabled()) {
            $result = $whatsappService->sendValidatorReminder($summaryData);
            if ($result['success'] ?? false) {
                $this->waFlashMessage = 'Pengingat validasi tanggal ' . $this->selectedValidation->date->format('d/m/Y') . ' berhasil dikirim ke WhatsApp Ka.KPLP!';
                $this->waFlashType = 'success';
            } else {
                $err = $result['error'] ?? 'Layanan WhatsApp tidak terhubung';
                $this->waFlashMessage = "Gagal kirim otomatis ({$err}). Anda dapat membagikannya via tombol 'Buka WhatsApp Web'.";
                $this->waFlashType = 'warning';
            }
        } else {
            $this->waFlashMessage = 'Layanan bot WhatsApp belum aktif di Pengaturan. Gunakan tombol "Buka WhatsApp Web" untuk mengirim pengingat.';
            $this->waFlashType = 'info';
        }
    }

    public function dismissWaFlash(): void
    {
        $this->waFlashMessage = null;
        $this->waFlashType = null;
        $this->waShareUrl = null;
    }

    /**
     * Buka konfirmasi penolakan validasi.
     */
    public function showRejectForm(): void
    {
        Gate::authorize('validate-daily');
        $this->showRejectConfirmation = true;
    }

    /**
     * Batal tolak validasi.
     */
    public function cancelReject(): void
    {
        Gate::authorize('validate-daily');
        $this->showRejectConfirmation = false;
        $this->rejectionNotes = '';
    }

    /**
     * Eksekusi penolakan validasi harian oleh Ka.KPLP (wajib mengisi catatan penolakan).
     */
    public function rejectDaily(): void
    {
        Gate::authorize('validate-daily');

        if (!$this->selectedValidation) {
            return;
        }

        // Validasi aturan bisnis Bagian 5 & M7: Penolakan WAJIB disertai catatan alasan
        $this->validate([
            'rejectionNotes' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejectionNotes.required' => 'Catatan alasan penolakan wajib diisi untuk rekam audit Ka.KPLP.',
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
            ->log("Ka.KPLP menolak validasi harian tanggal {$dateString}. Alasan: {$notes}");

        session()->flash('status', "Rekapitulasi harian tanggal {$this->selectedValidation->date->format('d/m/Y')} ditandai ditolak. Petugas P2U perlu menindaklanjuti catatan.");
        $this->closeReviewModal();
    }

    /**
     * Ambil rincian ringkasan log dan anomali untuk tanggal yang sedang ditinjau.
     *
     * @return array{in_count: int, out_count: int, total_scans: int, anomalies_count: int, logs: \Illuminate\Support\Collection, violations: \Illuminate\Support\Collection}
     */
    public function getSelectedDateDetails(): array
    {
        if (!$this->selectedValidation) {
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

        $inCount = PhoneLog::whereDate('scanned_at', $dateString)
            ->where('direction', Direction::IN->value)
            ->count();

        $outCount = PhoneLog::whereDate('scanned_at', $dateString)
            ->where('direction', Direction::OUT->value)
            ->count();

        $totalScans = PhoneLog::whereDate('scanned_at', $dateString)->count();

        $anomaliesCount = PhoneLog::whereDate('scanned_at', $dateString)
            ->whereNotNull('anomaly_type')
            ->count();

        $logs = PhoneLog::with(['employee', 'phone', 'scanner'])
            ->whereDate('scanned_at', $dateString)
            ->latest('scanned_at')
            ->limit(20)
            ->get();

        $violations = Violation::with(['employee', 'phone', 'handler'])
            ->where(function ($q) use ($dateString) {
                $q->whereDate('created_at', $dateString)
                    ->orWhereHas('phoneLog', function ($logQuery) use ($dateString) {
                        $logQuery->whereDate('scanned_at', $dateString);
                    });
            })
            ->latest()
            ->get();

        return [
            'in_count' => $inCount,
            'out_count' => $outCount,
            'total_scans' => $totalScans,
            'anomalies_count' => $anomaliesCount,
            'logs' => $logs,
            'violations' => $violations,
        ];
    }

    /**
     * Render tampilan Livewire daftar rekapitulasi harian.
     */
    public function render(): View
    {
        $query = DailyValidation::with(['validator'])
            ->orderByDesc('date');

        if ($this->filterStatus !== 'ALL') {
            $query->where('status', $this->filterStatus);
        }

        if (!empty($this->startDate)) {
            $query->whereDate('date', '>=', $this->startDate);
        }

        if (!empty($this->endDate)) {
            $query->whereDate('date', '<=', $this->endDate);
        }

        $validations = $query->paginate(15);

        // Hitung statistik untuk setiap item pada halaman ini
        $dates = $validations->pluck('date')->map(fn ($d) => $d->toDateString())->toArray();

        $scanStats = [];
        if (!empty($dates)) {
            $minDate = min($dates);
            $maxDate = max($dates);
            $logs = PhoneLog::whereDate('scanned_at', '>=', $minDate)
                ->whereDate('scanned_at', '<=', $maxDate)
                ->get(['scanned_at', 'direction', 'anomaly_type']);

            foreach ($logs as $log) {
                $d = $log->scanned_at->toDateString();
                if (!isset($scanStats[$d])) {
                    $scanStats[$d] = ['in' => 0, 'out' => 0, 'total' => 0, 'anomalies' => 0];
                }
                if ($log->direction === Direction::IN) {
                    $scanStats[$d]['in']++;
                } elseif ($log->direction === Direction::OUT) {
                    $scanStats[$d]['out']++;
                }
                $scanStats[$d]['total']++;
                if ($log->anomaly_type) {
                    $scanStats[$d]['anomalies']++;
                }
            }
        }

        // Detail data tanggal yang aktif di modal
        $modalDetails = $this->getSelectedDateDetails();

        // Ringkasan metrik statistik atas
        $summary = [
            'total_pending' => DailyValidation::where('status', ValidationStatus::PENDING->value)->count(),
            'total_validated' => DailyValidation::where('status', ValidationStatus::VALIDATED->value)->count(),
            'total_rejected' => DailyValidation::where('status', ValidationStatus::REJECTED->value)->count(),
        ];

        // Validasi harian khusus hari ini untuk tindakan kilat Ka.KPLP
        $todayValidation = DailyValidation::with(['validator'])
            ->whereDate('date', today()->toDateString())
            ->first();

        return view('livewire.validations.index', [
            'validations' => $validations,
            'scanStats' => $scanStats,
            'modalDetails' => $modalDetails,
            'summary' => $summary,
            'todayValidation' => $todayValidation,
        ]);
    }
}
