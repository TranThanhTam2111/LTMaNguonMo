<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TeacherSeeder extends Seeder
{
    public function run(): void
    {
        $role = DB::table('roles')
            ->where('name', 'Teacher')
            ->first();

        $cntt = DB::table('departments')
            ->where('department_code', 'CNTT')
            ->first();

        $tm = DB::table('departments')
            ->where('department_code', 'TM')
            ->first();

        if (!$role || !$cntt || !$tm) {
            throw new \Exception(
                'Không tìm thấy vai trò Teacher hoặc khoa CNTT, TM.'
            );
        }

        $teachers = [
            // Khoa Công nghệ thông tin
            [
                'code' => 'GV001',
                'name' => 'Nguyen Van An',
                'email' => 'an.gv@huit.edu.vn',
                'department_id' => $cntt->id,
                'phone' => '0901234001',
                'gender' => 'Nam',
                'dob' => '1985-05-10',
            ],
            [
                'code' => 'GV002',
                'name' => 'Tran Thi Binh',
                'email' => 'binh.gv@huit.edu.vn',
                'department_id' => $cntt->id,
                'phone' => '0901234002',
                'gender' => 'Nữ',
                'dob' => '1987-08-15',
            ],
            [
                'code' => 'GV003',
                'name' => 'Le Hoang Nam',
                'email' => 'nam.gv@huit.edu.vn',
                'department_id' => $cntt->id,
                'phone' => '0901234003',
                'gender' => 'Nam',
                'dob' => '1986-02-20',
            ],
            [
                'code' => 'GV004',
                'name' => 'Pham Minh Tuan',
                'email' => 'tuan.gv@huit.edu.vn',
                'department_id' => $cntt->id,
                'phone' => '0901234004',
                'gender' => 'Nam',
                'dob' => '1984-11-12',
            ],
            [
                'code' => 'GV005',
                'name' => 'Vo Thanh Truc',
                'email' => 'truc.gv@huit.edu.vn',
                'department_id' => $cntt->id,
                'phone' => '0901234005',
                'gender' => 'Nữ',
                'dob' => '1989-04-18',
            ],
            [
                'code' => 'GV006',
                'name' => 'Dang Quoc Bao',
                'email' => 'bao.gv@huit.edu.vn',
                'department_id' => $cntt->id,
                'phone' => '0901234006',
                'gender' => 'Nam',
                'dob' => '1988-09-25',
            ],

            // Khoa Thương mại
            [
                'code' => 'GV007',
                'name' => 'Nguyen Thi Mai',
                'email' => 'mai.gv@huit.edu.vn',
                'department_id' => $tm->id,
                'phone' => '0901234007',
                'gender' => 'Nữ',
                'dob' => '1986-03-14',
            ],
            [
                'code' => 'GV008',
                'name' => 'Tran Quoc Huy',
                'email' => 'huy.gv@huit.edu.vn',
                'department_id' => $tm->id,
                'phone' => '0901234008',
                'gender' => 'Nam',
                'dob' => '1985-07-22',
            ],
            [
                'code' => 'GV009',
                'name' => 'Pham Ngoc Han',
                'email' => 'han.gv@huit.edu.vn',
                'department_id' => $tm->id,
                'phone' => '0901234009',
                'gender' => 'Nữ',
                'dob' => '1990-01-16',
            ],
            [
                'code' => 'GV010',
                'name' => 'Le Minh Khoa',
                'email' => 'khoa.gv@huit.edu.vn',
                'department_id' => $tm->id,
                'phone' => '0901234010',
                'gender' => 'Nam',
                'dob' => '1987-12-05',
            ],
        ];

        foreach ($teachers as $teacher) {
            DB::table('users')->updateOrInsert(
                ['email' => $teacher['email']],
                [
                    'name' => $teacher['name'],
                    'role_id' => $role->id,
                    'password' => Hash::make('12345678'),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $user = DB::table('users')
                ->where('email', $teacher['email'])
                ->first();

            DB::table('teachers')->updateOrInsert(
                ['teacher_code' => $teacher['code']],
                [
                    'user_id' => $user->id,
                    'department_id' => $teacher['department_id'],
                    'teacher_code' => $teacher['code'],
                    'phone' => $teacher['phone'],
                    'gender' => $teacher['gender'],
                    'date_of_birth' => $teacher['dob'],
                    'address' => 'TP. Hồ Chí Minh',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
