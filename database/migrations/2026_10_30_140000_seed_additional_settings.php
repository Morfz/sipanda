<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $additionalSettings = [
            [
                'key' => 'institution_address',
                'value' => 'Jl. Pangeran Antasari No. 1, Kec. Klangenan, Kab. Banjarmasin, Kalimantan Selatan 45156',
                'description' => 'Alamat lengkap instansi pemasyarakatan untuk kop laporan resmi',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'institution_phone',
                'value' => 'Telepon: (0231) 830388 | Email: lapas.banjarmasin@kemenkumham.go.id',
                'description' => 'Nomor telepon dan kontak instansi untuk kop surat resmi',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'post_name',
                'value' => 'Pos Pintu Utama (P2U)',
                'description' => 'Nama pos penjagaan tempat pemeriksaan fisik dan scan barcode handphone',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'kalapas_name',
                'value' => 'Yusup Gunawan, A.Md.I.P., S.H., M.H.',
                'description' => 'Nama lengkap Kepala Lembaga Pemasyarakatan (Kalapas) penandatangan laporan',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'kalapas_nip',
                'value' => '197505121998031001',
                'description' => 'NIP Kepala Lembaga Pemasyarakatan (Kalapas)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'kakplp_title',
                'value' => 'Kasubsi Keamanan',
                'description' => 'Sebutan jabatan pemeriksa laporan (Kasubsi Keamanan)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'kakplp_name',
                'value' => 'Dedi Supriyadi, S.H.',
                'description' => 'Nama Kasubsi Keamanan pemeriksa laporan',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'kakplp_nip',
                'value' => '198204152003121002',
                'description' => 'NIP Kasubsi Keamanan',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'last_backup_at',
                'value' => null,
                'description' => 'Waktu stempel pencadangan data terakhir',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'last_backup_status',
                'value' => 'none',
                'description' => 'Status hasil pencadangan terakhir (none, success, failed)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'last_backup_size',
                'value' => '0',
                'description' => 'Ukuran berkas cadangan data terakhir dalam byte',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'last_backup_file',
                'value' => null,
                'description' => 'Nama berkas cadangan data terakhir',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($additionalSettings as $setting) {
            DB::table('settings')->updateOrInsert(
                ['key' => $setting['key']],
                $setting
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')->whereIn('key', [
            'institution_address',
            'institution_phone',
            'post_name',
            'kalapas_name',
            'kalapas_nip',
            'kakplp_title',
            'kakplp_name',
            'kakplp_nip',
            'last_backup_at',
            'last_backup_status',
            'last_backup_size',
            'last_backup_file',
        ])->delete();
    }
};
