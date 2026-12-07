<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            DepartmentSeeder::class,
            MajorSeeder::class,
            SubjectSeeder::class,
            UserSeeder::class,
            TeacherSeeder::class,
            SchoolClassSeeder::class,
            TeacherSubjectSeeder::class,
            StudentSeeder::class,
        ]);
    }
}
