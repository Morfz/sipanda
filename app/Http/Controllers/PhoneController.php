<?php

namespace App\Http\Controllers;

use App\Models\Phone;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PhoneController extends Controller
{
    /**
     * Cetak stiker QR tunggal untuk handphone yang telah disetujui.
     */
    public function printSticker(Phone $phone, QrCodeService $qrService): Response|RedirectResponse
    {
        if (!$phone->isApproved()) {
            return back()->with('error', 'Hanya handphone yang telah disetujui (Approved) yang dapat dicetak stiker QR-nya.');
        }

        $pdf = $qrService->generateSingleStickerPdf($phone);

        return $pdf->stream("Stiker_QR_{$phone->employee->nip}_{$phone->id}.pdf");
    }

    /**
     * Cetak massal stiker QR seluruh atau sebagian handphone yang telah disetujui dalam lembar kertas A4.
     */
    public function printMassStickers(Request $request, QrCodeService $qrService): Response|RedirectResponse
    {
        $query = Phone::with('employee')->approved();

        // Opsi filter ID tertentu dari seleksi checkbox pengguna
        if ($ids = $request->get('ids')) {
            $idArray = is_array($ids) ? $ids : explode(',', $ids);
            $query->whereIn('id', array_filter($idArray, 'is_numeric'));
        }

        // Opsi filter unit jika dipassing dari request
        if ($unit = $request->get('unit')) {
            $query->whereHas('employee', fn ($q) => $q->where('unit', $unit));
        }

        $phones = $query->orderBy('employee_id')->get();

        if ($phones->isEmpty()) {
            return back()->with('error', 'Tidak ada data handphone berstatus Disetujui (Approved) yang siap dicetak.');
        }

        $pdf = $qrService->generateMassStickersPdf($phones);

        return $pdf->stream('Stiker_QR_Massal_SIPANDA_A4.pdf');
    }
}
