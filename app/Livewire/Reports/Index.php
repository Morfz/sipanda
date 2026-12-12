<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\HandlesWhatsappFlash;
use App\Models\Employee;
use App\Services\ReportService;
use App\Services\WhatsappService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Index extends Component
{
    use HandlesWhatsappFlash;

    public string $reportType = 'daily';
    public string $dateFrom = '';
    public string $dateTo = '';
    public ?int $employeeId = null;
    public string $unit = '';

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
        $this->dateFrom = $this->dateFrom ?: $today;
        $this->dateTo = $this->dateTo ?: $today;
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
    }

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

        $this->sendWhatsappAndFlash(
            $whatsappService->formatRecapMessage($reportData),
            fn () => $whatsappService->sendRecap($reportData),
            'Rekapitulasi berhasil dikirim otomatis ke grup WhatsApp!',
            'Layanan bot WhatsApp belum aktif. Gunakan tombol "Buka WhatsApp Web" di bawah untuk membagikan rekapitulasi secara instan.'
        );
    }

    public function render(ReportService $reportService)
    {
        $reportData = $reportService->getReportData([
            'type' => $this->reportType,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'employee_id' => $this->employeeId,
            'unit' => $this->unit,
        ], 50);

        return view('livewire.reports.index', [
            'reportData' => $reportData,
            'employees' => Employee::orderBy('full_name', 'asc')->get(['id', 'full_name', 'nip', 'unit']),
            'units' => Employee::DEFAULT_UNITS,
        ])->layout('layouts.app', [
            'title' => 'Laporan Rekapitulasi Otomatis (M8)',
            'subtitle' => 'Pusat Ekspor Laporan Pengawasan Handphone Resmi Format PDF & Excel dengan Kop Surat Lapas',
        ]);
    }
}
