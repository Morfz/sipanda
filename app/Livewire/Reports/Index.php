<?php

namespace App\Livewire\Reports;

use App\Models\Employee;
use App\Services\ReportService;
use App\Services\WhatsappService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $reportType = 'daily';
    public string $dateFrom = '';
    public string $dateTo = '';
    public ?int $employeeId = null;
    public string $unit = '';

    // Notifikasi & Link Berbagi WhatsApp
    public ?string $waFlashMessage = null;
    public ?string $waFlashType = null;
    public ?string $waShareUrl = null;

    protected $queryString = [
        'reportType' => ['except' => 'daily'],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'employeeId' => ['except' => null],
        'unit' => ['except' => ''],
    ];

    public function mount(): void
    {
        Gate::authorize('view-reports');
        $today = now()->format('Y-m-d');
        if (empty($this->dateFrom)) {
            $this->dateFrom = $today;
        }
        if (empty($this->dateTo)) {
            $this->dateTo = $today;
        }
    }

    public function updatedReportType(string $value): void
    {
        $today = now()->format('Y-m-d');

        if ($value === 'daily') {
            $this->dateFrom = $today;
            $this->dateTo = $today;
        } elseif ($value === 'weekly') {
            $this->dateFrom = now()->subDays(6)->format('Y-m-d');
            $this->dateTo = $today;
        } elseif ($value === 'monthly') {
            $this->dateFrom = now()->startOfMonth()->format('Y-m-d');
            $this->dateTo = now()->endOfMonth()->format('Y-m-d');
        }

        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function updatedEmployeeId(): void
    {
        $this->resetPage();
    }

    public function updatedUnit(): void
    {
        $this->resetPage();
    }

    /**
     * Kirim rekapitulasi data laporan saat ini ke WhatsApp.
     */
    public function sendWhatsAppRecap(ReportService $reportService, WhatsappService $whatsappService): void
    {
        Gate::authorize('view-reports');

        $reportData = $reportService->getReportData([
            'type' => $this->reportType,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'employee_id' => $this->employeeId,
            'unit' => $this->unit,
        ]);

        $message = $whatsappService->formatRecapMessage($reportData);
        $this->waShareUrl = $whatsappService->getShareUrl($message);

        if (WhatsappService::isEnabled()) {
            $result = $whatsappService->sendRecap($reportData);
            if ($result['success'] ?? false) {
                $this->waFlashMessage = 'Rekapitulasi berhasil dikirim otomatis ke grup WhatsApp!';
                $this->waFlashType = 'success';
            } else {
                $err = $result['error'] ?? 'Layanan tidak merespons';
                $this->waFlashMessage = "Gagal kirim otomatis ({$err}). Anda tetap dapat menggunakan tombol 'Buka WhatsApp Web' di bawah.";
                $this->waFlashType = 'warning';
            }
        } else {
            $this->waFlashMessage = 'Layanan bot WhatsApp belum aktif. Gunakan tombol "Buka WhatsApp Web" di bawah untuk membagikan rekapitulasi secara instan.';
            $this->waFlashType = 'info';
        }
    }

    public function dismissWaFlash(): void
    {
        $this->waFlashMessage = null;
        $this->waFlashType = null;
        $this->waShareUrl = null;
    }

    public function render(ReportService $reportService)
    {
        $reportData = $reportService->getReportData([
            'type' => $this->reportType,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'employee_id' => $this->employeeId,
            'unit' => $this->unit,
        ]);

        $employees = Employee::orderBy('name', 'asc')->get(['id', 'name', 'nip', 'unit']);
        $units = ['KPLP', 'Kamtib', 'Binadik', 'Giatja', 'Tata Usaha'];

        return view('livewire.reports.index', [
            'reportData' => $reportData,
            'employees' => $employees,
            'units' => $units,
        ])->layout('layouts.app', [
            'title' => 'Laporan Rekapitulasi Otomatis (M8)',
            'subtitle' => 'Pusat Ekspor Laporan Pengawasan Handphone Resmi Format PDF & Excel dengan Kop Surat Lapas',
        ]);
    }
}
