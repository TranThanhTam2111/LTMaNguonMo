<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'department_code' => 'CNTT',
                'department_name' => 'Công nghệ thông tin',
                'description' => 'Khoa Công nghệ thông tin',
            ],
            [
                'department_code' => 'QTKD',
                'department_name' => 'Quản trị kinh doanh',
                'description' => 'Khoa Quản trị kinh doanh',
            ],
            [
                'department_code' => 'TMDT',
                'department_name' => 'Thương mại điện tử',
                'description' => 'Khoa Thương mại điện tử',
            ],
        ];

        foreach ($departments as $department) {
            DB::table('departments')->updateOrInsert(
                ['department_code' => $department['department_code']],
                [
                    'department_name' => $department['department_name'],
                    'description' => $department['description'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
