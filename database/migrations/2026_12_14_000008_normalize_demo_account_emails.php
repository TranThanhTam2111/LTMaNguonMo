<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $accountNames = [
                'an', 'binh', 'nam.gv', 'tuan.gv', 'truc.gv', 'bao.gv',
                'mai.gv', 'huy.gv', 'han.gv', 'khoa.gv', 'cuong', 'dung',
            ];

            foreach ($accountNames as $name) {
                DB::table('users')
                    ->where('email', $name.'@gmail.com')
                    ->update(['email' => $name.'@huit.edu.vn']);
            }
        });
    }

    public function down(): void
    {
        // Keep the canonical addresses when rolling back schema changes.
    }
};
