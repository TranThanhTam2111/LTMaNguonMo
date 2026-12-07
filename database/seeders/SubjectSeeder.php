<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubjectSeeder extends Seeder
{
    public function run(): void
    {
        $subjectsByMajor = [
            'CNTT' => [
                ['CNTT01', 'Nhập môn lập trình', 3],
                ['CNTT02', 'Cấu trúc dữ liệu và giải thuật', 3],
                ['CNTT03', 'Lập trình hướng đối tượng', 3],
                ['CNTT04', 'Cơ sở dữ liệu', 3],
                ['CNTT05', 'Phát triển ứng dụng Web', 3],
                ['CNTT06', 'Công nghệ phần mềm', 3],
                ['CNTT07', 'Mạng máy tính', 3],
            ],

            'ATTT' => [
                ['ATTT01', 'Nhập môn an toàn thông tin', 3],
                ['ATTT02', 'Mật mã học ứng dụng', 3],
                ['ATTT03', 'An ninh mạng', 3],
                ['ATTT04', 'Bảo mật hệ điều hành', 3],
                ['ATTT05', 'Kiểm thử xâm nhập', 3],
                ['ATTT06', 'Điều tra số', 3],
                ['ATTT07', 'Quản trị an toàn hệ thống', 3],
            ],

            'HTTT' => [
                ['HTTT01', 'Nhập môn hệ thống thông tin', 3],
                ['HTTT02', 'Phân tích và thiết kế hệ thống', 3],
                ['HTTT03', 'Quản trị cơ sở dữ liệu', 3],
                ['HTTT04', 'Hệ thống thông tin quản lý', 3],
                ['HTTT05', 'Phân tích dữ liệu kinh doanh', 3],
                ['HTTT06', 'Thiết kế giao diện người dùng', 3],
                ['HTTT07', 'Hoạch định nguồn lực doanh nghiệp ERP', 3],
            ],

            'TMĐT' => [
                ['TMĐT01', 'Nhập môn Thương mại điện tử', 3],
                ['TMĐT02', 'Marketing căn bản', 3],
                ['TMĐT03', 'Quản trị sàn thương mại điện tử', 3],
                ['TMĐT04', 'Thanh toán điện tử', 3],
                ['TMĐT05', 'Digital Marketing', 3],
                ['TMĐT06', 'Phân tích dữ liệu kinh doanh', 3],
                ['TMĐT07', 'Logistics và quản lý chuỗi cung ứng', 3],
            ],

            'QTKD' => [
                ['QTKD01', 'Nguyên lý quản trị', 3],
                ['QTKD02', 'Quản trị nhân lực', 3],
                ['QTKD03', 'Quản trị tài chính doanh nghiệp', 3],
                ['QTKD04', 'Quản trị chiến lược', 3],
                ['QTKD05', 'Hành vi khách hàng', 3],
                ['QTKD06', 'Quản trị bán hàng', 3],
                ['QTKD07', 'Khởi nghiệp và đổi mới sáng tạo', 3],
            ],
        ];

        foreach ($subjectsByMajor as $majorCode => $subjects) {
            $major = DB::table('majors')
                ->where('major_code', $majorCode)
                ->first();

            if (!$major) {
                throw new \Exception(
                    "Không tìm thấy ngành {$majorCode}. Hãy chạy MajorSeeder trước."
                );
            }

            foreach ($subjects as [$code, $name, $credits]) {
                DB::table('subjects')->updateOrInsert(
                    ['subject_code' => $code],
                    [
                        'major_id' => $major->id,
                        'subject_name' => $name,
                        'credits' => $credits,
                        'description' => "Môn học thuộc ngành {$major->major_name}.",
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }
}
