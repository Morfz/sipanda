<?php

namespace Database\Seeders;

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\ValidationStatus;
use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use App\Models\Violation;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class PhoneLogSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $p2uUser = User::role('petugas_p2u')->first() ?: User::first();
        $officerId = $p2uUser ? $p2uUser->id : 1;

        $validatorUser = User::role('validator')->first();
        $validatorId = $validatorUser ? $validatorUser->id : null;

        $approvedPhones = Phone::where('status', \App\Enums\PhoneStatus::APPROVED)->with('employee')->get();
        if ($approvedPhones->isEmpty()) {
            return;
        }

        // Hapus log sebelumnya jika ada (hanya di lingkungan dev/seeder dengan proteksi FK)
        Schema::disableForeignKeyConstraints();
        Violation::truncate();
        PhoneLog::truncate();
        DailyValidation::truncate();
        Schema::enableForeignKeyConstraints();

        $now = Carbon::now();

        // 0. Log 2 Hari Lalu (Telah Divalidasi oleh Kasubsi Keamanan)
        $twoDaysAgo = $now->copy()->subDays(2);
        $valTwoDaysAgo = DailyValidation::create([
            'date' => $twoDaysAgo->toDateString(),
            'validated_by' => $validatorId,
            'status' => ValidationStatus::VALIDATED,
            'notes' => 'Rekapitulasi harian lalu lintas handphone telah diverifikasi lengkap dan tertib.',
            'validated_at' => $twoDaysAgo->copy()->setHour(22)->setMinute(15),
        ]);

        foreach ($approvedPhones->take(4) as $index => $phone) {
            PhoneLog::create([
                'phone_id' => $phone->id,
                'employee_id' => $phone->employee_id,
                'raw_token' => $phone->qr_token,
                'direction' => Direction::IN,
                'scanned_at' => $twoDaysAgo->copy()->setHour(7)->setMinute(20 + ($index * 5)),
                'scanned_by' => $officerId,
                'post' => 'P2U',
                'inspection_result' => InspectionResult::OK,
                'validation_id' => $valTwoDaysAgo->id,
            ]);

            PhoneLog::create([
                'phone_id' => $phone->id,
                'employee_id' => $phone->employee_id,
                'raw_token' => $phone->qr_token,
                'direction' => Direction::OUT,
                'scanned_at' => $twoDaysAgo->copy()->setHour(16)->setMinute(10 + ($index * 5)),
                'scanned_by' => $officerId,
                'post' => 'P2U',
                'inspection_result' => InspectionResult::OK,
                'validation_id' => $valTwoDaysAgo->id,
            ]);
        }

        // 1. Log Kemarin (Normal IN & OUT) - Status Pending
        $yesterday = $now->copy()->subDay();
        DailyValidation::create([
            'date' => $yesterday->toDateString(),
            'status' => ValidationStatus::PENDING,
        ]);
        foreach ($approvedPhones->take(6) as $index => $phone) {
            // Check-in pagi
            $inTime = $yesterday->copy()->setHour(7)->setMinute(15 + ($index * 8))->setSecond(rand(10, 50));
            PhoneLog::create([
                'phone_id' => $phone->id,
                'employee_id' => $phone->employee_id,
                'raw_token' => $phone->qr_token,
                'direction' => Direction::IN,
                'scanned_at' => $inTime,
                'scanned_by' => $officerId,
                'post' => 'P2U',
                'inspection_result' => InspectionResult::OK,
                'notes' => null,
                'anomaly_type' => null,
            ]);

            // Check-out sore
            $outTime = $yesterday->copy()->setHour(16)->setMinute(5 + ($index * 7))->setSecond(rand(10, 50));
            PhoneLog::create([
                'phone_id' => $phone->id,
                'employee_id' => $phone->employee_id,
                'raw_token' => $phone->qr_token,
                'direction' => Direction::OUT,
                'scanned_at' => $outTime,
                'scanned_by' => $officerId,
                'post' => 'P2U',
                'inspection_result' => InspectionResult::OK,
                'notes' => null,
                'anomaly_type' => null,
            ]);
        }

        // 2. Anomali STILL_INSIDE kemarin untuk 1 HP
        $stillInsidePhone = $approvedPhones->skip(6)->first();
        if ($stillInsidePhone) {
            $inTime = $yesterday->copy()->setHour(8)->setMinute(30)->setSecond(15);
            $logIn = PhoneLog::create([
                'phone_id' => $stillInsidePhone->id,
                'employee_id' => $stillInsidePhone->employee_id,
                'raw_token' => $stillInsidePhone->qr_token,
                'direction' => Direction::IN,
                'scanned_at' => $inTime,
                'scanned_by' => $officerId,
                'post' => 'P2U',
                'inspection_result' => InspectionResult::OK,
                'notes' => 'Masuk tugas piket pengamanan malam',
                'anomaly_type' => null,
            ]);

            // Catatan anomali saat sweep pukul 21:00
            $anomalyLog = PhoneLog::create([
                'phone_id' => $stillInsidePhone->id,
                'employee_id' => $stillInsidePhone->employee_id,
                'raw_token' => $stillInsidePhone->qr_token,
                'direction' => Direction::IN,
                'scanned_at' => $yesterday->copy()->setHour(21)->setMinute(0)->setSecond(0),
                'scanned_by' => $officerId,
                'post' => 'P2U',
                'inspection_result' => InspectionResult::FLAGGED,
                'notes' => 'Deteksi otomatis akhir hari: HP masih tercatat di dalam area pengamanan',
                'anomaly_type' => AnomalyType::STILL_INSIDE,
            ]);

            Violation::create([
                'phone_log_id' => $anomalyLog->id,
                'employee_id' => $stillInsidePhone->employee_id,
                'type' => 'STILL_INSIDE',
                'description' => 'HP belum dilakukan pemindaian keluar hingga batas akhir jam operasional 21:00.',
                'status' => 'open',
            ]);
        }

        // 3. Log Hari Ini: Masuk Normal pagi
        foreach ($approvedPhones->take(8) as $index => $phone) {
            $inTime = $now->copy()->setHour(7)->setMinute(10 + ($index * 5))->setSecond(rand(10, 50));
            PhoneLog::create([
                'phone_id' => $phone->id,
                'employee_id' => $phone->employee_id,
                'raw_token' => $phone->qr_token,
                'direction' => Direction::IN,
                'scanned_at' => $inTime,
                'scanned_by' => $officerId,
                'post' => 'P2U',
                'inspection_result' => InspectionResult::OK,
                'notes' => null,
                'anomaly_type' => null,
            ]);
            $phone->update(['current_location' => 'inside']);
        }

        // 4. Log Hari Ini: Beberapa Keluar Siang
        foreach ($approvedPhones->take(3) as $index => $phone) {
            $outTime = $now->copy()->setHour(12)->setMinute(5 + ($index * 10))->setSecond(rand(10, 50));
            PhoneLog::create([
                'phone_id' => $phone->id,
                'employee_id' => $phone->employee_id,
                'raw_token' => $phone->qr_token,
                'direction' => Direction::OUT,
                'scanned_at' => $outTime,
                'scanned_by' => $officerId,
                'post' => 'P2U',
                'inspection_result' => InspectionResult::OK,
                'notes' => 'Izin dinas luar siang',
                'anomaly_type' => null,
            ]);
            $phone->update(['current_location' => 'outside']);
        }

        // 5. Anomali UNKNOWN_QR hari ini
        PhoneLog::create([
            'phone_id' => null,
            'employee_id' => null,
            'raw_token' => 'SPION-P2U-UNKNOWN-999888',
            'direction' => Direction::IN,
            'scanned_at' => $now->copy()->subMinutes(90),
            'scanned_by' => $officerId,
            'post' => 'P2U',
            'inspection_result' => InspectionResult::FLAGGED,
            'notes' => 'QR tidak terdaftar dalam database sistem SPION.',
            'anomaly_type' => AnomalyType::UNKNOWN_QR,
        ]);

        // 6. Anomali DOUBLE_SCAN hari ini
        $doubleScanPhone = $approvedPhones->first();
        if ($doubleScanPhone) {
            PhoneLog::create([
                'phone_id' => $doubleScanPhone->id,
                'employee_id' => $doubleScanPhone->employee_id,
                'raw_token' => $doubleScanPhone->qr_token,
                'direction' => Direction::IN,
                'scanned_at' => $now->copy()->subMinutes(40),
                'scanned_by' => $officerId,
                'post' => 'P2U',
                'inspection_result' => InspectionResult::FLAGGED,
                'notes' => 'Pemindaian ganda terdeteksi dalam rentang waktu < 10 detik.',
                'anomaly_type' => AnomalyType::DOUBLE_SCAN,
            ]);
        }

        // 7. Anomali MANUAL_FLAG hari ini oleh Petugas P2U
        $flaggedPhone = $approvedPhones->skip(4)->first();
        if ($flaggedPhone) {
            $flaggedLog = PhoneLog::create([
                'phone_id' => $flaggedPhone->id,
                'employee_id' => $flaggedPhone->employee_id,
                'raw_token' => $flaggedPhone->qr_token,
                'direction' => Direction::IN,
                'scanned_at' => $now->copy()->subMinutes(20),
                'scanned_by' => $officerId,
                'post' => 'P2U',
                'inspection_result' => InspectionResult::FLAGGED,
                'notes' => 'Stiker QR tergores dan warna fisik tidak sesuai data pendaftaran (stiker hitam, fisik merah).',
                'anomaly_type' => AnomalyType::MANUAL_FLAG,
            ]);

            Violation::create([
                'phone_log_id' => $flaggedLog->id,
                'employee_id' => $flaggedPhone->employee_id,
                'type' => 'MANUAL_FLAG',
                'description' => 'Fisik handphone tidak cocok dengan spesifikasi terdaftar di SPION.',
                'status' => 'open',
            ]);
        }
    }
}
