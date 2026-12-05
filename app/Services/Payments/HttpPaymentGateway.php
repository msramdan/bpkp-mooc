<?php

namespace App\Services\Payments;

use App\Models\CourseOrder;
use App\Models\IntegrationSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Driver generik REST (spesifikasi penyedia belum final).
 *
 * Request tagihan: POST {base_url}{charge_path} JSON, header Authorization: Bearer {token}.
 * Callback: body JSON berisi invoice + status + amount, ditandatangani HMAC-SHA256
 * dari raw body memakai "callback secret" pada header {signature_header}.
 * Nama field respons dapat diatur (response_url_key, response_reference_key).
 */
class HttpPaymentGateway implements PaymentGateway
{
    public function createCharge(CourseOrder $order, IntegrationSetting $setting): PaymentCharge
    {
        $payload = [
            'invoice' => $order->invoice,
            'amount' => $order->amount,
            'currency' => 'IDR',
            'payment_method' => 'virtual_account',
            'bank' => $order->va_bank,
            'merchant_id' => $setting->credential('merchant_id'),
            'description' => 'Pembelian kursus: '.$order->course_title,
            'customer' => [
                'name' => $order->buyer_name,
                'email' => $order->buyer_email,
                'phone' => $order->buyer_phone,
            ],
            'item' => ['id' => $order->course_id, 'name' => $order->course_title, 'price' => $order->amount, 'quantity' => 1],
            'callback_url' => route('payments.callback'),
            'return_url' => route('peserta.pembelian.show', $order),
            'expires_at' => $order->expires_at?->toIso8601String(),
        ];

        try {
            $response = $this->client($setting)->post($this->url($setting, (string) $setting->option('charge_path')), array_filter($payload, fn ($v) => $v !== null));
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak dapat terhubung ke payment gateway.', previous: $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Payment gateway menolak permintaan (HTTP '.$response->status().').');
        }

        $data = (array) $response->json();
        $url = data_get($data, (string) $setting->option('response_url_key'));
        $url = is_string($url) && preg_match('#^https?://#i', $url) ? $url : null;
        $va = data_get($data, (string) $setting->option('response_va_key'));
        $va = is_scalar($va) ? preg_replace('/\D+/', '', (string) $va) : '';
        $va = strlen($va) >= 6 && strlen($va) <= 40 ? $va : null;

        if ($url === null && $va === null) {
            throw new RuntimeException('Respons payment gateway tidak berisi nomor VA maupun URL pembayaran.');
        }

        $expires = data_get($data, 'expires_at') ?? data_get($data, 'data.expires_at');

        return new PaymentCharge(
            reference: ($ref = data_get($data, (string) $setting->option('response_reference_key'))) !== null ? (string) $ref : null,
            paymentUrl: $url,
            expiresAt: is_string($expires) ? rescue(fn () => Carbon::parse($expires), null, false) : null,
            raw: $data,
            vaNumber: $va,
        );
    }

    public function parseCallback(Request $request, IntegrationSetting $setting): PaymentNotification
    {
        $secret = $setting->credential('callback_secret');
        if ($secret === null) {
            throw new InvalidCallbackException('Callback secret belum diatur.');
        }

        $signature = (string) $request->header((string) $setting->option('signature_header'), '');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);
        if ($signature === '' || ! hash_equals($expected, strtolower($signature))) {
            throw new InvalidCallbackException('Tanda tangan callback tidak valid.');
        }

        $data = (array) $request->json()->all();
        $invoice = data_get($data, 'invoice') ?? data_get($data, 'order_id') ?? data_get($data, 'data.invoice');
        if (! is_string($invoice) || $invoice === '') {
            throw new InvalidCallbackException('Callback tidak berisi nomor invoice.');
        }

        $amount = data_get($data, 'amount') ?? data_get($data, 'gross_amount') ?? data_get($data, 'data.amount');

        return new PaymentNotification(
            invoice: $invoice,
            status: PaymentNotification::mapStatus(data_get($data, 'status') ?? data_get($data, 'transaction_status') ?? data_get($data, 'data.status')),
            amount: is_numeric($amount) ? (int) round((float) $amount) : null,
            reference: ($ref = data_get($data, 'reference') ?? data_get($data, 'transaction_id')) !== null ? (string) $ref : null,
            method: ($m = data_get($data, 'payment_method') ?? data_get($data, 'payment_type')) !== null ? mb_substr((string) $m, 0, 60) : null,
            raw: $data,
        );
    }

    public function testConnection(IntegrationSetting $setting): array
    {
        if (blank($setting->base_url) || $setting->credential('token') === null) {
            return ['ok' => false, 'message' => __('Base URL dan token wajib diisi.')];
        }

        try {
            $response = $this->client($setting)->timeout(8)->get($this->url($setting, ''));
        } catch (ConnectionException) {
            return ['ok' => false, 'message' => __('Server penyedia tidak dapat dihubungi.')];
        }

        if (in_array($response->status(), [401, 403], true)) {
            return ['ok' => false, 'message' => __('Terhubung, tetapi token ditolak (HTTP :code).', ['code' => $response->status()])];
        }

        return $response->serverError()
            ? ['ok' => false, 'message' => __('Server penyedia error (HTTP :code).', ['code' => $response->status()])]
            : ['ok' => true, 'message' => __('Terhubung (HTTP :code).', ['code' => $response->status()])];
    }

    private function client(IntegrationSetting $setting)
    {
        return Http::acceptJson()->asJson()->timeout(15)->withToken((string) $setting->credential('token'));
    }

    private function url(IntegrationSetting $setting, string $path): string
    {
        return rtrim((string) $setting->base_url, '/').($path !== '' ? '/'.ltrim($path, '/') : '');
    }
}
