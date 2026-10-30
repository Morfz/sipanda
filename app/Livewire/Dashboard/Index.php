<?php

namespace App\Livewire\Dashboard;

use App\Enums\Direction;
use App\Enums\PhoneStatus;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Violation;
use App\Services\SystemHealthService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard Monitoring')]
class Index extends Component
{
    /**
     * Properti modal penanganan kasus anomali terbuka.
     */
    public bool $showHandleModal = false;
    public ?int $selectedViolationId = null;
    public ?Violation $selectedViolation = null;
    public string $handleNotes = '';

    /**
     * Interval polling auto-refresh (dalam detik).
     */
    public int $pollInterval = 10;
    public bool $isPollingActive = true;

    /**
     * Buka modal penanganan kasus anomali terbuka.
     */
    public function openHandleModal(int $violationId): void
    {
        $this->selectedViolationId = $violationId;
        $this->selectedViolation = Violation::with(['employee', 'phone', 'phoneLog'])->find($violationId);
        $this->handleNotes = '';
        $this->showHandleModal = true;
    }

    /**
     * Simpan penanganan kasus anomali terbuka oleh petugas berwenang.
     */
    public function saveHandleViolation(): void
    {
        $this->validate([
            'handleNotes' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'handleNotes.required' => 'Catatan penanganan wajib diisi.',
            'handleNotes.min' => 'Catatan penanganan minimal 3 karakter.',
            'handleNotes.max' => 'Catatan penanganan maksimal 500 karakter.',
        ]);

        if ($this->selectedViolation) {
            $this->selectedViolation->update([
                'status' => 'handled',
                'handled_by' => auth()->id(),
                'handled_at' => now(),
                'notes' => trim($this->handleNotes),
            ]);

            activity('violations')
                ->causedBy(auth()->user())
                ->performedOn($this->selectedViolation)
                ->log("Menandai penanganan anomali #{$this->selectedViolation->id} ({$this->selectedViolation->type}): {$this->handleNotes}");

            session()->flash('status', 'Kasus anomali berhasil ditandai telah ditangani.');
        }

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
    }

    /**
     * Alihkan status aktif auto-refresh polling.
     */
    public function togglePolling(): void
    {
        $this->isPollingActive = !$this->isPollingActive;
    }

    /**
     * Dapatkan ringkasan metrik statistik kartu dashboard.
     *
     * @return array<string, int|float|string>
     */
    public function getMetrics(): array
    {
        $today = Carbon::today();

        // 1. HP sedang di dalam area Lapas
        $insideCount = Phone::approved()->where('current_location', 'inside')->count();

        // 2. Scan Masuk (IN) hari ini
        $inTodayCount = PhoneLog::whereDate('scanned_at', $today)
            ->where('direction', Direction::IN->value)
            ->count();

        // 3. Scan Keluar (OUT) hari ini
        $outTodayCount = PhoneLog::whereDate('scanned_at', $today)
            ->where('direction', Direction::OUT->value)
            ->count();

        // 4. Anomali terbuka (belum ditangani)
        $openAnomaliesCount = Violation::where('status', 'open')->count();

        // 5. Persentase pegawai yang sudah memiliki minimal 1 HP disetujui
        $totalActiveEmployees = Employee::active()->count();
        $employeesWithApprovedPhone = Employee::active()
            ->whereHas('phones', function ($q) {
                $q->where('status', PhoneStatus::APPROVED->value);
            })
            ->count();

        $registeredEmployeePercent = $totalActiveEmployees > 0
            ? round(($employeesWithApprovedPhone / $totalActiveEmployees) * 100, 1)
            : 0.0;

        // Total HP disetujui (aktif berstiker)
        $totalApprovedPhones = Phone::approved()->count();

        return [
            'inside_count' => $insideCount,
            'in_today_count' => $inTodayCount,
            'out_today_count' => $outTodayCount,
            'open_anomalies_count' => $openAnomaliesCount,
            'registered_percent' => $registeredEmployeePercent,
            'total_active_employees' => $totalActiveEmployees,
            'employees_with_phone' => $employeesWithApprovedPhone,
            'total_approved_phones' => $totalApprovedPhones,
        ];
    }

