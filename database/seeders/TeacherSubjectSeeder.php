<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TeacherSubjectSeeder extends Seeder
{
    public function run(): void
    {
        $majors = DB::table('majors')->get();

        foreach ($majors as $major) {

            // Lấy giảng viên thuộc cùng khoa với ngành
            $teachers = DB::table('teachers')
                ->where('department_id', $major->department_id)
                ->orderBy('teacher_code')
                ->get();

            if ($teachers->count() < 3) {
                throw new \Exception(
                    "Ngành {$major->major_name} không đủ 3 giảng viên."
                );
            }

            // Lấy các môn học thuộc ngành
            $subjects = DB::table('subjects')
                ->where('major_id', $major->id)
                ->orderBy('subject_code')
                ->get();

            foreach ($subjects as $index => $subject) {

                // Xoay vòng giảng viên để phân công
                $start = ($index * 3) % $teachers->count();

                for ($i = 0; $i < 3; $i++) {
                    $teacher = $teachers[
                        ($start + $i) % $teachers->count()
                    ];

                    DB::table('teacher_subject')->updateOrInsert(
                        [
                            'teacher_id' => $teacher->id,
                            'subject_id' => $subject->id,
                        ],
                        [
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            }
        }
    }
}
