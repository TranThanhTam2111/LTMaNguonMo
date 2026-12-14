<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('makeup_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('schedule_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $table->date('original_date');
            $table->unsignedTinyInteger('original_start_period');
            $table->unsignedTinyInteger('original_end_period');
            $table->date('makeup_date');
            $table->unsignedTinyInteger('start_period');
            $table->unsignedTinyInteger('end_period');
            $table->string('room', 100);
            $table->string('reason', 1000);
            $table->string('status', 12)->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('makeup_requests');
    }
};
