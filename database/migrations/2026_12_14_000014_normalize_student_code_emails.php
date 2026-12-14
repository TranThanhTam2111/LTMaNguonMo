<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->rename('cuong@huit.edu.vn', 'sv001@huit.edu.vn', 'SV001');
        $this->rename('dung@huit.edu.vn', 'sv002@huit.edu.vn', 'SV002');
    }

    public function down(): void
    {
        $this->rename('sv001@huit.edu.vn', 'cuong@huit.edu.vn', 'SV001');
        $this->rename('sv002@huit.edu.vn', 'dung@huit.edu.vn', 'SV002');
    }

    private function rename(string $from, string $to, string $code): void
    {
        DB::table('users')
            ->whereIn('id', DB::table('students')->where('student_code', $code)->select('user_id'))
            ->where('email', $from)
            ->update(['email' => $to]);
    }
};
