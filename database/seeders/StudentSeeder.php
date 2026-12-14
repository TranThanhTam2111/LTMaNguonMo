<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $role = DB::table('roles')
            ->where('name', 'Student')
            ->first();

        if (!$role) {
            throw new \Exception(
                'Không tìm thấy vai trò Student. Hãy chạy RoleSeeder trước.'
            );
        }

        // Giữ lại 2 sinh viên đã có
        $existingStudents = [
            'CNTT01' => [
                [
                    'name' => 'Le Van Cuong',
                    'email' => 'sv001@huit.edu.vn',
                    'student_code' => 'SV001',
                    'phone' => '0911111111',
                    'gender' => 'Nam',
                    'date_of_birth' => '2005-03-15',
                    'address' => 'TP. Hồ Chí Minh',
                ],
            ],
            'QTKD01' => [
                [
                    'name' => 'Pham Thi Dung',
                    'email' => 'sv002@huit.edu.vn',
                    'student_code' => 'SV002',
                    'phone' => '0922222222',
                    'gender' => 'Nữ',
                    'date_of_birth' => '2005-07-20',
                    'address' => 'TP. Hồ Chí Minh',
                ],
            ],
        ];

        $lastNames = [
            'Nguyen', 'Tran', 'Le', 'Pham', 'Hoang',
            'Phan', 'Vu', 'Vo', 'Dang', 'Bui',
        ];

        $middleNames = [
            'Van', 'Thi', 'Minh', 'Hoang',
            'Ngoc', 'Quoc', 'Thanh', 'Gia',
        ];

        $firstNames = [
            'An', 'Binh', 'Cuong', 'Dung', 'Hanh',
            'Khanh', 'Linh', 'Nam', 'Phuong', 'Tuan',
        ];

        $nextNumber = 3;

        // Lấy danh sách 15 lớp
        $classes = DB::table('school_classes')
            ->orderBy('class_code')
            ->get();

        if ($classes->count() < 15) {
            throw new \Exception(
                'Chưa có đủ 15 lớp. Hãy chạy SchoolClassSeeder trước.'
            );
        }

        foreach ($classes as $class) {

            // Sinh viên cũ thuộc lớp này
            $students = $existingStudents[$class->class_code] ?? [];

            // Mỗi lớp đủ 50 sinh viên
            while (count($students) < 50) {

                if ($nextNumber > 750) {
                    throw new \Exception(
                        'Số lượng sinh viên vượt quá 750.'
                    );
                }

                $number = $nextNumber;

                $lastName = $lastNames[$number % 10];
                $middleName = $middleNames[
                    intdiv($number, 10) % 8
                ];
                $firstName = $firstNames[
                    intdiv($number, 80) % 10
                ];

                $code = 'SV' . str_pad(
                    $number,
                    3,
                    '0',
                    STR_PAD_LEFT
                );

                $students[] = [
                    'name' => $lastName . ' ' . $middleName . ' ' . $firstName,
                    'email' => strtolower($code) . '@huit.edu.vn',
                    'student_code' => $code,
                    'phone' => '090' . str_pad(
                        (string) (1000000 + $number),
                        7,
                        '0',
                        STR_PAD_LEFT
                    ),
                    'gender' => $number % 2 === 0 ? 'Nữ' : 'Nam',
                    'date_of_birth' => date(
                        'Y-m-d',
                        strtotime('2004-01-01 +' . (($number * 17) % 1000) . ' days')
                    ),
                    'address' => 'TP. Hồ Chí Minh',
                ];

                $nextNumber++;
            }

            // Lưu 50 sinh viên của lớp
            foreach ($students as $student) {

                DB::table('users')->updateOrInsert(
                    ['email' => $student['email']],
                    [
                        'name' => $student['name'],
                        'role_id' => $role->id,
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
}
