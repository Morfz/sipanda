<?php

namespace App\Livewire\Reports;

use App\Models\Employee;
use App\Services\ReportService;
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
            'header' => view('components.header-simple', [
                'title' => 'Laporan Rekapitulasi Otomatis (M8)',
                'subtitle' => 'Pusat Ekspor Laporan Pengawasan Handphone Resmi Format PDF & Excel dengan Kop Surat Lapas',
            ]),
        ]);
    }
}
