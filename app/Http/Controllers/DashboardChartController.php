<?php

namespace App\Http\Controllers;

use App\Enums\Direction;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardChartController extends Controller
{
    /**
     * Sajikan data analitik grafik dashboard SIPANDA dalam format JSON.
     * Menggunakan agregasi SQL teroptimasi dengan cache 30 detik.
     */
    public function data(Request $request): JsonResponse
    {
        // Otorisasi peran: seluruh role yang berhak membuka dashboard dapat membaca data ini
        if ($request->user() && $request->user()->hasRole(UserRole::PEGAWAI->value)) {
            abort(403, 'Peran Anda tidak diizinkan mengakses data grafik dashboard.');
        }

        $data = Cache::remember('dashboard.charts_data', 30, function () {
            $tz = config('app.timezone', 'Asia/Makassar');
            $startDate = Carbon::today($tz)->subDays(29)->toDateString();
            $endDate = Carbon::today($tz)->toDateString();

            // 1. Tren Harian 30 Hari Terakhir (Masuk & Keluar)
            $trendCounts = DB::table('phone_logs')
                ->select('scanned_date', 'direction', DB::raw('COUNT(*) as total'))
                ->whereBetween('scanned_date', [$startDate, $endDate])
                ->whereIn('direction', [Direction::IN->value, Direction::OUT->value])
                ->groupBy('scanned_date', 'direction')
                ->get();

            $inMap = [];
            $outMap = [];
            foreach ($trendCounts as $row) {
                if ($row->direction === Direction::IN->value) {
                    $inMap[$row->scanned_date] = (int) $row->total;
                } elseif ($row->direction === Direction::OUT->value) {
                    $outMap[$row->scanned_date] = (int) $row->total;
                }
            }

            $trendLabels = [];
            $masuk = [];
            $keluar = [];
            $indonesianMonths = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
                7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
            ];

            for ($i = 29; $i >= 0; $i--) {
                $date = Carbon::today($tz)->subDays($i);
                $key = $date->toDateString();
                $trendLabels[] = $date->format('d') . ' ' . ($indonesianMonths[(int)$date->format('n')] ?? '');
                $masuk[] = $inMap[$key] ?? 0;
                $keluar[] = $outMap[$key] ?? 0;
            }

            // 2. Distribusi Handphone per Unit Kerja Pegawai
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

            // 3. Distribusi Jam Tersibuk di Pos P2U (06:00 - 20:00, 30 hari terakhir)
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

            $hourLabels = [];
            $hourValues = [];
            for ($hour = 6; $hour <= 20; $hour++) {
                $hourLabels[] = sprintf('%02d:00', $hour);
                $hourValues[] = $hourCounts[$hour];
            }

            return [
                'trend' => [
                    'labels' => $trendLabels,
                    'masuk' => $masuk,
                    'keluar' => $keluar,
                ],
                'units' => [
                    'labels' => array_keys($unitCounts),
                    'values' => array_values($unitCounts),
                ],
                'hours' => [
                    'labels' => $hourLabels,
                    'values' => $hourValues,
                ],
                'generated_at' => Carbon::now($tz)->toIso8601String(),
            ];
        });

        return response()->json($data);
    }
}
