<?php

namespace App\Services;

use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\PhoneLog;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ReportService
{
    protected string $reportsDir;

    public function __construct()
    {
        $this->reportsDir = storage_path('app/reports');
        if (! File::exists($this->reportsDir)) {
            File::makeDirectory($this->reportsDir, 0755, true);
        }
    }

    public function normalizeFilters(array $filters): array
    {
        $allowedTypes = ['daily', 'weekly', 'monthly', 'employee', 'unit', 'anomaly'];
        $rawType = (string) ($filters['type'] ?? 'daily');
        $type = in_array($rawType, $allowedTypes, true) ? $rawType : 'daily';

        $today = now()->format('Y-m-d');
        $parseYmd = static function (mixed $val): ?string {
            if (! is_string($val) || trim($val) === '') {
                return null;
            }
            $trimmed = trim($val);
            try {
                $dt = Carbon::createFromFormat('Y-m-d', $trimmed);
                return ($dt && $dt->format('Y-m-d') === $trimmed) ? $trimmed : null;
            } catch (\Throwable) {
                return null;
            }
        };

        $dateFrom = $parseYmd($filters['date_from'] ?? null);
        $dateTo = $parseYmd($filters['date_to'] ?? null);

        if ($dateFrom === null) {
            if ($type === 'weekly') {
                $dateFrom = now()->subDays(6)->format('Y-m-d');
                $dateTo = $dateTo ?? $today;
            } elseif ($type === 'monthly') {
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = $dateTo ?? now()->endOfMonth()->format('Y-m-d');
            } else {
                $dateFrom = $today;
            }
        }

        if ($dateTo === null) {
            $dateTo = $dateFrom;
        } elseif ($dateTo < $dateFrom) {
            $dateTo = $dateFrom;
        }

        $empId = isset($filters['employee_id']) && is_numeric($filters['employee_id']) && (int) $filters['employee_id'] > 0
            ? (int) $filters['employee_id']
            : null;
        $unit = isset($filters['unit']) && is_string($filters['unit']) && trim($filters['unit']) !== ''
            ? trim($filters['unit'])
            : null;

        return [
            'type' => $type,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'employee_id' => $empId,
            'unit' => $unit,
        ];
    }

    /**
     * Dapatkan data rekapitulasi laporan berdasarkan filter.
     */
    public function getReportData(array $filters, int $limit = 0): array
    {
        $normalized = $this->normalizeFilters($filters);
        $type = $normalized['type'];
        $dateFrom = $normalized['date_from'];
        $dateTo = $normalized['date_to'];
        $employeeId = $normalized['employee_id'];
        $unit = $normalized['unit'];

        $baseQuery = PhoneLog::query()
            ->where('scanned_date', '>=', $dateFrom)
            ->where('scanned_date', '<=', $dateTo);

        // Filter berdasarkan jenis laporan
        if ($type === 'anomaly') {
            $baseQuery->where(function (Builder $q) {
                $q->where('inspection_result', 'FLAGGED')
                  ->orWhereNotNull('anomaly_type');
            });
        }

        if ($type === 'employee' && ! empty($employeeId)) {
            $baseQuery->whereHas('phone', function (Builder $q) use ($employeeId) {
                $q->where('employee_id', $employeeId);
            });
        }

        if ($type === 'unit' && ! empty($unit)) {
            $baseQuery->whereHas('phone.employee', function (Builder $q) use ($unit) {
                $q->where('unit', $unit);
            });
        }

        // Hitung statistik melalui agregat SQL agar hemat memori
        $agg = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_scans')
            ->selectRaw("SUM(CASE WHEN direction = 'IN' THEN 1 ELSE 0 END) as total_in")
            ->selectRaw("SUM(CASE WHEN direction = 'OUT' THEN 1 ELSE 0 END) as total_out")
            ->selectRaw("SUM(CASE WHEN inspection_result = 'FLAGGED' OR anomaly_type IS NOT NULL THEN 1 ELSE 0 END) as total_anomalies")
            ->selectRaw('COUNT(DISTINCT phone_id) as unique_phones')
            ->first();

        $totalScans = (int) ($agg->total_scans ?? 0);
        $totalIn = (int) ($agg->total_in ?? 0);
        $totalOut = (int) ($agg->total_out ?? 0);
        $totalAnomalies = (int) ($agg->total_anomalies ?? 0);
        $uniquePhones = (int) ($agg->unique_phones ?? 0);

        $logsQuery = (clone $baseQuery)
            ->with(['phone.employee', 'scanner', 'employee'])
            ->orderBy('scanned_at', 'asc');
        if ($limit > 0) {
            $logsQuery->limit($limit);
        }
        $logs = $logsQuery->get();

        // Cari status validasi harian jika laporan harian
        $validationStatus = null;
        if ($type === 'daily' || $dateFrom === $dateTo) {
            $val = DailyValidation::whereDate('date', $dateFrom)->first();
            $validationStatus = $val ? $val->status->label() : 'Belum Divalidasi';
        }

        // Teks periode formal
        $carbonFrom = Carbon::parse($dateFrom);
        $carbonTo = Carbon::parse($dateTo);
        $periodLabel = ($dateFrom === $dateTo)
            ? $carbonFrom->translatedFormat('d F Y')
            : $carbonFrom->translatedFormat('d F Y') . ' s.d. ' . $carbonTo->translatedFormat('d F Y');

        $typeNames = [
            'daily'    => 'Laporan Harian',
            'weekly'   => 'Laporan Mingguan',
            'monthly'  => 'Laporan Bulanan',
            'employee' => 'Laporan Rekapitulasi per Pegawai',
            'unit'     => 'Laporan Rekapitulasi per Unit Kerja',
            'anomaly'  => 'Laporan Khusus Anomali & Pelanggaran',
        ];

        $targetEmployee = ! empty($employeeId) ? Employee::find($employeeId) : null;

        return [
            'type' => $type,
            'type_name' => $typeNames[$type] ?? 'Laporan Pengawasan SIPANDA',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'period_label' => $periodLabel,
            'logs' => $logs,
            'is_truncated' => ($limit > 0 && $totalScans > $limit),
            'stats' => [
                'total_scans' => $totalScans,
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'total_anomalies' => $totalAnomalies,
                'unique_phones' => $uniquePhones,
                'validation_status' => $validationStatus,
            ],
            'institution' => [
                'ministry' => Setting::institutionMinistry(),
                'regional_office' => Setting::institutionRegionalOffice(),
                'name' => Setting::institutionName(),
                'short_name' => Setting::institutionShortName(),
                'address' => Setting::institutionAddress(),
                'city' => Setting::institutionCity(),
                'phone' => Setting::institutionPhone(),
                'email' => Setting::institutionEmail(),
                'website' => Setting::institutionWebsite(),
                'post_name' => Setting::postName(),
                'kalapas_title' => Setting::kalapasTitle(),
                'kalapas_name' => Setting::kalapasName(),
                'kalapas_nip' => Setting::kalapasNip(),
                'kakplp_title' => Setting::kakplpTitle(),
                'kakplp_name' => Setting::kakplpName(),
                'kakplp_nip' => Setting::kakplpNip(),
            ],
            'logo_base64' => $this->getLogoBase64(),
            'filter_employee' => $targetEmployee,
            'filter_unit' => $unit,
            'printed_at' => now()->translatedFormat('d F Y, H:i') . ' ' . Setting::timezoneAbbr(),
            'printed_by' => auth()->user()?->name ?? 'Sistem Otomatis SIPANDA',
        ];
    }

    /**
     * Hasilkan instance dokumen PDF resmi via DomPDF.
     */
    public function generatePdf(array $filters): DomPdfInstance
    {
        $data = $this->getReportData($filters, 2000);

        return Pdf::loadView('pdf.report', $data)
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'defaultFont' => 'sans-serif',
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
            ]);
    }

    /**
     * Simpan laporan harian otomatis pada jam 23:55 WITA ke penyimpanan disk lokal.
     */
    public function saveDailyPdfReport(?string $date = null): string
    {
        $targetDate = $date ?: now()->format('Y-m-d');
        $pdf = $this->generatePdf(['type' => 'daily', 'date_from' => $targetDate, 'date_to' => $targetDate]);

        $filename = "laporan-harian-{$targetDate}.pdf";
        $filePath = $this->reportsDir . DIRECTORY_SEPARATOR . $filename;

        $pdf->save($filePath);

        activity('reports')
            ->withProperties(['file' => $filename, 'date' => $targetDate])
            ->log("Laporan harian otomatis tanggal {$targetDate} berhasil dihasilkan dan diarsipkan.");

        return $filePath;
    }

    /**
     * Dapatkan logo instansi resmi dalam format Base64 Data URI untuk dokumen PDF.
     */
    public function getLogoBase64(): ?string
    {
        $customLogo = Setting::institutionLogo();
        if ($customLogo && Storage::disk('public')->exists($customLogo)) {
            $path = Storage::disk('public')->path($customLogo);
            if (File::exists($path)) {
                $mime = File::mimeType($path) ?: 'image/png';
                return 'data:' . $mime . ';base64,' . base64_encode(File::get($path));
            }
        }

        $logoPath = public_path('images/logo-kemenimipas.png');
        if (File::exists($logoPath)) {
            return 'data:image/png;base64,' . base64_encode(File::get($logoPath));
        }

        return null;
    }
}
