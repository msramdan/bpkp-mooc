<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Log notifikasi WhatsApp (terkirim, gagal, atau dilewati beserta alasannya). */
class WaMessage extends Model
{
    public const STATUSES = ['sent' => 'Terkirim', 'failed' => 'Gagal', 'skipped' => 'Dilewati'];

    protected $fillable = [
        'course_order_id', 'user_id', 'event', 'phone', 'message', 'status', 'error', 'provider_response', 'attempts', 'sent_at',
    ];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'attempts' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(CourseOrder::class, 'course_order_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
