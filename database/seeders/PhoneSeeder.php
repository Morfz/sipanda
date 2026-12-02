<?php

namespace Database\Seeders;

use App\Enums\PhoneStatus;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\User;
use Illuminate\Database\Seeder;

class PhoneSeeder extends Seeder
{
    /**
     * Jalankan seeder handphone pegawai dummy Lapas Kelas II Banjarmasin.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $employees = Employee::orderBy('id')->get();
        if ($employees->isEmpty()) {
            return;
        }

        $adminUser = User::where('email', 'admin@spion.local')->first() ?: User::first();
        $adminId = $adminUser ? $adminUser->id : 1;

        $samplePhones = [
            // KPLP
            [
                'brand' => 'Samsung',
                'model' => 'Galaxy S23',
                'color' => 'Phantom Black',
                'imei' => '354890112345678',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Xiaomi',
                'model' => 'Redmi Note 12 Pro',
                'color' => 'Midnight Blue',
                'imei' => '867123049876543',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Apple',
                'model' => 'iPhone 13',
                'color' => 'Midnight',
                'imei' => '358901234567890',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Oppo',
                'model' => 'Reno 8T',
                'color' => 'Sunrise Gold',
                'imei' => '861234567890123',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Vivo',
                'model' => 'V27 5G',
                'color' => 'Noble Black',
                'imei' => '865432109876543',
                'status' => PhoneStatus::PENDING, // Menunggu persetujuan
            ],
            [
                'brand' => 'Infinix',
                'model' => 'Zero 30',
                'color' => 'Golden Hour',
                'imei' => '869876543210123',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Realme',
                'model' => '11 Pro+',
                'color' => 'Sunrise Beige',
                'imei' => '862345678901234',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Samsung',
                'model' => 'Galaxy A54 5G',
                'color' => 'Awesome Graphite',
                'imei' => '357890123456789',
                'status' => PhoneStatus::APPROVED,
            ],

            // Kamtib
            [
                'brand' => 'Apple',
                'model' => 'iPhone 14',
                'color' => 'Starlight',
                'imei' => '359012345678901',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Samsung',
                'model' => 'Galaxy A34',
                'color' => 'Awesome Violet',
                'imei' => '356789012345678',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Xiaomi',
                'model' => 'POCO F5',
                'color' => 'Carbon Black',
                'imei' => '864567890123456',
                'status' => PhoneStatus::REVOKED, // Izin dicabut
            ],
            [
                'brand' => 'Oppo',
                'model' => 'A78 5G',
                'color' => 'Glowing Black',
                'imei' => '863456789012345',
                'status' => PhoneStatus::PENDING, // Menunggu persetujuan
            ],

            // Binadik
            [
                'brand' => 'Samsung',
                'model' => 'Galaxy S22 Ultra',
                'color' => 'Burgundy',
                'imei' => '355678901234567',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Apple',
                'model' => 'iPhone 12',
                'color' => 'Blue',
                'imei' => '354321098765432',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Vivo',
                'model' => 'Y36',
                'color' => 'Meteor Black',
                'imei' => '868901234567890',
                'status' => PhoneStatus::REJECTED, // Ditolak
            ],

            // Giatja & TU
            [
                'brand' => 'Samsung',
                'model' => 'Galaxy M14 5G',
                'color' => 'Dark Blue',
                'imei' => '353456789012345',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Xiaomi',
                'model' => 'Redmi 12',
                'color' => 'Polar Silver',
                'imei' => '861122334455667',
                'status' => PhoneStatus::APPROVED,
            ],
            [
                'brand' => 'Apple',
                'model' => 'iPhone 11',
                'color' => 'White',
                'imei' => '352233445566778',
                'status' => PhoneStatus::APPROVED,
            ],
        ];

        foreach ($samplePhones as $index => $phoneData) {
            $employee = $employees[$index % $employees->count()];

            // Cek jika sudah ada
            $existing = Phone::where('employee_id', $employee->id)
                ->where('brand', $phoneData['brand'])
                ->where('model', $phoneData['model'])
                ->first();

            if (!$existing) {
                Phone::create([
                    'employee_id' => $employee->id,
                    'brand' => $phoneData['brand'],
                    'model' => $phoneData['model'],
                    'color' => $phoneData['color'],
                    'imei' => $phoneData['imei'],
                    'phone_number' => $employee->phone_number,
                    'qr_token' => Phone::generateUniqueToken(),
                    'status' => $phoneData['status'],
                    'current_location' => 'outside',
                    'registered_at' => now()->subDays(rand(1, 30)),
                    'approved_by' => $phoneData['status'] === PhoneStatus::APPROVED ? $adminId : null,
                    'approved_at' => $phoneData['status'] === PhoneStatus::APPROVED ? now()->subDays(rand(1, 20)) : null,
                    'notes' => $phoneData['status'] === PhoneStatus::REJECTED ? 'Perangkat tidak memenuhi standar fisik inventaris dinas.' : null,
                ]);
            }
        }
    }
}
