<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Exports\EmployeeTemplateExport;
use App\Models\Employee;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    /**
     * Sajikan foto pegawai dari penyimpanan disk private secara terotorisasi (Storage::response).
     * Sesuai prinsip UU PDP No. 27/2022: foto adalah data pribadi pegawai dan hanya disajikan
     * kepada role berwenang di sistem SIPANDA (super_admin, admin_spion, petugas_p2u, validator, pimpinan).
     */
    public function showPhoto(Employee $employee): StreamedResponse
    {
        if (! auth()->check() || auth()->user()->hasRole(UserRole::PEGAWAI->value)) {
            abort(403, 'Akses foto pegawai tidak diizinkan.');
        }

        if (! $employee->photo_path) {
            abort(404, 'Foto pegawai tidak ditemukan.');
        }

        if (Storage::disk('private')->exists($employee->photo_path)) {
            return Storage::disk('private')->response($employee->photo_path);
        }

        // Fallback kompatibilitas: cek disk public jika berkas lama belum dimigrasikan
        if (Storage::disk('public')->exists($employee->photo_path)) {
            return Storage::disk('public')->response($employee->photo_path);
        }

        abort(404, 'Berkas foto tidak ditemukan di penyimpanan server.');
    }

    /**
     * Unduh berkas template Excel untuk impor data pegawai.
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        return Excel::download(
            new EmployeeTemplateExport,
            'Template_Import_Pegawai_SIPANDA.xlsx'
        );
    }
}
