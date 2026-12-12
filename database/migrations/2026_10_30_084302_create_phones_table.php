<?php

use App\Enums\PhoneStatus;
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
        Schema::create('phones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('brand', 50);
            $table->string('model', 50);
            $table->string('color', 30);
            $table->string('imei', 50)->nullable();
            $table->string('phone_number', 25)->nullable();
            $table->string('qr_token', 100)->unique();
            $table->string('status', 20)->default(PhoneStatus::APPROVED->value)->index();
            $table->string('current_location', 20)->default('outside')->index();
            $table->timestamp('registered_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('phones');
    }
};
