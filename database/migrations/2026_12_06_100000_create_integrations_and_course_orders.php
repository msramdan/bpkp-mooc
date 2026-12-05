<?php

use App\Support\Roles;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Integrasi (payment gateway & WA gateway), kursus berbayar, dan riwayat pembelian.
 * Spesifikasi API penyedia belum ada: kredensial disimpan generik (URL + token + rahasia webhook).
 */
return new class extends Migration
{
    private const PERMISSIONS = ['integration manage', 'course order view', 'finance report view'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable()->after('email'); // nomor WhatsApp
        });

        Schema::table('courses', function (Blueprint $table): void {
            $table->boolean('is_paid')->default(false)->after('is_published');
            $table->unsignedBigInteger('price')->default(0)->after('is_paid'); // Rupiah, tanpa desimal
        });

        Schema::create('integration_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20)->unique();                // payment | whatsapp
            $table->boolean('is_enabled')->default(false);
            $table->string('mode', 20)->default('simulator');    // simulator | sandbox | production
            $table->string('provider', 60)->nullable();          // nama penyedia (bebas)
            $table->string('base_url', 500)->nullable();
            $table->text('credentials')->nullable();             // terenkripsi: token, secret, merchant id
            $table->json('options')->nullable();                 // path endpoint, nama field, template pesan
            $table->timestamp('last_tested_at')->nullable();
            $table->boolean('last_test_ok')->nullable();
            $table->string('last_test_message', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('course_orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('invoice', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('course_id')->nullable()->constrained('courses')->nullOnDelete();
            // Salinan data saat beli: riwayat tetap utuh walau kursus/user berubah atau dihapus.
            $table->string('course_title', 255);
            $table->string('buyer_name', 255);
            $table->string('buyer_email', 255)->nullable();
            $table->string('buyer_phone', 20)->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('pending')->index(); // pending | paid | failed | expired | cancelled
            $table->string('gateway', 30)->nullable();
            $table->string('gateway_mode', 20)->nullable();
            $table->string('gateway_reference', 120)->nullable()->index();
            $table->string('payment_url', 2048)->nullable();
            $table->string('payment_method', 60)->nullable();
            $table->string('va_bank', 30)->nullable();     // kode bank Virtual Account (BNI, BRI, ...)
            $table->string('va_number', 40)->nullable();   // nomor Virtual Account dari penyedia
            $table->string('failure_reason', 255)->nullable();
            $table->json('last_payload')->nullable();
            // Satu pesanan aktif (pending/lunas) per peserta per kursus. Null = tidak aktif.
            $table->string('active_key', 80)->nullable()->unique();
            $table->foreignUuid('course_enrollment_id')->nullable()->constrained('course_enrollments')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('closed_at')->nullable(); // gagal / kedaluwarsa / dibatalkan
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['course_id', 'status']);
            $table->index(['status', 'paid_at']); // laporan keuangan
        });

        Schema::create('wa_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('course_order_id')->nullable()->constrained('course_orders')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 40);                 // purchase_paid | test
            $table->string('phone', 20)->nullable();
            $table->text('message');
            $table->string('status', 20);                // sent | failed | skipped
            $table->string('error', 255)->nullable();
            $table->text('provider_response')->nullable();
            $table->unsignedSmallInteger('attempts')->default(1);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['course_order_id', 'created_at']);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        Role::query()->where('name', Roles::SUPER_ADMIN)->where('guard_name', 'web')->first()
            ?->givePermissionTo(self::PERMISSIONS);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_messages');
        Schema::dropIfExists('course_orders');
        Schema::dropIfExists('integration_settings');
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn(['is_paid', 'price']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('phone'));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::query()->whereIn('name', self::PERMISSIONS)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
