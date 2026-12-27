<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->string('period', 80);
            $table->date('assessment_date');
            $table->decimal('score', 5, 2)->nullable();
            $table->string('grade', 2)->nullable();
            $table->text('evaluation_notes')->nullable();
            $table->text('progress_notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['enrollment_id', 'assessment_date'], 'idx_assessments_enrollment_date');
            $table->index(['period', 'assessment_date'], 'idx_assessments_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
