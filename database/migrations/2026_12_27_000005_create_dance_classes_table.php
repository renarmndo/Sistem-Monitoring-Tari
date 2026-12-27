<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dance_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 150)->index();
            $table->string('slug', 180)->unique();
            $table->text('description');
            $table->unsignedSmallInteger('capacity')->default(15);
            $table->string('status', 20)->default('open');
            $table->timestamps();
            $table->softDeletes()->index();

            $table->index(['status', 'category_id'], 'idx_dance_classes_status_category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dance_classes');
    }
};
