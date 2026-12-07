<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MajorSeeder extends Seeder
{
    public function run(): void
    {
        $cntt = DB::table('departments')
            ->where('department_code', 'CNTT')
            ->first();

        $tm = DB::table('departments')
            ->where('department_code', 'TM')
            ->first();

        if (!$cntt || !$tm) {
            throw new \Exception(
                'Không tìm thấy Khoa CNTT hoặc Khoa Thương mại.'
            );
        }

        $majors = [
            [
                'department_id' => $cntt->id,
                'major_code' => 'CNTT',
                'major_name' => 'Công nghệ thông tin',
                'description' => 'Đào tạo về phát triển phần mềm, hệ thống máy tính và công nghệ số.',
            ],
            [
                'department_id' => $cntt->id,
                'major_code' => 'ATTT',
                'major_name' => 'An toàn thông tin',
                'description' => 'Đào tạo về bảo mật hệ thống, an ninh mạng và an toàn dữ liệu.',
            ],
            [
                'department_id' => $cntt->id,
                'major_code' => 'HTTT',
                'major_name' => 'Hệ thống thông tin',
                'description' => 'Đào tạo về phân tích, thiết kế và quản trị hệ thống thông tin.',
            ],
            [
                'department_id' => $tm->id,
                'major_code' => 'TMĐT',
                'major_name' => 'Thương mại điện tử',
                'description' => 'Đào tạo về kinh doanh trực tuyến, marketing số và vận hành thương mại điện tử.',
            ],
            [
                'department_id' => $tm->id,
                'major_code' => 'QTKD',
                'major_name' => 'Quản trị kinh doanh',
                'description' => 'Đào tạo về quản trị doanh nghiệp, kinh doanh và phát triển thị trường.',
            ],
        ];

        foreach ($majors as $major) {
            DB::table('majors')->updateOrInsert(
                ['major_code' => $major['major_code']],
                array_merge($major, [
                    'updated_at' => now(),
                    'created_at' => now(),
                ])
            );
        }
    }
}
