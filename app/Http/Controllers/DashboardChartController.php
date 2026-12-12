<?php

namespace App\Http\Controllers;

use App\Enums\Direction;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardChartController extends Controller
{
    public function data(Request $request): JsonResponse
    {
        if ($request->user()?->hasRole(UserRole::PEGAWAI->value)) {
            abort(403, 'Peran Anda tidak diizinkan mengakses data grafik dashboard.');
        }

        $data = Cache::remember('dashboard.charts_data', 30, function () {
            $trend = static::dailyTrendData();
            $units = static::unitDistributionData();
            $hours = static::busiestHoursData();

            return [
                'trend' => ['labels' => $trend['labels'], 'masuk' => $trend['in'], 'keluar' => $trend['out']],
                'units' => ['labels' => $units['labels'], 'values' => $units['data']],
                'hours' => ['labels' => $hours['labels'], 'values' => $hours['data']],
                'generated_at' => Carbon::now(config('app.timezone', 'Asia/Makassar'))->toIso8601String(),
            ];
        });

        return response()->json($data);
    }

    /**
     * @return array{labels: array<string>, in: array<int>, out: array<int>}
     */
    public static function dailyTrendData(): array
    {
        return Cache::remember('dashboard.daily_trend', 30, function () {
            $tz = config('app.timezone', 'Asia/Makassar');
            $startDate = Carbon::today($tz)->subDays(29)->toDateString();
            $endDate = Carbon::today($tz)->toDateString();

            $trendCounts = DB::table('phone_logs')
                ->select('scanned_date', 'direction', DB::raw('COUNT(*) as total'))
                ->whereBetween('scanned_date', [$startDate, $endDate])
                ->whereIn('direction', [Direction::IN->value, Direction::OUT->value])
                ->groupBy('scanned_date', 'direction')
                ->get();

            $inMap = $outMap = [];
            foreach ($trendCounts as $row) {
                if ($row->direction === Direction::IN->value) {
                    $inMap[$row->scanned_date] = (int) $row->total;
                } elseif ($row->direction === Direction::OUT->value) {
                    $outMap[$row->scanned_date] = (int) $row->total;
                }
            }

            $months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
            $labels = $in = $out = [];

            for ($i = 29; $i >= 0; $i--) {
                $date = Carbon::today($tz)->subDays($i);
                $key = $date->toDateString();
                $labels[] = $date->format('d') . ' ' . ($months[(int) $date->format('n')] ?? '');
                $in[] = $inMap[$key] ?? 0;
                $out[] = $outMap[$key] ?? 0;
            }

            return ['labels' => $labels, 'in' => $in, 'out' => $out];
        });
    }

    /**
     * @return array{labels: array<string>, data: array<int>}
     */
    public static function unitDistributionData(): array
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

            $unitCounts = array_fill_keys(Employee::DEFAULT_UNITS, 0);
            foreach ($rawCounts as $unit => $total) {
                $unitKey = ! empty($unit) ? $unit : 'Lainnya';
                $unitCounts[$unitKey] = ($unitCounts[$unitKey] ?? 0) + (int) $total;
            }

            return ['labels' => array_keys($unitCounts), 'data' => array_values($unitCounts)];
        });
    }

    /**
     * @return array{labels: array<string>, data: array<int>}
     */
    public static function busiestHoursData(): array
    {
        return Cache::remember('dashboard.busiest_hours', 30, function () {
            $startDateStr = Carbon::today(config('app.timezone', 'Asia/Makassar'))->subDays(30)->toDateString();
            $hourCountsRaw = DB::table('phone_logs')
                ->select('scanned_hour', DB::raw('COUNT(*) as total'))
                ->where('scanned_date', '>=', $startDateStr)
                ->whereNotNull('scanned_hour')
                ->groupBy('scanned_hour')
                ->pluck('total', 'scanned_hour')
                ->all();

            $labels = $data = [];
            for ($hour = 6; $hour <= 20; $hour++) {
                $labels[] = sprintf('%02d:00', $hour);
                $data[] = (int) ($hourCountsRaw[$hour] ?? 0);
            }

            return ['labels' => $labels, 'data' => $data];
        });
    }
}
