<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_weights', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_offering_id')->constrained()->cascadeOnDelete();
            $table->string('semester', 50);
            $table->unsignedTinyInteger('midterm_share');
            $table->unique(['course_offering_id', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_weights');
    }
};
