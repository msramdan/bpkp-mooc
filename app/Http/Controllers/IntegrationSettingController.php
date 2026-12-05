<?php

namespace App\Http\Controllers;

use App\Models\CourseOrder;
use App\Models\IntegrationSetting;
use App\Models\WaMessage;
use App\Services\Payments\PaymentService;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Menu Integrasi: Payment Gateway & WA Gateway (kerangka generik, bisa on/off). */
class IntegrationSettingController extends Controller
{
    private const SECRETS = [
        IntegrationSetting::PAYMENT => ['token', 'callback_secret', 'merchant_id'],
        IntegrationSetting::WHATSAPP => ['token'],
    ];

    public function payment(): View
    {
        $setting = IntegrationSetting::for(IntegrationSetting::PAYMENT);
        $since = now()->subDays(30);

        return view('integrations.payment', [
            'setting' => $setting,
            'callbackUrl' => route('payments.callback'),
            'stats' => [
                'paid' => CourseOrder::query()->where('status', 'paid')->where('paid_at', '>=', $since)->count(),
                'revenue' => (int) CourseOrder::query()->where('status', 'paid')->where('paid_at', '>=', $since)->sum('amount'),
                'pending' => CourseOrder::query()->where('status', 'pending')->count(),
            ],
        ]);
    }

