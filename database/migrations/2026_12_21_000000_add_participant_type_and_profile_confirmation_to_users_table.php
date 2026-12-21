<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // internal = pegawai (data dari admin / migrasi MOOC lama), eksternal = daftar sendiri lewat form registrasi.
            $table->string('tipe_peserta', 10)->default('internal')->after('email')->index();
            // Nama instansi/organisasi asal untuk peserta eksternal.
            $table->string('instansi')->nullable()->after('unit_organisasi');
            // Kapan peserta terakhir mengonfirmasi data profilnya lewat pop up pembaruan profil.
            $table->timestamp('profile_confirmed_at')->nullable()->after('email_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['tipe_peserta']);
            $table->dropColumn(['tipe_peserta', 'instansi', 'profile_confirmed_at']);
        });
    }
};
