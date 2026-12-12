<?php

use Database\Seeders\ProductionSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        ProductionSeeder::migrateLegacyV13Data();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: normalisasi peran dan data warisan v1.3 tidak dikembalikan saat rollback
    }
};
