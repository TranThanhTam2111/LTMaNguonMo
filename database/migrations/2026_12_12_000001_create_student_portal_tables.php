<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'subject_id']);
        });

        Schema::create('student_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->date('session_date');
            $table->unsignedTinyInteger('start_period');
            $table->enum('status', ['present', 'late', 'absent', 'excused']);
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'session_date', 'subject_id', 'start_period'], 'student_attendance_session_unique');
        });

        Schema::create('student_grades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->string('semester', 50);
            $table->decimal('attendance_score', 4, 2)->nullable();
            $table->decimal('midterm_score', 4, 2)->nullable();
            $table->decimal('final_score', 4, 2)->nullable();
            $table->decimal('overall_score', 4, 2)->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'semester', 'subject_id']);
        });

        Schema::create('student_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_id')->nullable()->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('body');
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_notices');
        Schema::dropIfExists('student_grades');
        Schema::dropIfExists('student_attendances');
        Schema::dropIfExists('student_enrollments');
    }
};
