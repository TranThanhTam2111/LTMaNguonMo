<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table): void {
            $table->string('status', 16)->default('approved')->change();
            $table->index(['course_offering_id', 'status'], 'enrollments_offering_status_index');
        });

        // Pending registrations already reserve seats and keep their existing queue positions.
        DB::table('student_enrollments')->where('status', 'pending')->update(['status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table): void {
            $table->dropIndex('enrollments_offering_status_index');
            $table->string('status', 16)->default('pending')->change();
        });
    }
};
