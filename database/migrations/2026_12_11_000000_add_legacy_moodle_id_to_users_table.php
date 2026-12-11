<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // ID user di MOOC lama (Moodle), agar import user bisa diulang tanpa duplikasi.
            $table->unsignedBigInteger('legacy_moodle_id')->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['legacy_moodle_id']);
            $table->dropColumn('legacy_moodle_id');
        });
    }
};
