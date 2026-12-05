<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * File Manager: pustaka berkas/video materi yang bisa dipakai ulang oleh banyak kursus.
 * Satu baris = satu file fisik di disk public. sha256 dipakai agar file yang isinya sama
 * tidak disimpan dua kali. Pemakaian dihitung dari course_lessons.file_url / video_url = path.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('title', 255);
            $table->string('original_name', 255);
            $table->string('path', 500)->unique();
            $table->string('kind', 20);              // video | dokumen | gambar | arsip | lainnya
            $table->string('extension', 16);
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->char('sha256', 64)->unique();
            $table->string('kategori', 120)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['kind', 'created_at']);
            $table->index('kategori');
            $table->index('title');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};
