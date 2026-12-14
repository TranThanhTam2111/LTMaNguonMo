<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->unsignedSmallInteger('value');
        });
        Schema::table('course_offerings', function (Blueprint $table): void {
            $table->string('registration_semester', 50)->nullable();
        });
        Schema::create('subject_prerequisites', function (Blueprint $table): void {
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prerequisite_id')->constrained('subjects')->restrictOnDelete();
            $table->primary(['subject_id', 'prerequisite_id']);
        });
        Schema::table('grade_weights', function (Blueprint $table): void {
            $table->dateTime('entry_deadline')->nullable();
        });
        Schema::table('student_attendances', function (Blueprint $table): void {
            $table->foreignId('course_offering_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::create('grade_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_grade_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name');
            $table->json('before')->nullable();
            $table->json('after');
            $table->timestamp('created_at');
        });
        Schema::create('exam_exclusions', function (Blueprint $table): void {
            $table->foreignId('course_offering_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at');
            $table->primary(['course_offering_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_exclusions');
        Schema::dropIfExists('grade_changes');
        Schema::table('student_attendances', fn (Blueprint $table) => $table->dropConstrainedForeignId('course_offering_id'));
        Schema::table('grade_weights', fn (Blueprint $table) => $table->dropColumn('entry_deadline'));
        Schema::dropIfExists('subject_prerequisites');
        Schema::table('course_offerings', fn (Blueprint $table) => $table->dropColumn('registration_semester'));
        Schema::dropIfExists('academic_settings');
    }
};
