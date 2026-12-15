<?php

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionRequestState;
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
        Schema::create('correction_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('attendance_entry_id')->constrained('attendance_entries')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->enum('original_status', AttendanceStatus::values());
            $table->enum('proposed_status', AttendanceStatus::values());
            $table->string('reason', 500);
            $table->enum('state', CorrectionRequestState::values())->default(CorrectionRequestState::Pending->value);
            $table->unsignedBigInteger('pending_entry_id')->nullable()->unique();
            $table->timestamp('requested_at');
            $table->timestamps();

            $table->foreign('pending_entry_id')
                ->references('id')
                ->on('attendance_entries')
                ->restrictOnDelete();

            $table->index(['school_id', 'state', 'requested_at']);
            $table->index(['requested_by', 'requested_at']);
            $table->index('attendance_entry_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('correction_requests');
    }
};
