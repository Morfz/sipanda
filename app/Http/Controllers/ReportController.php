<?php

namespace App\Http\Controllers;

use App\Exports\PhoneReportExport;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    /**
     * Unduh laporan resmi dalam format PDF via DomPDF.
     */
    public function exportPdf(Request $request, ReportService $reportService): Response
    {
        $filters = $request->only(['type', 'date_from', 'date_to', 'employee_id', 'unit']);
        $type = $filters['type'] ?? 'daily';
        $dateFrom = $filters['date_from'] ?? now()->format('Y-m-d');

        $pdf = $reportService->generatePdf($filters);
        $filename = "laporan-sipanda-{$type}-{$dateFrom}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Unduh laporan resmi dalam format Excel (.xlsx) via Maatwebsite Excel.
     */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['type', 'date_from', 'date_to', 'employee_id', 'unit']);
        $type = $filters['type'] ?? 'daily';
        $dateFrom = $filters['date_from'] ?? now()->format('Y-m-d');

        $filename = "laporan-sipanda-{$type}-{$dateFrom}.xlsx";

        return Excel::download(new PhoneReportExport($filters), $filename);
    }
}
