<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_days', function (Blueprint $table): void {
            $table->unsignedTinyInteger('day_of_week')->primary();
        });
        DB::table('schedule_days')->insert(array_map(fn ($day) => ['day_of_week' => $day], range(2, 8)));
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_days');
    }
};
