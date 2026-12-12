<?php

namespace App\Livewire\Dashboard;

use App\Enums\Direction;
use App\Enums\PhoneStatus;
use App\Http\Controllers\DashboardChartController;
use App\Livewire\Concerns\HandlesAnomalies;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Violation;
use App\Services\SystemHealthService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard Monitoring')]
class Index extends Component
{
    use HandlesAnomalies;

    public bool $isPollingActive = true;

    /**
     * Alihkan status aktif auto-refresh polling.
     */
    public function togglePolling(): void
    {
        $this->isPollingActive = !$this->isPollingActive;
    }

    /**
     * Dapatkan ringkasan metrik statistik kartu dashboard (Cache 30 detik).
     *
     * @return array<string, int|float|string>
     */
    public function getMetrics(): array
    {
        return Cache::remember('dashboard.metrics', 30, function () {
            $tz = config('app.timezone', 'Asia/Makassar');
            $today = Carbon::today($tz)->toDateString();

            // 1. HP sedang di dalam area Lapas
            $insideCount = Phone::approved()->where('current_location', 'inside')->count();

            // 2. Scan Masuk (IN) hari ini (menggunakan indeks scanned_date + direction)
            $inTodayCount = PhoneLog::where('scanned_date', $today)
                ->where('direction', Direction::IN->value)
                ->count();

            // 3. Scan Keluar (OUT) hari ini (menggunakan indeks scanned_date + direction)
            $outTodayCount = PhoneLog::where('scanned_date', $today)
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
        });
    }

    /**
     * Siapkan data tren harian 30 hari terakhir untuk Chart.js via agregasi SQL (Cache 30 detik).
     *
     * @return array{labels: array<string>, in: array<int>, out: array<int>}
     */
    public function getDailyTrendData(): array
    {
        return DashboardChartController::dailyTrendData();
    }

    public function getUnitDistributionData(): array
    {
        return DashboardChartController::unitDistributionData();
    }

    public function getBusiestHoursData(): array
    {
        return DashboardChartController::busiestHoursData();
    }

    /**
     * Render antarmuka dashboard monitoring SIPANDA.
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

        // Daftar Anomali (Prioritaskan status terbuka, lalu kasus tertangani; maksimal 5 teratas)
        $openAnomalies = Violation::with(['employee', 'phone', 'phoneLog', 'handler'])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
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
