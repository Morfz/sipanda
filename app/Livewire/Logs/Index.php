<?php

namespace App\Livewire\Logs;

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Exports\PhoneLogsExport;
use App\Livewire\Concerns\HandlesAnomalies;
use App\Models\Employee;
use App\Models\PhoneLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class Index extends Component
{
    use WithPagination;
    use HandlesAnomalies;

    public function mount(): void
    {
        Gate::authorize('view-logs');
    }

    public string $search = '';
    public string $direction = '';
    public string $anomaly = '';
    public string $unit = '';
    public string $officerId = '';
    public string $startDate = '';
    public string $endDate = '';
    public int $perPage = 25;

    public ?PhoneLog $selectedLog = null;
    public bool $showDetailModal = false;

    protected $queryString = [
        'search' => ['except' => ''],
        'direction' => ['except' => ''],
        'anomaly' => ['except' => ''],
        'unit' => ['except' => ''],
        'officerId' => ['except' => ''],
        'startDate' => ['except' => ''],
        'endDate' => ['except' => ''],
        'page' => ['except' => 1],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingDirection(): void
    {
        $this->resetPage();
    }

    public function updatingAnomaly(): void
    {
        $this->resetPage();
    }

    public function updatingUnit(): void
    {
        $this->resetPage();
    }

    public function updatingOfficerId(): void
    {
        $this->resetPage();
    }

    public function updatingStartDate(): void
    {
        $this->resetPage();
    }

    public function updatingEndDate(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'direction',
            'anomaly',
            'unit',
            'officerId',
            'startDate',
            'endDate',
        ]);
        $this->resetPage();
    }

    public function showDetails(int $id): void
    {
        Gate::authorize('view-logs');
        $this->selectedLog = PhoneLog::with(['employee', 'phone', 'scanner', 'validation', 'violation.handler'])->findOrFail($id);
        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedLog = null;
    }

    public function exportExcel(): BinaryFileResponse
    {
        Gate::authorize('view-logs');
        $fileName = 'log-scan-hp-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(
            new PhoneLogsExport(
                startDate: $this->startDate ?: null,
                endDate: $this->endDate ?: null,
                search: $this->search ?: null,
                direction: $this->direction ?: null,
                anomaly: $this->anomaly ?: null,
                unit: $this->unit ?: null,
                officerId: $this->officerId ? (int) $this->officerId : null
            ),
            $fileName
        );
    }

    public function render(): View
    {
        $query = PhoneLog::query()
            ->with(['employee', 'phone', 'scanner', 'validation', 'violation.handler'])
            ->dateRange($this->startDate ?: null, $this->endDate ?: null)
            ->direction($this->direction ?: null)
            ->anomaly($this->anomaly ?: null)
            ->search($this->search ?: null);

        if (!empty($this->unit)) {
            $query->whereHas('employee', function (Builder $q) {
                $q->where('unit', $this->unit);
            });
        }

        if (!empty($this->officerId)) {
            $query->where('scanned_by', (int) $this->officerId);
        }

        $logs = $query->latest('scanned_at')->paginate($this->perPage);

        $units = Employee::query()
            ->select('unit')
            ->distinct()
            ->whereNotNull('unit')
            ->orderBy('unit')
            ->pluck('unit');

        $officers = User::role(['super_admin', 'petugas_p2u', 'admin_spion'])
            ->orderBy('name')
            ->get();

        $anomalies = AnomalyType::cases();

        return view('livewire.logs.index', [
            'logs' => $logs,
            'units' => $units,
            'officers' => $officers,
            'anomalies' => $anomalies,
        ])->layout('layouts.app', [
            'title' => 'Log Aktivitas & Deteksi Anomali Scan P2U',
            'header' => 'Log Aktivitas & Deteksi Anomali Scan P2U',
        ]);
    }
}
