<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_offerings', function (Blueprint $table) {
            // NULL allows multiple historical offerings but only one current pair.
            $table->boolean('is_current')->nullable()->default(true);
            $table->unique(['class_id', 'subject_id', 'is_current'], 'offering_current_pair');
            $table->dropUnique(['class_id', 'subject_id']);
        });
        Schema::table('schedules', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable();
        });
        DB::table('schedules')->whereExists(function ($query) {
            $query->selectRaw('1')->from('course_offerings')
                ->whereColumn('course_offerings.class_id', 'schedules.class_id')
                ->whereColumn('course_offerings.subject_id', 'schedules.subject_id')
                ->where('status', 'cancelled');
        })->update(['cancelled_at' => now()]);
    }

    public function down(): void
    {
        if (DB::table('course_offerings')->whereNull('is_current')->exists()) {
            throw new RuntimeException('Không thể hoàn tác vì đã có lịch sử mở lại lớp học phần.');
        }
        Schema::table('course_offerings', function (Blueprint $table) {
            $table->unique(['class_id', 'subject_id']);
            $table->dropUnique('offering_current_pair');
            $table->dropColumn('is_current');
        });
        Schema::table('schedules', fn (Blueprint $table) => $table->dropColumn('cancelled_at'));
    }
};
