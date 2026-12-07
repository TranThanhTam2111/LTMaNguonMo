<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TeacherSeeder extends Seeder
{
    public function run(): void
    {
        $userAn = DB::table('users')
            ->where('email', 'an@gmail.com')
            ->first();

        $userBinh = DB::table('users')
            ->where('email', 'binh@gmail.com')
            ->first();

        $cntt = DB::table('departments')
            ->where('department_code', 'CNTT')
            ->first();

        $qtkd = DB::table('departments')
            ->where('department_code', 'QTKD')
            ->first();

        if (!$userAn || !$userBinh || !$cntt || !$qtkd) {
            throw new \Exception(
                'Không tìm thấy tài khoản hoặc khoa. Hãy kiểm tra các Seeder trước.'
            );
        }

        $teachers = [
            [
                'user_id' => $userAn->id,
                'department_id' => $cntt->id,
                'teacher_code' => 'GV001',
                'phone' => '0901234567',
                'gender' => 'Nam',
                'date_of_birth' => '1990-05-10',
                'address' => 'TP. Hồ Chí Minh',
            ],
            [
                'user_id' => $userBinh->id,
                'department_id' => $qtkd->id,
                'teacher_code' => 'GV002',
                'phone' => '0907654321',
                'gender' => 'Nữ',
                'date_of_birth' => '1992-08-15',
                'address' => 'TP. Hồ Chí Minh',
            ],
        ];

        foreach ($teachers as $teacher) {
            DB::table('teachers')->updateOrInsert(
                ['teacher_code' => $teacher['teacher_code']],
                array_merge($teacher, [
                    'updated_at' => now(),
                    'created_at' => now(),
                ])
            );
        }
    }
}
