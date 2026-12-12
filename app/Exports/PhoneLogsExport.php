<?php

namespace App\Exports;

use App\Exports\Binders\ExplicitStringValueBinder;
use App\Models\PhoneLog;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PhoneLogsExport extends ExplicitStringValueBinder implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithCustomValueBinder
{
    protected int $rowNumber = 0;

    public function __construct(
        protected ?string $startDate = null,
        protected ?string $endDate = null,
        protected ?string $search = null,
        protected ?string $direction = null,
        protected ?string $anomaly = null,
        protected ?string $unit = null,
        protected ?int $officerId = null
    ) {}

    public function query(): Builder
    {
        $query = PhoneLog::query()
            ->with(['employee', 'phone', 'scanner', 'validation'])
            ->dateRange($this->startDate, $this->endDate)
            ->direction($this->direction)
            ->anomaly($this->anomaly)
            ->search($this->search);

        if (!empty($this->unit)) {
            $query->whereHas('employee', function (Builder $q) {
                $q->where('unit', $this->unit);
            });
        }

        if (!empty($this->officerId)) {
            $query->where('scanned_by', $this->officerId);
        }

        return $query->latest('scanned_at');
    }

    public function headings(): array
    {
        return [
            'No.',
            'Waktu Scan',
            'Arah',
            'NIP',
            'Nama Pegawai',
            'Unit Kerja',
            'Perangkat (Merek/Model)',
            'Nomor IMEI',
            'Hasil Pemeriksaan',
            'Tipe Anomali',
            'Catatan',
            'Petugas P2U',
            'Status Validasi',
        ];
    }

    /**
     * @param PhoneLog $row
     */
    public function map($row): array
    {
        $this->rowNumber++;

        $directionLabel = $row->direction ? $row->direction->label() : '-';
        $inspectionLabel = $row->inspection_result ? $row->inspection_result->label() : '-';
        $anomalyLabel = $row->anomaly_type ? $row->anomaly_type->label() : 'Normal (Nihil)';
        $validationStatus = $row->validation ? ($row->validation->status->value ?? 'Tervalidasi') : 'Belum Divalidasi';

        return [
            $this->rowNumber,
            $row->scanned_at ? $row->scanned_at->translatedFormat('d F Y H:i:s') : '-',
            $directionLabel,
            $row->employee?->nip ?? '-',
            $row->employee?->full_name ?? ($row->raw_token ? 'QR: '.$row->raw_token : '-'),
            $row->employee?->unit ?? '-',
            $row->phone ? ($row->phone->brand . ' ' . $row->phone->model) : '-',
            $row->phone?->imei ?? '-',
            $inspectionLabel,
            $anomalyLabel,
            $row->notes ?? '-',
            $row->scanner?->display_name ?? '-',
            $validationStatus,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['argb' => 'FFFFFFFF'],
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF1E293B'], // Slate-800
                ],
            ],
        ];
    }
}
