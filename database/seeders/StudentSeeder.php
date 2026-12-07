<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $students = [
            [
                'name' => 'Le Van Cuong',
                'email' => 'cuong@gmail.com',
                'student_code' => 'SV001',
                'class_code' => 'CNTT01',
                'phone' => '0911111111',
                'gender' => 'Nam',
                'date_of_birth' => '2005-03-15',
                'address' => 'TP. Hồ Chí Minh',
            ],
            [
                'name' => 'Pham Thi Dung',
                'email' => 'dung@gmail.com',
                'student_code' => 'SV002',
                'class_code' => 'QTKD01',
                'phone' => '0922222222',
                'gender' => 'Nữ',
                'date_of_birth' => '2005-07-20',
                'address' => 'TP. Hồ Chí Minh',
            ],
        ];

        foreach ($students as $student) {
            $class = DB::table('school_classes')
                ->where('class_code', $student['class_code'])
                ->first();

            if (!$class) {
                throw new \Exception('Không tìm thấy lớp ' . $student['class_code']);
            }

            DB::table('users')->updateOrInsert(
                ['email' => $student['email']],
                [
                    'name' => $student['name'],
                    'password' => Hash::make('12345678'),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $user = DB::table('users')
                ->where('email', $student['email'])
                ->first();

            DB::table('students')->updateOrInsert(
                ['student_code' => $student['student_code']],
                [
                    'user_id' => $user->id,
                    'class_id' => $class->id,
                    'phone' => $student['phone'],
                    'gender' => $student['gender'],
                    'date_of_birth' => $student['date_of_birth'],
                    'address' => $student['address'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
