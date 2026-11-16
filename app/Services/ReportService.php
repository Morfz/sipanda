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

    /**
     * Dapatkan data rekapitulasi laporan berdasarkan filter.
     */
    public function getReportData(array $filters): array
    {
        $type = $filters['type'] ?? 'daily';
        $today = now()->format('Y-m-d');
        $dateFrom = $filters['date_from'] ?? $today;
        $dateTo = $filters['date_to'] ?? $dateFrom;
        $employeeId = $filters['employee_id'] ?? null;
        $unit = $filters['unit'] ?? null;

        // Sesuaikan tanggal otomatis berdasarkan jenis laporan jika tidak dispesifikasi khusus
        if ($type === 'weekly' && empty($filters['date_from'])) {
            $dateFrom = now()->subDays(6)->format('Y-m-d');
            $dateTo = $today;
        } elseif ($type === 'monthly' && empty($filters['date_from'])) {
            $dateFrom = now()->startOfMonth()->format('Y-m-d');
            $dateTo = now()->endOfMonth()->format('Y-m-d');
        }

        $query = PhoneLog::with(['phone.employee', 'scanner', 'employee'])
            ->whereDate('scanned_at', '>=', $dateFrom)
            ->whereDate('scanned_at', '<=', $dateTo);

        // Filter berdasarkan jenis laporan
        if ($type === 'anomaly') {
            $query->where(function (Builder $q) {
                $q->where('inspection_result', 'FLAGGED')
                  ->orWhereNotNull('anomaly_type');
            });
        }

        if ($type === 'employee' && ! empty($employeeId)) {
            $query->whereHas('phone', function (Builder $q) use ($employeeId) {
                $q->where('employee_id', $employeeId);
            });
        }

        if ($type === 'unit' && ! empty($unit)) {
            $query->whereHas('phone.employee', function (Builder $q) use ($unit) {
                $q->where('unit', $unit);
            });
        }

        $logs = $query->orderBy('scanned_at', 'asc')->get();

        // Hitung statistik
        $totalScans = $logs->count();
        $totalIn = $logs->where('direction.value', 'IN')->count();
        $totalOut = $logs->where('direction.value', 'OUT')->count();
        $totalAnomalies = $logs->filter(fn ($l) => $l->inspection_result?->value === 'FLAGGED' || ! empty($l->anomaly_type))->count();
        $uniquePhones = $logs->pluck('phone_id')->unique()->filter()->count();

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
        $data = $this->getReportData($filters);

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
