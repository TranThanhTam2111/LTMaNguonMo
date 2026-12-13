<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 50)->nullable()->unique();
            $table->boolean('is_active')->default(true);
        });

        Schema::table('student_enrollments', function (Blueprint $table): void {
            $table->string('status', 16)->default('approved')->index();
        });

        Schema::table('student_enrollments', function (Blueprint $table): void {
            // Preserve approvals for pre-existing registrations.
            $table->string('status', 16)->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table): void {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'is_active']);
        });
    }
};
