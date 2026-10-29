<?php

namespace App\Http\Controllers;

use App\Exports\EmployeeTemplateExport;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EmployeeController extends Controller
{
    /**
     * Unduh berkas template Excel untuk impor data pegawai.
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        return Excel::download(
            new EmployeeTemplateExport,
            'Template_Import_Pegawai_SPION.xlsx'
        );
    }
}
