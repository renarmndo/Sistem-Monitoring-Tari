<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('dance_class_id')->constrained('dance_classes')->restrictOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('active_lock_key', 100)->nullable()->unique();
            $table->text('student_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['dance_class_id', 'status'], 'idx_enrollments_class_status');
            $table->index(['student_id', 'status'], 'idx_enrollments_student_status');
            $table->index(['status', 'created_at'], 'idx_enrollments_status_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
