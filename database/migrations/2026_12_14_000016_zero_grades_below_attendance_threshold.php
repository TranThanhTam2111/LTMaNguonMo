<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('student_grades')->where('attendance_score', '<', 8)
                ->where(fn ($query) => $query->whereNull('overall_score')->orWhere('overall_score', '!=', 0))
                ->lockForUpdate()->chunkById(250, function ($grades): void {
                    foreach ($grades as $grade) {
                        $before = [
                            'attendance_score' => $grade->attendance_score,
                            'midterm_score' => $grade->midterm_score,
                            'final_score' => $grade->final_score,
                            'overall_score' => $grade->overall_score,
                        ];
                        DB::table('student_grades')->where('id', $grade->id)->update([
                            'overall_score' => 0,
                            'updated_at' => now(),
                        ]);
                        DB::table('grade_changes')->insert([
                            'student_grade_id' => $grade->id,
                            'actor_name' => 'Hệ thống · Quy tắc chuyên cần',
                            'before' => json_encode($before, JSON_THROW_ON_ERROR),
                            'after' => json_encode(array_replace($before, ['overall_score' => 0]), JSON_THROW_ON_ERROR),
                            'created_at' => now(),
                        ]);
                    }
                });
        });
    }

    public function down(): void
    {
        // Old scores remain in grade history; a rollback must not overwrite newer grades.
    }
};
