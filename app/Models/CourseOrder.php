<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pembelian kursus berbayar oleh peserta. */
class CourseOrder extends Model
{
    use HasUuid;

    public const STATUSES = [
        'pending' => 'Menunggu pembayaran',
        'paid' => 'Lunas',
        'failed' => 'Gagal',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
    ];

    /** Bank Virtual Account yang bisa dipilih admin (kode => nama). */
    public const VA_BANKS = [
        'BNI' => 'BNI',
        'BRI' => 'BRI',
        'MANDIRI' => 'Mandiri',
        'BSI' => 'BSI',
        'BCA' => 'BCA',
        'PERMATA' => 'Permata',
        'BTN' => 'BTN',
        'CIMB' => 'CIMB Niaga',
    ];

    /** Status yang masih "memegang" slot pesanan aktif peserta untuk kursus itu. */
    public const ACTIVE = ['pending', 'paid'];

    protected $fillable = [
        'invoice', 'user_id', 'course_id', 'course_title', 'buyer_name', 'buyer_email', 'buyer_phone',
        'amount', 'status', 'gateway', 'gateway_mode', 'gateway_reference', 'payment_url', 'payment_method',
        'va_bank', 'va_number',
        'failure_reason', 'last_payload', 'active_key', 'course_enrollment_id', 'expires_at', 'paid_at', 'closed_at',
    ];

    protected $hidden = ['last_payload', 'active_key'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'last_payload' => 'array',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public static function activeKeyFor(int $userId, string $courseId): string
    {
        return $userId.':'.$courseId;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function waMessages(): HasMany
    {
        return $this->hasMany(WaMessage::class)->latest('id');
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(fn ($q) => $q->where('invoice', 'like', $like)
            ->orWhere('buyer_name', 'like', $like)
            ->orWhere('buyer_email', 'like', $like)
            ->orWhere('course_title', 'like', $like));
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /** Pending tetapi sudah lewat batas waktu (belum sempat ditandai kedaluwarsa). */
    public function isOverdue(): bool
    {
        return $this->status === 'pending' && $this->expires_at && $this->expires_at->isPast();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Singkatan 3-4 huruf untuk monogram bank. */
    public static function bankShort(?string $code): string
    {
        return match ($code) {
            'MANDIRI' => 'MDR',
            'PERMATA' => 'PMT',
            null, '' => 'VA',
            default => substr($code, 0, 4),
        };
    }

    public function vaBankLabel(): ?string
    {
        return $this->va_bank ? (self::VA_BANKS[$this->va_bank] ?? $this->va_bank) : null;
    }

    /** Nomor VA dikelompokkan 4 digit agar mudah dibaca. */
    public function vaNumberFormatted(): ?string
    {
        return $this->va_number ? trim(chunk_split($this->va_number, 4, ' ')) : null;
    }

    public function amountLabel(): string
    {
        return 'Rp '.number_format($this->amount, 0, ',', '.');
    }
}
