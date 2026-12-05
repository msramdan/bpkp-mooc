<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soal acak dari bank soal per aktivitas kursus:
 * - course_lessons: jumlah soal yang dipakai (null = semua), acak urutan soal, acak pilihan jawaban.
 * - survey_question_sets: set soal + urutan pilihan yang DIKUNCI per peserta per percobaan,
 *   dibuat saat peserta membuka aktivitas. Refresh halaman tidak mengocok ulang.
 * - survey_responses.question_ids / option_order: salinan set yang benar-benar dikerjakan,
 *   dipakai penilaian & rekap (null = semua soal, perilaku lama).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_lessons', function (Blueprint $table): void {
            $table->unsignedSmallInteger('question_count')->nullable()->after('attempt_score_policy');
            $table->boolean('shuffle_questions')->default(false)->after('question_count');
            $table->boolean('shuffle_options')->default(false)->after('shuffle_questions');
        });

        Schema::create('survey_question_sets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_lesson_id')->constrained('course_lessons')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt_number');
            $table->json('question_ids');
            $table->json('option_order')->nullable();
            $table->timestamps();

            // Penjaga race condition: satu set per peserta per percobaan.
            $table->unique(['course_lesson_id', 'user_id', 'attempt_number'], 'sqs_lesson_user_attempt_unique');
        });

        Schema::table('survey_responses', function (Blueprint $table): void {
            $table->json('question_ids')->nullable()->after('attempt_number');
            $table->json('option_order')->nullable()->after('question_ids');
        });
    }

    public function down(): void
    {
        Schema::table('survey_responses', function (Blueprint $table): void {
            $table->dropColumn(['question_ids', 'option_order']);
        });
        Schema::dropIfExists('survey_question_sets');
        Schema::table('course_lessons', function (Blueprint $table): void {
            $table->dropColumn(['question_count', 'shuffle_questions', 'shuffle_options']);
        });
    }
};
