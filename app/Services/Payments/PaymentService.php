<?php

namespace App\Services\Payments;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseOrder;
use App\Models\IntegrationSetting;
use App\Models\User;
use App\Services\Exceptions\CheckoutException;
use App\Services\LearningProgressService;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PaymentService
{
    public function __construct(
        private readonly LearningProgressService $learning,
        private readonly WhatsAppNotifier $whatsApp,
    ) {}

    public function setting(): IntegrationSetting
    {
        return IntegrationSetting::for(IntegrationSetting::PAYMENT);
    }

    public function gateway(IntegrationSetting $setting): PaymentGateway
    {
        return $setting->mode === 'simulator' ? new SimulatorPaymentGateway : new HttpPaymentGateway;
    }

    /**
     * Buat (atau lanjutkan) pesanan untuk kursus berbayar.
     * Aman terhadap klik ganda / tab paralel: satu pesanan aktif per peserta per kursus.
     *
     * @throws CheckoutException
     */
    public function checkout(User $user, Course $course, ?string $bank = null): CourseOrder
    {
        if (! $course->is_published) {
            throw new CheckoutException('unpublished', __('Kursus ini belum dipublikasikan.'));
        }
        if (! $course->requiresPayment()) {
            throw new CheckoutException('free', __('Kursus ini gratis, silakan daftar langsung dari katalog.'));
        }
        if ($this->isEnrolled($user, $course)) {
            throw new CheckoutException('enrolled', __('Anda sudah terdaftar di kursus ini.'));
        }

        $setting = $this->setting();
        if (! $setting->isReady()) {
            throw new CheckoutException('gateway_off', __('Pembayaran online sedang tidak tersedia. Silakan coba lagi nanti atau hubungi admin.'));
        }

        $banks = $setting->vaBanks();
        if ($bank === null || ! array_key_exists($bank, $banks)) {
            throw new CheckoutException('bank', __('Pilih bank Virtual Account yang tersedia.'));
        }

        $this->expireStale($user->id, $course->id);
        $key = CourseOrder::activeKeyFor($user->id, $course->id);

        $order = DB::transaction(function () use ($user, $course, $setting, $key, $bank): CourseOrder {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $active = CourseOrder::query()->where('active_key', $key)->lockForUpdate()->first();
            if ($active?->status === 'paid') {
                throw new CheckoutException('paid', __('Kursus ini sudah Anda beli.'));
            }
            if ($active) {
                return $active;
            }

            try {
                return CourseOrder::query()->create([
                    'invoice' => $this->newInvoice(),
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'course_title' => $course->judul,
                    'buyer_name' => $user->name,
                    'buyer_email' => $user->email,
                    'buyer_phone' => WhatsAppNotifier::normalizePhone($user->phone),
                    'amount' => (int) $course->price,
                    'status' => 'pending',
                    'gateway' => $setting->provider ?: ($setting->mode === 'simulator' ? 'Simulator' : 'Payment Gateway'),
                    'gateway_mode' => $setting->mode,
                    'va_bank' => $bank,
                    'active_key' => $key,
                    'expires_at' => now()->addMinutes(max(15, (int) $setting->option('expiry_minutes', 1440))),
                ]);
            } catch (UniqueConstraintViolationException) {
                return CourseOrder::query()->where('active_key', $key)->firstOrFail();
            }
        });

        // Hanya pemanggil yang membuat pesanan yang meminta tagihan: klik ganda tidak membuat VA ganda.
        if ($order->wasRecentlyCreated) {
            $this->requestCharge($order, $setting);
        }

        return $order->refresh();
    }

    /** Minta URL pembayaran ke penyedia. Bila gagal, pesanan ditandai gagal agar peserta bisa mencoba lagi. */
    private function requestCharge(CourseOrder $order, IntegrationSetting $setting): void
    {
        try {
            $charge = $this->gateway($setting)->createCharge($order, $setting);
        } catch (Throwable $e) {
            Log::warning('Payment gateway charge failed', ['invoice' => $order->invoice, 'error' => $e->getMessage()]);
            $this->close($order, 'failed', __('Gagal membuat tagihan di payment gateway.'));

            throw new CheckoutException('gateway_error', __('Payment gateway sedang bermasalah. Silakan coba beberapa saat lagi.'));
        }

        $order->forceFill([
            'payment_url' => $charge->paymentUrl,
            'va_number' => $charge->vaNumber,
            'payment_method' => 'Virtual Account '.$order->vaBankLabel(),
            'gateway_reference' => $charge->reference,
            'expires_at' => $charge->expiresAt ?? $order->expires_at,
        ])->save();
    }

    /**
     * Terapkan status dari penyedia. Idempoten: callback ganda tidak menggandakan enroll / WA.
     */
    public function applyNotification(PaymentNotification $notification): ?CourseOrder
    {
        $becamePaid = false;

        $order = DB::transaction(function () use ($notification, &$becamePaid): ?CourseOrder {
            $order = CourseOrder::query()->where('invoice', $notification->invoice)->lockForUpdate()->first();
            if (! $order) {
                return null;
            }

            $order->last_payload = $notification->raw ?: null;
            if ($notification->reference) {
                $order->gateway_reference = $notification->reference;
            }

            if ($order->status === 'paid') {
                $order->save();

                return $order; // sudah lunas: abaikan notifikasi berikutnya
            }

            if ($notification->status === PaymentNotification::PAID) {
                if ($notification->amount !== null && $notification->amount !== $order->amount) {
                    $order->failure_reason = __('Nominal dibayar (:paid) tidak sama dengan tagihan.', ['paid' => 'Rp '.number_format($notification->amount, 0, ',', '.')]);
                    $order->save();
                    Log::warning('Payment amount mismatch', ['invoice' => $order->invoice, 'paid' => $notification->amount, 'expected' => $order->amount]);

                    return $order;
                }

                $this->markPaid($order, $notification);
                $becamePaid = true;

                return $order;
            }

            if ($order->status === 'pending' && in_array($notification->status, [PaymentNotification::FAILED, PaymentNotification::EXPIRED], true)) {
                $order->save();
                $this->close($order, $notification->status, $notification->status === PaymentNotification::FAILED ? __('Pembayaran ditolak / dibatalkan oleh penyedia.') : null);

                return $order;
            }

            $order->save();

            return $order;
        });

        if ($becamePaid && $order) {
            $this->whatsApp->purchasePaid($order->fresh());
        }

        return $order;
    }

    private function markPaid(CourseOrder $order, PaymentNotification $notification): void
    {
        $key = $order->user_id && $order->course_id ? CourseOrder::activeKeyFor($order->user_id, $order->course_id) : null;
        $note = null;

        if ($key !== null) {
            $holder = CourseOrder::query()->where('active_key', $key)->whereKeyNot($order->id)->lockForUpdate()->first();
            if ($holder?->status === 'paid') {
                // Pembayaran ganda (mis. dua tagihan lama sama-sama dibayar): catat untuk refund manual.
                $key = null;
                $note = __('Pembayaran ganda: kursus sudah lunas di :inv. Perlu pengembalian dana manual.', ['inv' => $holder->invoice]);
            } elseif ($holder) {
                $this->close($holder, 'cancelled', __('Digantikan oleh pembayaran :inv.', ['inv' => $order->invoice]));
            }
        }

        $enrollmentId = null;
        $course = $order->course_id ? Course::query()->find($order->course_id) : null;
        $user = $order->user_id ? User::query()->find($order->user_id) : null;
        if ($course && $user) {
            $enrollmentId = $this->enrollPaid($user, $course)->id;
        } elseif (! $course) {
            $note ??= __('Kursus sudah dihapus; peserta perlu dihubungi.');
        }

        $order->forceFill([
            'status' => 'paid',
            'paid_at' => now(),
            'closed_at' => null,
            'active_key' => $key,
            'payment_method' => $notification->method ?? $order->payment_method,
            'course_enrollment_id' => $enrollmentId,
            'failure_reason' => $note,
        ])->save();
    }

    /** Pembayaran sah tetap memberi akses walau kursus kemudian disembunyikan. */
    private function enrollPaid(User $user, Course $course): CourseEnrollment
    {
        if ($course->is_published) {
            return $this->learning->enroll($user, $course);
        }

        return CourseEnrollment::query()->firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['progress' => 0, 'modul_selesai' => 0, 'status' => 'Berlangsung', 'enrolled_at' => now()],
        );
    }

    public function cancel(CourseOrder $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $locked = CourseOrder::query()->whereKey($order->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'pending') {
                return false;
            }
            $this->close($locked, 'cancelled', __('Dibatalkan oleh peserta.'));

            return true;
        });
    }

    /** Tandai pesanan pending yang lewat batas waktu sebagai kedaluwarsa. */
    public function expireStale(?int $userId = null, ?string $courseId = null): int
    {
        return CourseOrder::query()
            ->where('status', 'pending')
            ->where('expires_at', '<', now())
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->update(['status' => 'expired', 'active_key' => null, 'closed_at' => now(), 'updated_at' => now()]);
    }

    public function isEnrolled(User $user, Course $course): bool
    {
        return CourseEnrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->exists();
    }

    private function close(CourseOrder $order, string $status, ?string $reason = null): void
    {
        $order->forceFill([
            'status' => $status,
            'active_key' => null,
            'closed_at' => now(),
            'failure_reason' => $reason ?? $order->failure_reason,
        ])->save();
    }

    private function newInvoice(): string
    {
        do {
            $invoice = 'MOOC-'.now()->format('ymd').'-'.strtoupper(Str::random(6));
        } while (CourseOrder::query()->where('invoice', $invoice)->exists());

        return $invoice;
    }
}
