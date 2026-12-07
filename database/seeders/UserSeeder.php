<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Nguyen Van An',
                'email' => 'an@gmail.com',
            ],
            [
                'name' => 'Tran Thi Binh',
                'email' => 'binh@gmail.com',
            ],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => Hash::make('12345678'),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
