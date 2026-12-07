<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SchoolClassSeeder extends Seeder
{
    public function run(): void
    {
        $cntt = DB::table('departments')
            ->where('department_code', 'CNTT')
            ->first();

        $qtkd = DB::table('departments')
            ->where('department_code', 'QTKD')
            ->first();

        $gv001 = DB::table('teachers')
            ->where('teacher_code', 'GV001')
            ->first();

        $gv002 = DB::table('teachers')
            ->where('teacher_code', 'GV002')
            ->first();

        if (!$cntt || !$qtkd || !$gv001 || !$gv002) {
            throw new \Exception('Không tìm thấy khoa hoặc giảng viên. Hãy kiểm tra Seeder trước.');
        }

        $classes = [
            [
                'department_id' => $cntt->id,
                'teacher_id' => $gv001->id,
                'class_code' => 'CNTT01',
                'class_name' => 'Công nghệ thông tin 01',
                'school_year' => '2026-2027',
            ],
            [
                'department_id' => $qtkd->id,
                'teacher_id' => $gv002->id,
                'class_code' => 'QTKD01',
                'class_name' => 'Quản trị kinh doanh 01',
                'school_year' => '2026-2027',
            ],
        ];

        foreach ($classes as $class) {
            DB::table('school_classes')->updateOrInsert(
                ['class_code' => $class['class_code']],
                array_merge($class, [
                    'updated_at' => now(),
                    'created_at' => now(),
                ])
            );
        }
    }
}