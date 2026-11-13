<?php

namespace App\Services;

use App\Models\Phone;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Illuminate\Support\Collection;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeService
{
    /**
     * Hasilkan gambar QR Code dalam format SVG mentah.
     */
    public function generateSvg(string $token, int $size = 150): string
    {
        return QrCode::size($size)
            ->errorCorrection('H')
            ->generate($token);
    }

    /**
     * Hasilkan URI gambar QR Code base64 data-URI untuk disisipkan langsung ke tag <img>.
     */
    public function generateSvgDataUri(string $token, int $size = 150): string
    {
        $svg = $this->generateSvg($token, $size);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Hasilkan PDF dokumen stiker tunggal (ukuran label stiker saku 64mm x 38mm).
     */
    public function generateSingleStickerPdf(Phone $phone): DomPdfInstance
    {
        $qrDataUri = $this->generateSvgDataUri($phone->qr_token, 150);

        // 64mm x 38mm dalam poin printer (1 mm = 2.83465 pt)
        // 64 * 2.83465 = 181.42 pt; 38 * 2.83465 = 107.72 pt
        $customPaper = [0, 0, 181.42, 107.72];

        return Pdf::loadView('pdf.sticker-single', [
            'phone' => $phone,
            'qrDataUri' => $qrDataUri,
        ])->setPaper($customPaper, 'landscape');
    }

    /**
     * Hasilkan PDF dokumen cetak massal beberapa stiker sekaligus pada kertas A4 (grid 3 x 7).
     *
     * @param Collection<int, Phone> $phones
     */
    public function generateMassStickersPdf(Collection $phones): DomPdfInstance
    {
        $stickersData = $phones->map(function (Phone $phone) {
            return [
                'phone' => $phone,
                'qrDataUri' => $this->generateSvgDataUri($phone->qr_token, 140),
            ];
        });

        return Pdf::loadView('pdf.stickers-mass', [
            'stickers' => $stickersData,
        ])->setPaper('a4', 'portrait');
    }
}
