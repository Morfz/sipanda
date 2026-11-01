<?php

namespace App\Exports;

use App\Exports\Binders\ExplicitStringValueBinder;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EmployeeTemplateExport extends ExplicitStringValueBinder implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithCustomValueBinder
{
    /**
     * Header kolom template Excel.
     */
    public function headings(): array
    {
        return [
            'NIP',
            'Nama Lengkap',
            'Jabatan',
            'Unit',
            'Nomor HP',
        ];
    }

    /**
     * Contoh data rujukan pengisian.
     */
    public function array(): array
    {
        return [
            [
                '198501152010011002',
                'Budi Santoso, S.H.',
                'Petugas P2U',
                'KPLP',
                '081234567890',
            ],
            [
                '199008202015021003',
                'Dewi Sartika, A.Md.P.',
                'Kasubsi Portatib',
                'Kamtib',
                '081398765432',
            ],
            [
                '199203102019011001',
                'Rian Hidayat',
                'Staf Registrasi',
                'Binadik',
                '085612345678',
            ],
        ];
    }

    /**
     * Gaya styling tabel.
     */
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
                    'startColor' => ['argb' => 'FF4F46E5'], // Indigo-600
                ],
            ],
        ];
    }
}
