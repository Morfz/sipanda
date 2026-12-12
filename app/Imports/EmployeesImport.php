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
            $nip = trim((string) ($row['nip'] ?? ''));
            $fullName = trim((string) ($row['nama_lengkap'] ?? $row['nama'] ?? ''));
            $position = trim((string) ($row['jabatan'] ?? ''));
            $unit = trim((string) ($row['unit'] ?? $row['seksi'] ?? ''));
            $phoneNumber = trim((string) ($row['nomor_hp'] ?? $row['no_hp'] ?? '')) ?: null;

            if ($nip === '' && $fullName === '' && $position === '' && $unit === '') {
                $currentRowNumber++;
                continue;
            }

            $addError = function (string $reason) use (&$currentRowNumber, $nip, $fullName): void {
                $this->errors[] = [
                    'row' => $currentRowNumber,
                    'nip' => $nip ?: '-',
                    'name' => $fullName ?: '-',
                    'reason' => $reason,
                ];
                $currentRowNumber++;
            };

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
                $addError(implode(' ', $rowValidator->errors()->all()));
                continue;
            }

            if (isset($this->seenNips[$nip])) {
                $addError("NIP duplikat dengan baris {$this->seenNips[$nip]} pada berkas impor.");
                continue;
            }

            if (isset($existingNips[$nip])) {
                $addError('NIP sudah terdaftar di sistem SIPANDA (wajib unik).');
                continue;
            }

            $this->seenNips[$nip] = $currentRowNumber;

            $validEmployees[] = [
                'nip' => $nip,
                'full_name' => $fullName,
                'position' => $position,
                'unit' => $unit,
                'phone_number' => $phoneNumber,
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
