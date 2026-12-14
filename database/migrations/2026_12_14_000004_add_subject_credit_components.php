<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table): void {
            $table->unsignedTinyInteger('theory_credits')->nullable();
            $table->unsignedTinyInteger('practice_credits')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subjects', fn (Blueprint $table) => $table->dropColumn(['theory_credits', 'practice_credits']));
    }
};
