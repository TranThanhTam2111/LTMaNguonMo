<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $role = DB::table('roles')
            ->where('name', 'Admin')
            ->first();

        if (!$role) {
            throw new \Exception(
                'Không tìm thấy vai trò Admin. Hãy chạy RoleSeeder trước.'
            );
        }

        DB::table('users')->updateOrInsert(
            ['email' => 'admin@huit.edu.vn'],
            [
                'name' => 'Administrator',
                'role_id' => $role->id,
                'password' => Hash::make('12345678'),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }
}
