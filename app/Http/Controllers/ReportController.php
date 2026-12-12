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
        [$filters, $suffix] = $this->extractFilters($request);

        return $reportService->generatePdf($filters)->download("laporan-sipanda-{$suffix}.pdf");
    }

    /**
     * Unduh laporan resmi dalam format Excel (.xlsx) via Maatwebsite Excel.
     */
    public function exportExcel(Request $request, ReportService $reportService): BinaryFileResponse
    {
        [$filters, $suffix] = $this->extractFilters($request, $reportService);

        return Excel::download(new PhoneReportExport($filters), "laporan-sipanda-{$suffix}.xlsx");
    }

    private function extractFilters(Request $request, ?ReportService $reportService = null): array
    {
        $service = $reportService ?? app(ReportService::class);
        $filters = $service->normalizeFilters($request->only(['type', 'date_from', 'date_to', 'employee_id', 'unit']));

        return [$filters, "{$filters['type']}-{$filters['date_from']}"];
    }
}
