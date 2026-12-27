<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dance_class_id')->constrained('dance_classes')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('period', 80);
            $table->string('room', 80);
            $table->timestamps();

            $table->index(
                ['period', 'day_of_week', 'room', 'start_time', 'end_time'],
                'idx_schedules_room_conflict'
            );
            $table->index(
                ['dance_class_id', 'day_of_week', 'start_time'],
                'idx_schedules_class_day'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
