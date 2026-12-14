<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $label = 'HK1 (2026 - 2027)';
            $old = ['HK1 2026–2027 (Demo)', 'Học kỳ hiện tại'];

            foreach ([
                'schedules' => 'semester',
                'course_offerings' => 'registration_semester',
                'student_grades' => 'semester',
                'grade_weights' => 'semester',
            ] as $table => $column) {
                DB::table($table)->whereIn($column, $old)->update([$column => $label]);
            }
        });
    }

    public function down(): void
    {
        // The original labels cannot be distinguished after normalization.
    }
};
