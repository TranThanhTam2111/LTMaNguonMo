<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_notices', function (Blueprint $table): void {
            $table->foreignId('course_offering_id')->nullable()->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_notices', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('course_offering_id');
        });
    }
};
