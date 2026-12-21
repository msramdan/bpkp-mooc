<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            // Kelompok batch: semua hasil duplikasi menunjuk ke kursus induk (batch 1).
            $table->char('parent_course_id', 36)->nullable()->after('id')->index();
            $table->unsignedSmallInteger('batch')->nullable()->after('parent_course_id');
            $table->foreign('parent_course_id')->references('id')->on('courses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropForeign(['parent_course_id']);
            $table->dropIndex(['parent_course_id']);
            $table->dropColumn(['parent_course_id', 'batch']);
        });
    }
};
