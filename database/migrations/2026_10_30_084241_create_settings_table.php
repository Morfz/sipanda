<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // Masukkan pengaturan bawaan SIPANDA
        DB::table('settings')->insert([
            [
                'key' => 'max_phones_per_employee',
                'value' => '2',
                'description' => 'Batas maksimal jumlah handphone yang boleh didaftarkan per pegawai',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'institution_name',
                'value' => 'Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin',
                'description' => 'Nama resmi instansi pemasyarakatan',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'app_version',
                'value' => '1.0.0',
                'description' => 'Versi rilis aplikasi SIPANDA',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
