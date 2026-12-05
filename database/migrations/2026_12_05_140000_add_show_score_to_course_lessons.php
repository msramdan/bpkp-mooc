<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Admin menentukan apakah nilai soal/kuesioner ditampilkan ke peserta setelah selesai.
        // Default tampil agar perilaku aktivitas lama tidak berubah.
        Schema::table('course_lessons', function (Blueprint $table) {
            $table->boolean('show_score')->default(true)->after('shuffle_options');
        });
    }

    public function down(): void
    {
        Schema::table('course_lessons', function (Blueprint $table) {
            $table->dropColumn('show_score');
        });
    }
};