    public function wa(): View
    {
        $setting = IntegrationSetting::for(IntegrationSetting::WHATSAPP);

        return view('integrations.wa', [
            'setting' => $setting,
            'placeholders' => WhatsAppNotifier::PLACEHOLDERS,
            'recent' => WaMessage::query()->latest('id')->limit(8)->get(),
            'stats' => WaMessage::query()->where('created_at', '>=', now()->subDays(30))
                ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function update(Request $request, string $type): RedirectResponse
    {
        $setting = IntegrationSetting::for($type);
        $isPayment = $type === IntegrationSetting::PAYMENT;

        $rules = [
            'is_enabled' => ['boolean'],
            'mode' => ['required', Rule::in(array_keys(IntegrationSetting::MODES))],
            'provider' => ['nullable', 'string', 'max:60'],
            'base_url' => ['nullable', 'url:http,https', 'max:500'],
            'credentials' => ['array'],
            'credentials.*' => ['nullable', 'string', 'max:500'],
            'clear' => ['array'],
            'clear.*' => [Rule::in(self::SECRETS[$type])],
        ];
        $rules += $isPayment ? [
            'options.charge_path' => ['nullable', 'string', 'max:120', 'regex:#^[\w\-/.{}]*$#'],
            'options.response_url_key' => ['required', 'string', 'max:60', 'regex:/^[\w.]+$/'],
            'options.response_reference_key' => ['required', 'string', 'max:60', 'regex:/^[\w.]+$/'],
            'options.signature_header' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9\-]+$/'],
            'options.expiry_minutes' => ['required', 'integer', 'min:15', 'max:10080'],
            'options.response_va_key' => ['required', 'string', 'max:60', 'regex:/^[\w.]+$/'],
            'options.va_banks' => ['required', 'array', 'min:1'],
            'options.va_banks.*' => ['string', Rule::in(array_keys(CourseOrder::VA_BANKS))],
        ] : [
            'options.send_path' => ['nullable', 'string', 'max:120', 'regex:#^[\w\-/.{}]*$#'],
            'options.auth_header' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9\-]+$/'],
            'options.auth_prefix' => ['nullable', 'string', 'max:30'],
            'options.phone_field' => ['required', 'string', 'max:40', 'regex:/^[\w.]+$/'],
            'options.message_field' => ['required', 'string', 'max:40', 'regex:/^[\w.]+$/'],
            'options.sender' => ['nullable', 'string', 'max:40'],
            'options.template_paid' => ['required', 'string', 'max:2000'],
        ];

        $data = $request->validate($rules, [], [
            'base_url' => 'Base URL',
            'options.expiry_minutes' => 'batas waktu bayar',
            'options.template_paid' => 'template pesan',
            'options.va_banks' => 'bank Virtual Account',
        ]);
        if (isset($data['options']['va_banks'])) {
            $data['options']['va_banks'] = array_values(array_unique($data['options']['va_banks']));
        }

        // Rahasia: kosong = tidak diubah; centang "hapus" = dikosongkan.
        $credentials = (array) $setting->credentials;
        foreach (self::SECRETS[$type] as $key) {
            if (in_array($key, $data['clear'] ?? [], true)) {
                unset($credentials[$key]);
            } elseif (filled($data['credentials'][$key] ?? null)) {
                $credentials[$key] = trim($data['credentials'][$key]);
            }
        }

        $enabled = $request->boolean('is_enabled');
        if ($enabled && $data['mode'] !== 'simulator') {
            $missing = [];
            if (blank($data['base_url'] ?? null)) {
                $missing['base_url'] = __('Base URL wajib diisi untuk mode :mode.', ['mode' => $data['mode']]);
            }
            if (blank($credentials['token'] ?? null)) {
                $missing['credentials.token'] = __('Token / API key wajib diisi untuk mode :mode.', ['mode' => $data['mode']]);
            }
            if ($isPayment && blank($credentials['callback_secret'] ?? null)) {
                $missing['credentials.callback_secret'] = __('Callback secret wajib diisi agar notifikasi pembayaran bisa diverifikasi.');
            }
            if ($missing) {
                throw ValidationException::withMessages($missing);
            }
        }

        $setting->fill([
            'is_enabled' => $enabled,
            'mode' => $data['mode'],
            'provider' => $data['provider'] ?? null,
            'base_url' => $data['base_url'] ?? null,
            'credentials' => $credentials ?: null,
            'options' => array_merge((array) $setting->options, array_map(fn ($v) => $v ?? '', $data['options'] ?? [])),
            'updated_by' => $request->user()->id,
        ])->save();

        activity()->performedOn($setting)->causedBy($request->user())
            ->withProperties(['type' => $type, 'enabled' => $enabled, 'mode' => $data['mode']])
            ->log('Mengubah pengaturan integrasi '.$type);

        return back()->with('success', __('Pengaturan disimpan.'));
    }

    public function toggle(Request $request, string $type): RedirectResponse
    {
        $setting = IntegrationSetting::for($type);
        $enable = ! $setting->is_enabled;

        if ($enable && $setting->mode !== 'simulator' && (blank($setting->base_url) || $setting->credential('token') === null)) {
            return back()->with('error', __('Lengkapi Base URL dan token sebelum mengaktifkan.'));
        }

        $setting->forceFill(['is_enabled' => $enable, 'updated_by' => $request->user()->id])->save();
        activity()->performedOn($setting)->causedBy($request->user())->log(($enable ? 'Mengaktifkan' : 'Menonaktifkan').' integrasi '.$type);

        return back()->with('success', $enable ? __('Integrasi diaktifkan.') : __('Integrasi dinonaktifkan.'));
    }

    public function testPayment(Request $request, PaymentService $payments): RedirectResponse
    {
        $setting = $payments->setting();
        $result = $payments->gateway($setting)->testConnection($setting);
        $setting->forceFill(['last_tested_at' => now(), 'last_test_ok' => $result['ok'], 'last_test_message' => mb_substr($result['message'], 0, 255)])->save();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function testWa(Request $request, WhatsAppNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'test_phone' => ['required', 'string', 'max:20'],
        ], [], ['test_phone' => 'nomor tujuan']);

        if (WhatsAppNotifier::normalizePhone($data['test_phone']) === null) {
            throw ValidationException::withMessages(['test_phone' => __('Nomor WhatsApp tidak valid. Contoh: 081234567890.')]);
        }

        $message = __('Ini pesan uji dari :app. Jika pesan ini sampai, WA gateway sudah tersambung dengan benar.', ['app' => config('app.name')]);
        $log = $notifier->sendTest($data['test_phone'], $message, $request->user()->id);

        $setting = IntegrationSetting::for(IntegrationSetting::WHATSAPP);
        $setting->forceFill([
            'last_tested_at' => now(),
            'last_test_ok' => $log->status === 'sent',
            'last_test_message' => $log->status === 'sent' ? __('Pesan uji terkirim ke :phone', ['phone' => $log->phone]) : mb_substr((string) $log->error, 0, 255),
        ])->save();

        return back()->with($log->status === 'sent' ? 'success' : 'error', $setting->last_test_message);
    }
}
