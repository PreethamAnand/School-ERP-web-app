<?php

use App\Enums\AttendanceStatus;
use App\Enums\DecisionType;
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
        Schema::create('correction_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('correction_request_id')
                ->unique()
                ->constrained('correction_requests')
                ->cascadeOnDelete();
            $table->foreignId('decided_by')->constrained('users')->restrictOnDelete();
            $table->enum('decision', DecisionType::values());
            $table->string('note', 500)->nullable();
            $table->enum('previous_status', AttendanceStatus::values());
            $table->enum('resulting_status', AttendanceStatus::values());
            $table->timestamp('decided_at');
            $table->timestamps();

            $table->index(['decided_by', 'decided_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('correction_decisions');
    }
};
