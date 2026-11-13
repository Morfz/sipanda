<?php

namespace App\Imports;

use App\Models\Employee;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class EmployeesImport implements ToCollection, WithHeadingRow
{
    /**
     * Jumlah baris yang berhasil diimpor.
     *
     * @var int
     */
    protected int $successCount = 0;

    /**
     * Daftar baris yang gagal beserta alasannya.
     *
     * @var array<int, array{row: int, nip: string, name: string, reason: string}>
     */
    protected array $errors = [];

    /**
     * Koleksi NIP yang sudah diproses dalam batch impor ini (untuk mendeteksi duplikat internal).
     *
     * @var array<string, int>
     */
    protected array $seenNips = [];

    /**
     * Proses impor koleksi data.
     *
     * @param Collection $rows
     */
    public function collection(Collection $rows): void
    {
        // Ambil daftar seluruh NIP yang sudah ada di database untuk lookup cepat O(1)
        $existingNips = Employee::withTrashed()->pluck('nip')->flip()->toArray();

        $validEmployees = [];
        $currentRowNumber = 2; // Baris 1 adalah header

        foreach ($rows as $row) {
            // Normalisasi data baris dari berbagai variasi nama header Excel/CSV
            $nip = isset($row['nip']) ? trim((string) $row['nip']) : '';
            $fullName = isset($row['nama_lengkap']) 
                ? trim((string) $row['nama_lengkap']) 
                : (isset($row['nama']) ? trim((string) $row['nama']) : '');
            $position = isset($row['jabatan']) ? trim((string) $row['jabatan']) : '';
            $unit = isset($row['unit']) 
                ? trim((string) $row['unit']) 
                : (isset($row['seksi']) ? trim((string) $row['seksi']) : '');
            $phoneNumber = isset($row['nomor_hp']) 
                ? trim((string) $row['nomor_hp']) 
                : (isset($row['no_hp']) ? trim((string) $row['no_hp']) : null);

            // Lewati baris yang benar-benar kosong
            if ($nip === '' && $fullName === '' && $position === '' && $unit === '') {
                $currentRowNumber++;
                continue;
            }

            // Validasi data baris
            $rowValidator = Validator::make([
                'nip' => $nip,
                'full_name' => $fullName,
                'position' => $position,
                'unit' => $unit,
            ], [
                'nip' => ['required', 'string', 'min:8', 'max:30'],
                'full_name' => ['required', 'string', 'min:2', 'max:100'],
                'position' => ['required', 'string', 'max:100'],
                'unit' => ['required', 'string', 'max:100'],
            ], [
                'nip.required' => 'NIP wajib diisi.',
                'nip.min' => 'NIP minimal 8 karakter.',
                'nip.max' => 'NIP maksimal 30 karakter.',
                'full_name.required' => 'Nama lengkap wajib diisi.',
                'full_name.min' => 'Nama minimal 2 karakter.',
                'position.required' => 'Jabatan wajib diisi.',
                'unit.required' => 'Unit / Seksi wajib diisi.',
            ]);

            if ($rowValidator->fails()) {
                $this->errors[] = [
                    'row' => $currentRowNumber,
                    'nip' => $nip ?: '-',
                    'name' => $fullName ?: '-',
                    'reason' => implode(' ', $rowValidator->errors()->all()),
                ];
                $currentRowNumber++;
                continue;
            }

            // Cek duplikasi NIP internal dalam berkas Excel
            if (isset($this->seenNips[$nip])) {
                $this->errors[] = [
                    'row' => $currentRowNumber,
                    'nip' => $nip,
                    'name' => $fullName,
                    'reason' => "NIP duplikat dengan baris {$this->seenNips[$nip]} pada berkas impor.",
                ];
                $currentRowNumber++;
                continue;
            }

            // Cek duplikasi NIP terhadap database
            if (isset($existingNips[$nip])) {
                $this->errors[] = [
                    'row' => $currentRowNumber,
                    'nip' => $nip,
                    'name' => $fullName,
                    'reason' => 'NIP sudah terdaftar di sistem SIPANDA (wajib unik).',
                ];
                $currentRowNumber++;
                continue;
            }

            $this->seenNips[$nip] = $currentRowNumber;
            $existingNips[$nip] = true;

            $validEmployees[] = [
                'nip' => $nip,
                'full_name' => $fullName,
                'position' => $position,
                'unit' => $unit,
                'phone_number' => $phoneNumber ?: null,
                'photo_path' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $currentRowNumber++;
        }

        // Simpan baris yang valid secara massal dalam transaksi database
        if (!empty($validEmployees)) {
            DB::transaction(function () use ($validEmployees) {
                foreach (array_chunk($validEmployees, 100) as $chunk) {
                    Employee::insert($chunk);
                }
            });

            $this->successCount = count($validEmployees);

            // Catat log aktivitas impor massal
            activity('employees')
                ->causedBy(auth()->user())
                ->withProperties([
                    'total_sukses' => $this->successCount,
                    'total_gagal' => count($this->errors),
                ])
                ->log("Mengimpor massal data pegawai: {$this->successCount} berhasil, " . count($this->errors) . " gagal");
        }
    }

    /**
     * Dapatkan jumlah baris yang berhasil diimpor.
     */
    public function getSuccessCount(): int
    {
        return $this->successCount;
    }

    /**
     * Dapatkan daftar rincian baris yang gagal diimpor.
     *
     * @return array<int, array{row: int, nip: string, name: string, reason: string}>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
