<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ACCOUNTS = ['GV001' => 'an', 'GV002' => 'binh'];

    public function up(): void
    {
        $this->rename('', '.gv');
    }

    public function down(): void
    {
        $this->rename('.gv', '');
    }

    private function rename(string $from, string $to): void
    {
        DB::transaction(function () use ($from, $to): void {
            foreach (self::ACCOUNTS as $code => $name) {
                DB::table('users')
                    ->whereIn('id', DB::table('teachers')->where('teacher_code', $code)->select('user_id'))
                    ->where('email', $name.$from.'@huit.edu.vn')
                    ->update(['email' => $name.$to.'@huit.edu.vn']);
            }
        });
    }
};
