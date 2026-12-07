<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();

            $table->foreignId('major_id')
                ->constrained('majors')
                ->restrictOnDelete();

            $table->string('subject_code', 20)->unique();
            $table->string('subject_name', 150);
            $table->unsignedTinyInteger('credits')->default(3);
            $table->text('description')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
