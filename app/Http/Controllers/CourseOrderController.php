<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseOrder;
use App\Services\Payments\PaymentService;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Riwayat pembelian kursus (admin). */
class CourseOrderController extends Controller
{
    public function index(Request $request, PaymentService $payments): View
    {
        $payments->expireStale();
        $filters = $this->filters($request);

        $orders = $this->query($filters)
            ->with('user:id,name,avatar')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $base = $this->query(array_merge($filters, ['status' => null]));
        $counts = (clone $base)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $revenue = (int) (clone $base)->where('status', 'paid')->sum('amount');

        return view('course-orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'counts' => $counts,
            'revenue' => $revenue,
            'courses' => Course::query()->where('is_paid', true)->orderBy('judul')->get(['id', 'judul']),
        ]);
    }

    public function show(CourseOrder $courseOrder): View
    {
        $courseOrder->load(['user:id,name,email,phone,avatar', 'course:id,judul,thumbnail,kategori', 'waMessages']);

        return view('course-orders.show', ['order' => $courseOrder]);
    }

    public function resendWa(CourseOrder $courseOrder, WhatsAppNotifier $notifier): RedirectResponse
    {
        if ($courseOrder->status !== 'paid') {
            return back()->with('error', __('Notifikasi hanya untuk pesanan yang sudah lunas.'));
        }

        $log = $notifier->resend($courseOrder);

        return back()->with($log->status === 'sent' ? 'success' : 'error', $log->status === 'sent'
            ? __('Notifikasi WA terkirim ke :phone.', ['phone' => $log->phone])
            : __('WA tidak terkirim: :reason', ['reason' => $log->error]));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $filename = 'riwayat-pembelian-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Invoice', 'Tanggal', 'Peserta', 'Email', 'No. WA', 'Kursus', 'Nominal', 'Status', 'Metode', 'Dibayar', 'Gateway', 'Ref. Gateway', 'Catatan']);
            $this->query($filters)->latest()->chunk(500, function ($rows) use ($out): void {
                foreach ($rows as $o) {
                    fputcsv($out, array_map([$this, 'csvSafe'], [
                        $o->invoice, $o->created_at?->format('Y-m-d H:i'), $o->buyer_name, $o->buyer_email, $o->buyer_phone,
                        $o->course_title, $o->amount, $o->statusLabel(), $o->payment_method, $o->paid_at?->format('Y-m-d H:i'),
                        $o->gateway.' ('.$o->gateway_mode.')', $o->gateway_reference, $o->failure_reason,
                    ]));
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah formula injection saat CSV dibuka di Excel. */
    public function csvSafe(mixed $value): mixed
    {
        return is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    private function filters(Request $request): array
    {
        $status = $request->query('status');
        $from = rescue(fn () => $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : null, null, false);
        $to = rescue(fn () => $request->filled('to') ? Carbon::parse($request->query('to'))->endOfDay() : null, null, false);

        return [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100),
            'status' => array_key_exists((string) $status, CourseOrder::STATUSES) ? $status : null,
            'course' => is_string($request->query('course')) && \Illuminate\Support\Str::isUuid($request->query('course')) ? $request->query('course') : null,
            'from' => $from,
            'to' => $to,
        ];
    }

    private function query(array $filters): Builder
    {
        return CourseOrder::query()
            ->when($filters['q'] !== '', fn ($q) => $q->search($filters['q']))
            ->when($filters['status'], fn ($q, $s) => $q->where('status', $s))
            ->when($filters['course'], fn ($q, $c) => $q->where('course_id', $c))
            ->when($filters['from'], fn ($q, $d) => $q->where('created_at', '>=', $d))
            ->when($filters['to'], fn ($q, $d) => $q->where('created_at', '<=', $d));
    }
}
