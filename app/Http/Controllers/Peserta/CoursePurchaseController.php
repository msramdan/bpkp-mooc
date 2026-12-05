<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseOrder;
use App\Models\IntegrationSetting;
use App\Services\Exceptions\CheckoutException;
use App\Services\Payments\PaymentNotification;
use App\Services\Payments\PaymentService;
use App\Services\WhatsApp\WhatsAppNotifier;
use App\Support\PesertaAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Pembelian kursus berbayar oleh peserta: checkout, status, riwayat, dan simulasi bayar. */
class CoursePurchaseController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(Request $request): View
    {
        $user = PesertaAccess::user();
        $this->payments->expireStale($user->id);

        $orders = CourseOrder::query()
            ->where('user_id', $user->id)
            ->with('course:id,judul,thumbnail,kategori')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $totals = CourseOrder::query()->where('user_id', $user->id)
            ->selectRaw("COUNT(*) as orders, SUM(status = 'paid') as paid, SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as spent, SUM(status = 'pending') as pending")
            ->first();

        return view('peserta.pembelian.index', compact('orders', 'totals'));
    }

    public function checkout(Course $course): View|RedirectResponse
    {
        $user = PesertaAccess::user();

        if (! $course->is_published) {
            return to_route('peserta.katalog.index')->with('error', __('Kursus ini belum dipublikasikan.'));
        }
        if ($this->payments->isEnrolled($user, $course)) {
            return to_route('peserta.kursus.show', $course)->with('success', __('Anda sudah terdaftar di kursus ini.'));
        }
        if (! $course->requiresPayment()) {
            return to_route('peserta.katalog.index')->with('success', __('Kursus ini gratis, silakan daftar langsung.'));
        }

        $this->payments->expireStale($user->id, $course->id);
        $pending = CourseOrder::query()->where('active_key', CourseOrder::activeKeyFor($user->id, $course->id))->where('status', 'pending')->first();
        if ($pending) {
            return to_route('peserta.pembelian.show', $pending);
        }

        $course->loadCount('modules');

        return view('peserta.pembelian.checkout', [
            'course' => $course,
            'user' => $user,
            'gatewayReady' => $this->payments->setting()->isReady(),
            'waEnabled' => IntegrationSetting::for(IntegrationSetting::WHATSAPP)->is_enabled,
            'banks' => $this->payments->setting()->vaBanks(),
        ]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:20'],
            'bank' => ['required', 'string', 'max:20'],
            'agree' => ['accepted'],
        ], [
            'agree.accepted' => __('Centang persetujuan terlebih dahulu.'),
            'bank.required' => __('Pilih bank Virtual Account.'),
        ]);

        $user = PesertaAccess::user();
        if (filled($data['phone'] ?? null)) {
            $phone = WhatsAppNotifier::normalizePhone($data['phone']);
            if ($phone === null) {
                throw ValidationException::withMessages(['phone' => __('Nomor WhatsApp tidak valid. Contoh: 081234567890.')]);
            }
            if ($phone !== $user->phone) {
                $user->forceFill(['phone' => $phone])->save();
            }
        }

        try {
            $order = $this->payments->checkout($user->fresh(), $course, $data['bank']);
        } catch (CheckoutException $e) {
            return match ($e->reason) {
                'enrolled', 'paid' => to_route('peserta.kursus.show', $course)->with('success', $e->getMessage()),
                default => back()->with('error', $e->getMessage()),
            };
        }

        // Nomor VA ditampilkan di halaman status; URL penyedia (bila ada) tersedia sebagai tombol di sana.
        return to_route('peserta.pembelian.show', $order);
    }

    public function show(CourseOrder $order): View
    {
        $this->authorizeOwner($order);
        $this->payments->expireStale($order->user_id, $order->course_id);
        $order->refresh()->load('course:id,judul,thumbnail,kategori,instruktur');

        return view('peserta.pembelian.show', ['order' => $order]);
    }

    /** Dipakai halaman status untuk memeriksa perubahan tanpa reload penuh. */
    public function status(CourseOrder $order): JsonResponse
    {
        $this->authorizeOwner($order);
        $this->payments->expireStale($order->user_id, $order->course_id);

        return response()->json(['status' => $order->refresh()->status]);
    }

    public function pay(CourseOrder $order): RedirectResponse
    {
        $this->authorizeOwner($order);
        if (! $order->isPending() || $order->isOverdue() || ! $order->payment_url) {
            return to_route('peserta.pembelian.show', $order);
        }

        return $order->gateway_mode === 'simulator'
            ? to_route('peserta.pembelian.simulasi', $order)
            : redirect()->away($order->payment_url);
    }

    public function cancel(CourseOrder $order): RedirectResponse
    {
        $this->authorizeOwner($order);

        return $this->payments->cancel($order)
            ? to_route('peserta.pembelian.show', $order)->with('success', __('Pesanan dibatalkan.'))
            : to_route('peserta.pembelian.show', $order)->with('error', __('Pesanan ini sudah tidak bisa dibatalkan.'));
    }

    /** Halaman pembayaran tiruan: hanya tersedia selama payment gateway dalam mode simulasi. */
    public function simulate(CourseOrder $order): View|RedirectResponse
    {
        $this->authorizeOwner($order);
        $this->ensureSimulator($order);
        if (! $order->isPending() || $order->isOverdue()) {
            return to_route('peserta.pembelian.show', $order);
        }

        return view('peserta.pembelian.simulate', ['order' => $order]);
    }

    public function simulateResult(Request $request, CourseOrder $order): RedirectResponse
    {
        $this->authorizeOwner($order);
        $this->ensureSimulator($order);
        $data = $request->validate([
            'result' => ['required', 'in:paid,failed'],
            'method' => ['nullable', 'in:VA,QRIS,E-Wallet'],
        ]);

        $this->payments->expireStale($order->user_id, $order->course_id);
        if ($order->refresh()->status !== 'pending') {
            return to_route('peserta.pembelian.show', $order);
        }

        $this->payments->applyNotification(new PaymentNotification(
            invoice: $order->invoice,
            status: $data['result'],
            amount: $order->amount,
            reference: $order->gateway_reference,
            method: $data['result'] === 'paid' ? 'Simulasi '.($data['method'] ?? 'VA') : null,
            raw: ['source' => 'simulator', 'result' => $data['result']],
        ));

        return to_route('peserta.pembelian.show', $order);
    }

    private function authorizeOwner(CourseOrder $order): void
    {
        abort_unless((int) $order->user_id === (int) PesertaAccess::user()->id, 404);
    }

    private function ensureSimulator(CourseOrder $order): void
    {
        abort_unless($order->gateway_mode === 'simulator' && $this->payments->setting()->mode === 'simulator', 404);
    }
}
