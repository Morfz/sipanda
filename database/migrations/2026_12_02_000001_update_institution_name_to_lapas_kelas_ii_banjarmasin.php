<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $oldNames = [
            'Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin',
            'Lapas Narkotika Banjarmasin',
            'Lapas Narkotika Kelas IIA Banjarmasin',
        ];
        $targetName = 'Lapas Kelas II Banjarmasin';
        $now = now();

        DB::table('settings')
            ->where('key', 'institution_name')
            ->whereIn('value', $oldNames)
            ->update([
                'value' => $targetName,
                'updated_at' => $now,
            ]);

        $shortSetting = DB::table('settings')->where('key', 'institution_short_name')->first();
        if (! $shortSetting) {
            DB::table('settings')->insert([
                'key' => 'institution_short_name',
                'value' => $targetName,
                'description' => 'Nama singkat UPT pemasyarakatan',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } elseif (in_array($shortSetting->value, $oldNames, true)) {
            DB::table('settings')
                ->where('key', 'institution_short_name')
                ->update([
                    'value' => $targetName,
                    'updated_at' => $now,
                ]);
        }

        DB::table('settings')
            ->where('key', 'institution_email')
            ->whereRaw('LOWER(value) LIKE ?', ['%narkotika%'])
            ->update([
                'value' => 'lapas.banjarmasin@kemenkumham.go.id',
                'updated_at' => $now,
            ]);

        $phoneSetting = DB::table('settings')->where('key', 'institution_phone')->first();
        if ($phoneSetting && is_string($phoneSetting->value) && str_contains($phoneSetting->value, 'lapas.narkotika.banjarmasin')) {
            DB::table('settings')
                ->where('key', 'institution_phone')
                ->update([
                    'value' => str_replace('lapas.narkotika.banjarmasin', 'lapas.banjarmasin', $phoneSetting->value),
                    'updated_at' => $now,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: pembaruan nama instansi tidak dikembalikan saat rollback
    }
};
