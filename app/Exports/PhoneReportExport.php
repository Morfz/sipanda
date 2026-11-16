<?php

namespace App\Exports;

use App\Exports\Binders\ExplicitStringValueBinder;
use App\Models\PhoneLog;
use App\Services\ReportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PhoneReportExport extends ExplicitStringValueBinder implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle, WithCustomStartCell, WithEvents, WithCustomValueBinder
{
    protected array $filters;
    protected array $reportData;
    protected int $rowIndex = 0;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
        $reportService = app(ReportService::class);
        $this->reportData = $reportService->getReportData($filters);
    }

    public function collection(): Collection
    {
        return $this->reportData['logs'];
    }

    public function startCell(): string
    {
        return 'A6';
    }

    public function headings(): array
    {
        return [
            'No',
            'Waktu Pemindaian (' . \App\Models\Setting::timezoneAbbr() . ')',
            'Nama Lengkap Pegawai',
            'NIP Pegawai',
            'Unit Kerja',
            'Merek & Model HP',
            'Arah',
            'Pemeriksaan Fisik',
            'Jenis Anomali',
            'Catatan Pemeriksaan',
            'Petugas Pos P2U',
        ];
    }

    /**
     * @param PhoneLog $log
     */
    public function map($log): array
    {
        $this->rowIndex++;

        return [
            $this->rowIndex,
            $log->scanned_at ? $log->scanned_at->format('d/m/Y H:i:s') : '-',
            $log->phone?->employee?->name ?? 'Tidak Terdaftar',
            $log->phone?->employee?->nip ?? '-',
            $log->phone?->employee?->unit ?? '-',
            $log->phone?->brand_model ?? '-',
            $log->direction?->value === 'IN' ? 'MASUK' : 'KELUAR',
            $log->inspection_result?->value === 'FLAGGED' ? 'FLAGGED' : 'OK',
            $log->anomaly_type ? $log->anomaly_type->label() : '-',
            $log->notes ?? '-',
            $log->scanner ? ($log->scanner->trashed() ? $log->scanner->name . ' (diarsipkan)' : $log->scanner->name) : 'Petugas P2U',
        ];
    }

    public function title(): string
    {
        return substr($this->reportData['type_name'], 0, 31);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            6 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 10],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF0F172A'], // Dark slate
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $inst = $this->reportData['institution'];

                // Judul dan Header Dokumen
                $sheet->setCellValue('A1', strtoupper($inst['name']));
                $sheet->setCellValue('A2', 'LAPORAN PENGAWASAN KELUAR-MASUK HANDPHONE PEGAWAI (SIPANDA)');
                $sheet->setCellValue('A3', "Jenis: {$this->reportData['type_name']} | Periode: {$this->reportData['period_label']} | Pos: {$inst['post_name']}");
                $sheet->setCellValue('A4', "Dicetak: {$this->reportData['printed_at']} | Oleh: {$this->reportData['printed_by']}");

                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A3')->getFont()->setSize(10)->setItalic(true);
                $sheet->getStyle('A4')->getFont()->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF64748B'));

                // Ringkasan Statistik pada baris setelah data
                $lastRow = 6 + count($this->reportData['logs']);
                $statsRow = $lastRow + 2;

                $sheet->setCellValue("B{$statsRow}", 'RINGKASAN EKSEKUTIF:');
                $sheet->setCellValue("C{$statsRow}", "Total Scan: {$this->reportData['stats']['total_scans']}");
                $sheet->setCellValue("D{$statsRow}", "Total Masuk: {$this->reportData['stats']['total_in']}");
                $sheet->setCellValue("E{$statsRow}", "Total Keluar: {$this->reportData['stats']['total_out']}");
                $sheet->setCellValue("F{$statsRow}", "Total Anomali: {$this->reportData['stats']['total_anomalies']}");
                $sheet->setCellValue("G{$statsRow}", "HP Unik: {$this->reportData['stats']['unique_phones']}");

                $sheet->getStyle("B{$statsRow}:G{$statsRow}")->getFont()->setBold(true);

                // Blok Tanda Tangan
                $signRow = $statsRow + 3;
                $sheet->setCellValue("C{$signRow}", "Mengetahui / Memeriksa,");
                $city = $inst['city'] ?? 'Banjarmasin';
                $sheet->setCellValue("G{$signRow}", "{$city}, " . now()->translatedFormat('d F Y'));
                
                $sheet->setCellValue("C" . ($signRow + 1), $inst['kakplp_title'] ?? "Kepala Kesatuan Pengamanan Lapas (Ka.KPLP)");
                $sheet->setCellValue("G" . ($signRow + 1), $inst['kalapas_title'] ?? "Kepala Lembaga Pemasyarakatan");

                $sheet->setCellValue("C" . ($signRow + 5), $inst['kakplp_name']);
                $sheet->setCellValue("C" . ($signRow + 6), "NIP. " . $inst['kakplp_nip']);

                $sheet->setCellValue("G" . ($signRow + 5), $inst['kalapas_name']);
                $sheet->setCellValue("G" . ($signRow + 6), "NIP. " . $inst['kalapas_nip']);

                $sheet->getStyle("C" . ($signRow + 5) . ":G" . ($signRow + 5))->getFont()->setBold(true)->setUnderline(true);
            },
        ];
    }
}
