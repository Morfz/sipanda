<?php

use App\Exports\Binders\ExplicitStringValueBinder;
use App\Exports\PhoneLogsExport;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (\App\Enums\UserRole::cases() as $role) {
        Role::firstOrCreate(['name' => $role->value]);
    }
});

test('[T-04] ExplicitStringValueBinder menetapkan tipe string tanpa menghitung formula', function () {
    $binder = new ExplicitStringValueBinder();
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    $formulaPayloads = [
        'A1' => '=1+1',
        'A2' => '@SUM(1,2)',
        'A3' => '-1',
        'A4' => '+1',
        'A5' => '=cmd|\' /C calc\'!A0',
    ];

    foreach ($formulaPayloads as $coordinate => $payload) {
        $cell = $sheet->getCell($coordinate);
        $binder->bindValue($cell, $payload);

        // Tipe sel wajib TYPE_STRING ('s')
        expect($cell->getDataType())->toBe(DataType::TYPE_STRING);

        // Sel BUKAN formula
        expect($cell->isFormula())->toBeFalse();

        // Nilai terhitung tetap literal string, bukan hasil kalkulasi matematika
        expect($cell->getCalculatedValue())->toBe($payload);

        // Nilai sel tidak ditambah tanda kutip tampak di depan string
        expect($cell->getValue())->toBe($payload);
    }
});

test('[T-04] ekspor Excel PhoneLogsExport menyimpan payload formula sebagai string literal dan tidak terhitung', function () {
    $employee = Employee::factory()->create([
        'nip' => '198801012010011009',
        'full_name' => '@SUM(1,2)',
        'unit' => '-1',
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => '+1',
        'model' => 'Galaxy Test',
        'color' => 'Hitam',
        'qr_token' => 'SPION-FORMULA-TEST',
        'status' => \App\Enums\PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    $officer = User::factory()->create(['name' => 'Petugas P2U']);
    $officer->assignRole(\App\Enums\UserRole::PETUGAS_P2U->value);

    PhoneLog::create([
        'phone_id' => $phone->id,
        'employee_id' => $employee->id,
        'scanned_by' => $officer->id,
        'scanned_at' => now(),
        'direction' => \App\Enums\Direction::IN,
        'inspection_result' => \App\Enums\InspectionResult::OK,
        'anomaly_type' => null,
        'raw_token' => 'SPION-FORMULA-TEST',
        'notes' => '=1+1',
    ]);

    // Ekspor ke direktori temporer
    $tempFile = storage_path('app/test_formula_export.xlsx');
    Excel::store(new PhoneLogsExport(), 'test_formula_export.xlsx');

    $realPath = storage_path('app/private/test_formula_export.xlsx');
    if (!file_exists($realPath)) {
        $realPath = storage_path('app/test_formula_export.xlsx');
    }

    expect(file_exists($realPath))->toBeTrue();

    // Buka berkas dengan PhpSpreadsheet untuk verifikasi struktur sel
    $loadedSpreadsheet = IOFactory::load($realPath);
    $activeSheet = $loadedSpreadsheet->getActiveSheet();

    // Cari baris data (baris ke-2)
    $nameVal = $activeSheet->getCell('E2')->getValue();
    $nameType = $activeSheet->getCell('E2')->getDataType();
    $nameCalc = $activeSheet->getCell('E2')->getCalculatedValue();

    expect($nameType)->toBe(DataType::TYPE_STRING);
    expect($nameVal)->toBe('@SUM(1,2)');
    expect($nameCalc)->toBe('@SUM(1,2)');

    $notesVal = $activeSheet->getCell('K2')->getValue();
    $notesType = $activeSheet->getCell('K2')->getDataType();
    $notesCalc = $activeSheet->getCell('K2')->getCalculatedValue();

    expect($notesType)->toBe(DataType::TYPE_STRING);
    expect($notesVal)->toBe('=1+1');
    expect($notesCalc)->toBe('=1+1'); // TIDAK terhitung menjadi 2

    // Bersihkan file tes
    unlink($realPath);
});
