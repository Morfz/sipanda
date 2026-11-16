<?php

namespace App\Livewire\Dashboard;

use App\Enums\Direction;
use App\Enums\PhoneStatus;
use App\Livewire\Concerns\HandlesAnomalies;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Violation;
use App\Services\SystemHealthService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard Monitoring')]
class Index extends Component
{
    use HandlesAnomalies;

    /**
     * Interval polling auto-refresh (dalam detik).
     */
    public int $pollInterval = 10;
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
        return Cache::remember('dashboard.daily_trend', 30, function () {
            $tz = config('app.timezone', 'Asia/Makassar');
            $startDate = Carbon::today($tz)->subDays(29)->toDateString();
            $endDate = Carbon::today($tz)->toDateString();

            // Agregasi SQL murni, database-agnostic (ANSI SQL GROUP BY)
            $trendCounts = DB::table('phone_logs')
                ->select('scanned_date', 'direction', DB::raw('COUNT(*) as total'))
                ->whereBetween('scanned_date', [$startDate, $endDate])
                ->whereIn('direction', [Direction::IN->value, Direction::OUT->value])
                ->groupBy('scanned_date', 'direction')
                ->get();

            $inMap = [];
            $outMap = [];

            foreach ($trendCounts as $row) {
                $d = $row->scanned_date;
                if ($row->direction === Direction::IN->value) {
                    $inMap[$d] = (int) $row->total;
                } elseif ($row->direction === Direction::OUT->value) {
                    $outMap[$d] = (int) $row->total;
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
                $date = Carbon::today($tz)->subDays($i);
                $key = $date->toDateString();
                $labels[] = $date->format('d') . ' ' . ($indonesianMonths[(int)$date->format('n')] ?? '');
                $inSeries[] = $inMap[$key] ?? 0;
                $outSeries[] = $outMap[$key] ?? 0;
            }

            return [
                'labels' => $labels,
                'in' => $inSeries,
                'out' => $outSeries,
            ];
        });
    }

    /**
     * Siapkan data distribusi handphone per unit kerja pegawai via agregasi SQL (Cache 30 detik).
     *
     * @return array{labels: array<string>, data: array<int>}
     */
    public function getUnitDistributionData(): array
    {
        return Cache::remember('dashboard.unit_distribution', 30, function () {
            $rawCounts = DB::table('phones')
                ->join('employees', 'phones.employee_id', '=', 'employees.id')
                ->where('phones.status', PhoneStatus::APPROVED->value)
                ->whereNull('phones.deleted_at')
                ->whereNull('employees.deleted_at')
                ->select('employees.unit', DB::raw('COUNT(*) as total'))
                ->groupBy('employees.unit')
                ->pluck('total', 'employees.unit')
                ->all();

            $defaultUnits = ['KPLP', 'Kamtib', 'Binadik', 'Giatja', 'Tata Usaha'];
            $unitCounts = array_fill_keys($defaultUnits, 0);

            foreach ($rawCounts as $unit => $total) {
                $unitKey = !empty($unit) ? $unit : 'Lainnya';
                if (array_key_exists($unitKey, $unitCounts)) {
                    $unitCounts[$unitKey] = (int) $total;
                } else {
                    $unitCounts[$unitKey] = ($unitCounts[$unitKey] ?? 0) + (int) $total;
                }
            }

            return [
                'labels' => array_keys($unitCounts),
                'data' => array_values($unitCounts),
            ];
        });
    }

    /**
     * Siapkan data jam tersibuk keluar-masuk handphone via agregasi SQL (Cache 30 detik).
     *
     * @return array{labels: array<string>, data: array<int>}
     */
    public function getBusiestHoursData(): array
    {
        return Cache::remember('dashboard.busiest_hours', 30, function () {
            // Analisis log 30 hari terakhir untuk menemukan pola jam sibuk
            $tz = config('app.timezone', 'Asia/Makassar');
            $startDateStr = Carbon::today($tz)->subDays(30)->toDateString();

            $hourCountsRaw = DB::table('phone_logs')
                ->select('scanned_hour', DB::raw('COUNT(*) as total'))
                ->where('scanned_date', '>=', $startDateStr)
                ->whereNotNull('scanned_hour')
                ->groupBy('scanned_hour')
                ->pluck('total', 'scanned_hour')
                ->all();

            $hourCounts = array_fill(0, 24, 0);
            foreach ($hourCountsRaw as $h => $cnt) {
                $hourCounts[(int) $h] = (int) $cnt;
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
        });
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

        // Kirim event pembaruan data ke browser untuk memperbarui data grafik di sisi klien secara in-place
        $this->dispatch('dashboard-charts-updated', [
            'dailyTrend' => $dailyTrend,
            'unitDistribution' => $unitDistribution,
            'busiestHours' => $busiestHours,
        ]);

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
