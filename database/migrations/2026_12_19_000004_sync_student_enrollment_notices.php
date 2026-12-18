<?php

use App\Services\EnrollmentNotices;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_notices', function (Blueprint $table) {
            $table->string('notice_type', 16)->nullable();
            $table->unique(['student_id', 'course_offering_id', 'notice_type'], 'student_offering_notice');
        });

        DB::table('student_notices')->whereNotNull('course_offering_id')
            ->whereNull('student_id')->where('title', 'like', 'Lịch học bù: %')
            ->where('body', 'like', 'Buổi ngày %Học bù ngày %')->update(['notice_type' => 'makeup']);

        EnrollmentNotices::backfill();
    }

    public function down(): void
    {
        DB::table('student_notices')->where('notice_type', 'enrollment')->delete();
        Schema::table('student_notices', function (Blueprint $table) {
            $table->dropUnique('student_offering_notice');
            $table->dropColumn('notice_type');
        });
    }
};
