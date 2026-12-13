<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->unsignedInteger('minimum_enrollment')->nullable();
            $table->string('status', 16)->default('collecting');
        });
    }

    public function down(): void
    {
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->dropColumn(['minimum_enrollment', 'status']);
        });
    }
};
