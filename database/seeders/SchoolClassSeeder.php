<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SchoolClassSeeder extends Seeder
{
    public function run(): void
    {
        $majorCodes = [
            'CNTT',
            'ATTT',
            'HTTT',
            'TMĐT',
            'QTKD',
        ];

        foreach ($majorCodes as $majorCode) {

            // Tìm ngành
            $major = DB::table('majors')
                ->where('major_code', $majorCode)
                ->first();

            if (!$major) {
                throw new \Exception(
                    "Không tìm thấy ngành {$majorCode}. Hãy chạy MajorSeeder trước."
                );
            }

            // Lấy giảng viên thuộc khoa của ngành
            $teachers = DB::table('teachers')
                ->where('department_id', $major->department_id)
                ->orderBy('teacher_code')
                ->get();

            if ($teachers->isEmpty()) {
                throw new \Exception(
                    "Khoa của ngành {$majorCode} chưa có giảng viên."
                );
            }

            // Tạo 3 lớp cho mỗi ngành
            for ($i = 1; $i <= 3; $i++) {

                $number = str_pad($i, 2, '0', STR_PAD_LEFT);

                $classCode = $majorCode . $number;

                // Phân công giảng viên chủ nhiệm luân phiên
                $teacher = $teachers[($i - 1) % $teachers->count()];

                $class = [
                    'department_id' => $major->department_id,
                    'major_id' => $major->id,
                    'teacher_id' => $teacher->id,
                    'class_code' => $classCode,
                    'class_name' => $major->major_name . ' ' . $number,
                    'school_year' => '2026-2027',
                ];

                DB::table('school_classes')->updateOrInsert(
                    ['class_code' => $classCode],
                    array_merge($class, [
                        'updated_at' => now(),
                        'created_at' => now(),
                    ])
                );
            }
        }
    }
}
