<?php

use Carbon\Carbon;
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
        Schema::table('phone_logs', function (Blueprint $table) {
            $table->string('scanned_date', 10)->nullable()->after('scanned_at');
            $table->unsignedTinyInteger('scanned_hour')->nullable()->after('scanned_date');

            $table->index(['scanned_date', 'direction'], 'idx_phone_logs_date_direction');
            $table->index(['scanned_date', 'scanned_hour'], 'idx_phone_logs_date_hour');
            $table->index('scanned_date', 'idx_phone_logs_date');
        });

        // Backfill data yang sudah ada dengan zona waktu Asia/Jakarta (WIB)
        DB::table('phone_logs')
            ->select('id', 'scanned_at')
            ->whereNotNull('scanned_at')
            ->orderBy('id')
            ->chunk(500, function ($rows) {
                foreach ($rows as $row) {
                    $jakarta = Carbon::parse($row->scanned_at)->setTimezone('Asia/Jakarta');
                    DB::table('phone_logs')
                        ->where('id', $row->id)
                        ->update([
                            'scanned_date' => $jakarta->toDateString(),
                            'scanned_hour' => (int) $jakarta->format('H'),
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('phone_logs', function (Blueprint $table) {
            $table->dropIndex('idx_phone_logs_date_direction');
            $table->dropIndex('idx_phone_logs_date_hour');
            $table->dropIndex('idx_phone_logs_date');
            $table->dropColumn(['scanned_date', 'scanned_hour']);
        });
    }
};