    /**
     * Siapkan data tren harian 30 hari terakhir untuk Chart.js (Masuk vs Keluar).
     *
     * @return array{labels: array<string>, in: array<int>, out: array<int>}
     */
    public function getDailyTrendData(): array
    {
        $startDate = Carbon::today()->subDays(29)->startOfDay();
        $endDate = Carbon::today()->endOfDay();

        // Ambil data log 30 hari terakhir
        $logs = PhoneLog::whereBetween('scanned_at', [$startDate, $endDate])
            ->whereIn('direction', [Direction::IN->value, Direction::OUT->value])
            ->get(['scanned_at', 'direction']);

        $inMap = [];
        $outMap = [];

        foreach ($logs as $log) {
            $key = $log->scanned_at->format('Y-m-d');
            if ($log->direction === Direction::IN) {
                $inMap[$key] = ($inMap[$key] ?? 0) + 1;
            } elseif ($log->direction === Direction::OUT) {
                $outMap[$key] = ($outMap[$key] ?? 0) + 1;
            }
        }

        $labels = [];
        $inSeries = [];
        $outSeries = [];

        $indonesianMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $key = $date->format('Y-m-d');
            $labels[] = $date->format('d') . ' ' . ($indonesianMonths[(int)$date->format('n')] ?? '');
            $inSeries[] = $inMap[$key] ?? 0;
            $outSeries[] = $outMap[$key] ?? 0;
        }

        return [
            'labels' => $labels,
            'in' => $inSeries,
            'out' => $outSeries,
        ];
    }

    /**
     * Siapkan data distribusi handphone per unit kerja pegawai untuk Chart.js.
     *
     * @return array{labels: array<string>, data: array<int>}
     */
    public function getUnitDistributionData(): array
    {
        $phones = Phone::approved()->with('employee:id,unit')->get();

        $defaultUnits = ['KPLP', 'Kamtib', 'Binadik', 'Giatja', 'Tata Usaha'];
        $unitCounts = array_fill_keys($defaultUnits, 0);

        foreach ($phones as $phone) {
            $unit = $phone->employee?->unit ?: 'Lainnya';
            $unitCounts[$unit] = ($unitCounts[$unit] ?? 0) + 1;
        }

        return [
            'labels' => array_keys($unitCounts),
            'data' => array_values($unitCounts),
        ];
    }

    /**
     * Siapkan data jam tersibuk keluar-masuk handphone (06:00 s.d. 20:00).
     *
     * @return array{labels: array<string>, data: array<int>}
     */
    public function getBusiestHoursData(): array
    {
        // Analisis log 30 hari terakhir untuk menemukan pola jam sibuk
        $startDate = Carbon::today()->subDays(30)->startOfDay();
        $logs = PhoneLog::where('scanned_at', '>=', $startDate)->get(['scanned_at']);

        $hourCounts = array_fill(0, 24, 0);

        foreach ($logs as $log) {
            if ($log->scanned_at) {
                $h = (int) $log->scanned_at->format('H');
                $hourCounts[$h]++;
            }
        }

        $labels = [];
        $data = [];

        // Fokus pada jam kerja & pergantian regu pengamanan Lapas (06:00 - 20:00)
        for ($hour = 6; $hour <= 20; $hour++) {
            $labels[] = sprintf('%02d:00', $hour);
            $data[] = $hourCounts[$hour];
        }

        return [
            'labels' => $labels,
            'data' => $data,
        ];
    }

    /**
     * Render antarmuka dashboard monitoring SPION.
     */
    public function render(): View
    {
        $metrics = $this->getMetrics();
        $dailyTrend = $this->getDailyTrendData();
        $unitDistribution = $this->getUnitDistributionData();
        $busiestHours = $this->getBusiestHoursData();

        // 10 Aktivitas Scan Terbaru
        $recentLogs = PhoneLog::with(['employee', 'phone', 'scanner'])
            ->latest('scanned_at')
            ->latest('id')
            ->limit(10)
            ->get();

        // Daftar Anomali Terbuka (Maksimal 5 teratas)
        $openAnomalies = Violation::with(['employee', 'phone', 'phoneLog'])
            ->where('status', 'open')
            ->latest()
            ->limit(5)
            ->get();

        // Peringatan otomatis sistem & cadangan data (M10)
        $systemWarnings = app(SystemHealthService::class)->hasCriticalWarnings();

        return view('livewire.dashboard.index', [
            'metrics' => $metrics,
            'dailyTrend' => $dailyTrend,
            'unitDistribution' => $unitDistribution,
            'busiestHours' => $busiestHours,
            'recentLogs' => $recentLogs,
            'openAnomalies' => $openAnomalies,
            'systemWarnings' => $systemWarnings,
        ]);
    }
}
