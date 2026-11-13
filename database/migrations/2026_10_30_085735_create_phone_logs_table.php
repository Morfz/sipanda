<?php

use App\Enums\InspectionResult;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('phone_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phone_id')->nullable()->constrained('phones')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('raw_token', 100)->index();
            $table->string('direction', 10)->nullable()->index(); // IN | OUT
            $table->timestamp('scanned_at')->index();
            $table->foreignId('scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('post', 50)->default('P2U');
            $table->string('inspection_result', 20)->default(InspectionResult::OK->value); // OK | FLAGGED
            $table->text('notes')->nullable();
            $table->string('anomaly_type', 50)->nullable()->index();
            $table->foreignId('validation_id')->nullable()->constrained('daily_validations')->nullOnDelete();
            $table->timestamps();

            // Indeks komposit untuk optimasi kueri log scan terakhir (T-12)
            $table->index(['phone_id', 'scanned_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('phone_logs');
    }
};
