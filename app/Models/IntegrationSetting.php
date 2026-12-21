<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengaturan integrasi pihak ketiga (satu baris per jenis).
 * Kredensial (token / secret) disimpan terenkripsi dan tidak pernah dikirim balik ke browser.
 */
class IntegrationSetting extends Model
{
    public const PAYMENT = 'payment';

    public const WHATSAPP = 'whatsapp';

    public const TURNSTILE = 'turnstile';

    public const GOOGLE_LOGIN = 'google_login';

    public const MODES = [
        'simulator' => 'Simulasi (tanpa penyedia)',
        'sandbox' => 'Sandbox / uji coba penyedia',
        'production' => 'Produksi',
    ];

    protected $fillable = [
        'type', 'is_enabled', 'mode', 'provider', 'base_url', 'credentials', 'options',
        'last_tested_at', 'last_test_ok', 'last_test_message', 'updated_by',
    ];

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'credentials' => 'encrypted:array',
            'options' => 'array',
            'last_tested_at' => 'datetime',
            'last_test_ok' => 'boolean',
        ];
    }

    /** Baris pengaturan untuk jenis tertentu; dibuat dengan nilai bawaan bila belum ada. */
    public static function for(string $type): self
    {
        return static::query()->firstOrCreate(['type' => $type], [
            'is_enabled' => false,
            'mode' => 'simulator',
            'options' => static::defaultOptions($type),
        ]);
    }

    public static function defaultOptions(string $type): array
    {
        return match ($type) {
            self::PAYMENT => [
                'charge_path' => '/charges',
                'response_url_key' => 'payment_url',
                'response_reference_key' => 'reference',
                'signature_header' => 'X-Callback-Signature',
                'expiry_minutes' => 60 * 24,
                'va_banks' => ['BNI', 'BRI', 'MANDIRI', 'BSI'],
                'response_va_key' => 'va_number',
            ],
            self::WHATSAPP => [
                'send_path' => '',
                'auth_header' => 'Authorization',
                'auth_prefix' => 'Bearer ',
                'phone_field' => 'phone',
                'message_field' => 'message',
                'sender' => '',
                'template_paid' => "Halo {nama},\n\nTerima kasih, pembayaran Anda untuk kursus *{kursus}* telah kami terima.\n\nNo. invoice: {invoice}\nNominal: {nominal}\nTanggal: {tanggal}\n\nAnda sudah terdaftar dan dapat mulai belajar melalui tautan berikut:\n{link}\n\nSelamat belajar!\nSalam hangat,\nTim {aplikasi}",
            ],
            self::TURNSTILE => ['site_key' => ''],
            self::GOOGLE_LOGIN => ['client_id' => '', 'allow_registration' => true],
            default => [],
        };
    }

    public function option(string $key, mixed $default = null): mixed
    {
        $options = array_merge(static::defaultOptions($this->type), (array) $this->options);

        return $options[$key] ?? $default;
    }

    /** Bank Virtual Account yang diaktifkan admin (kode => nama), urut sesuai daftar bawaan. */
    public function vaBanks(): array
    {
        $enabled = array_map('strval', (array) $this->option('va_banks', []));

        return array_filter(CourseOrder::VA_BANKS, fn ($code) => in_array($code, $enabled, true), ARRAY_FILTER_USE_KEY);
    }

    public function credential(string $key): ?string
    {
        $value = ((array) $this->credentials)[$key] ?? null;

        return filled($value) ? (string) $value : null;
    }

    /** Siap dipakai: aktif dan (mode simulasi atau URL + token sudah diisi). */
    public function isReady(): bool
    {
        if (! $this->is_enabled) {
            return false;
        }

        return $this->mode === 'simulator' || (filled($this->base_url) && filled($this->credential('token')));
    }

    /** Token disamarkan untuk tampilan: hanya 4 karakter terakhir. */
    public function maskedCredential(string $key): ?string
    {
        $value = $this->credential($key);
        if ($value === null) {
            return null;
        }

        return str_repeat('•', 8).mb_substr($value, -4);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
