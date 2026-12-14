<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table): void {
            $table->string('semester', 50)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedSmallInteger('component_credits')->nullable();
            $table->unsignedSmallInteger('total_periods')->nullable();
            $table->json('excluded_dates')->nullable();
        });

        Schema::create('schedule_weekly_slots', function (Blueprint $table): void {
            $table->foreignId('schedule_id')->primary()->constrained()->cascadeOnDelete();
            $this->slotFields($table);
        });

        Schema::create('schedule_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->date('session_date')->index();
            $this->slotFields($table);
            $table->unique(['schedule_id', 'session_date']);
        });

        Schema::table('student_attendances', function (Blueprint $table): void {
            $table->foreignId('schedule_session_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_attendances', fn (Blueprint $table) => $table->dropConstrainedForeignId('schedule_session_id'));
        Schema::dropIfExists('schedule_sessions');
        Schema::dropIfExists('schedule_weekly_slots');
        Schema::table('schedules', fn (Blueprint $table) => $table->dropColumn([
            'semester', 'starts_on', 'ends_on', 'component_credits', 'total_periods', 'excluded_dates',
        ]));
    }

    private function slotFields(Blueprint $table): void
    {
        $table->unsignedTinyInteger('day_of_week');
        $table->unsignedTinyInteger('start_period');
        $table->unsignedTinyInteger('end_period');
        $table->time('start_time');
        $table->time('end_time');
        $table->string('room', 100);
    }
};
