<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_offerings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('capacity')->nullable();
            $table->unsignedBigInteger('last_position')->default(0);
            $table->unique(['class_id', 'subject_id']);
        });

        Schema::table('student_enrollments', function (Blueprint $table): void {
            $table->foreignId('course_offering_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('queue_position')->nullable();
            $table->unique(['course_offering_id', 'queue_position'], 'enrollment_offering_position_unique');
        });

        $offerings = [];
        $enrollments = DB::table('student_enrollments')
            ->join('students', 'students.id', '=', 'student_enrollments.student_id')
            ->select('student_enrollments.id', 'student_enrollments.subject_id', 'students.class_id')
            ->orderBy('student_enrollments.created_at')->orderBy('student_enrollments.id');

        foreach ($enrollments->lazy() as $enrollment) {
            $key = $enrollment->class_id.':'.$enrollment->subject_id;
            if (! isset($offerings[$key])) {
                $offerings[$key] = ['id' => DB::table('course_offerings')->insertGetId([
                    'class_id' => $enrollment->class_id,
                    'subject_id' => $enrollment->subject_id,
                ]), 'last_position' => 0];
            }

            DB::table('student_enrollments')->where('id', $enrollment->id)->update([
                'course_offering_id' => $offerings[$key]['id'],
                'queue_position' => ++$offerings[$key]['last_position'],
            ]);
        }

        foreach ($offerings as $offering) {
            DB::table('course_offerings')->where('id', $offering['id'])
                ->update(['last_position' => $offering['last_position']]);
        }
    }

    public function down(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table): void {
            $table->dropForeign(['course_offering_id']);
        });

        Schema::table('student_enrollments', function (Blueprint $table): void {
            $table->dropUnique('enrollment_offering_position_unique');
            $table->dropColumn(['course_offering_id', 'queue_position']);
        });

        Schema::dropIfExists('course_offerings');
    }
};
