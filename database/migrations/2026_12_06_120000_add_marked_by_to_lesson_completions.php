<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda progres manual oleh admin: completion yang diisi admin menyimpan siapa yang menandai,
 * sehingga bisa dibedakan dari aktivitas yang benar-benar diselesaikan peserta (dan bisa dibatalkan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_completions', function (Blueprint $table) {
            $table->foreignId('marked_by')->nullable()->after('completed_at')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lesson_completions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('marked_by');
        });
    }
};
