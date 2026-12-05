<?php

namespace App\Http\Controllers;

use App\Models\CourseOrder;
use App\Services\Payments\PaymentService;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan keuangan penjualan kursus: uang masuk (pesanan lunas) per periode,
 * per kursus, dan per bank Virtual Account. Dihitung dalam zona waktu WIB.
 */
class FinancialReportController extends Controller
{
    public const TZ = 'Asia/Jakarta';

    public const PRESETS = [
        'today' => 'Hari ini',
        '7d' => '7 hari',
        'this_month' => 'Bulan ini',
        'last_month' => 'Bulan lalu',
        'this_year' => 'Tahun ini',
        'custom' => 'Rentang',
    ];

    public function index(Request $request, PaymentService $payments): View
    {
        $payments->expireStale();
        [$preset, $from, $to] = $this->period($request);

        $rows = $this->paidRows($from, $to);
        $days = (int) $from->diffInDays($to) + 1;
        [$prevFrom, $prevTo] = [$from->subDays($days), $from->subSecond()];
        $prev = $this->paidRows($prevFrom, $prevTo);

        $gross = (int) $rows->sum('amount');
        $prevGross = (int) $prev->sum('amount');

        $pending = CourseOrder::query()->where('status', 'pending');

        return view('financial-reports.index', [
            'preset' => $preset,
            'from' => $from,
            'to' => $to,
            'summary' => [
                'gross' => $gross,
                'count' => $rows->count(),
                'buyers' => $rows->pluck('user_id')->filter()->unique()->count(),
                'avg' => $rows->count() ? (int) round($gross / $rows->count()) : 0,
                'delta' => $prevGross > 0 ? round((($gross - $prevGross) / $prevGross) * 100, 1) : null,
                'prev_gross' => $prevGross,
                'pending_amount' => (int) (clone $pending)->sum('amount'),
                'pending_count' => (clone $pending)->count(),
                'flagged' => $rows->filter(fn ($r) => filled($r->failure_reason)),
            ],
            'series' => $this->series($rows, $from, $to),
            'byCourse' => $this->groupBy($rows, fn ($r) => $r->course_title, $gross),
            'byBank' => $this->groupBy($rows, fn ($r) => $r->vaBankLabel() ?? ($r->payment_method ?: 'Lainnya'), $gross),
            'ledger' => CourseOrder::query()->where('status', 'paid')
                ->whereBetween('paid_at', [$from->utc(), $to->utc()])
                ->latest('paid_at')->paginate(12)->withQueryString(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [, $from, $to] = $this->period($request);
        $rows = $this->paidRows($from, $to)->sortBy('paid_at');
        $name = 'laporan-keuangan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($rows, $from, $to): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Laporan Keuangan Penjualan Kursus']);
            fputcsv($out, ['Periode', $from->format('d/m/Y').' - '.$to->format('d/m/Y').' (WIB)']);
            fputcsv($out, ['Total uang masuk', (int) $rows->sum('amount')]);
            fputcsv($out, ['Jumlah transaksi', $rows->count()]);
            fputcsv($out, []);
            fputcsv($out, ['No', 'Tanggal bayar (WIB)', 'Invoice', 'Peserta', 'Email', 'Kursus', 'Bank VA', 'No. VA', 'Metode', 'Ref. Gateway', 'Nominal', 'Catatan']);
            $i = 0;
            foreach ($rows as $r) {
                fputcsv($out, array_map([$this, 'csvSafe'], [
                    ++$i, $r->paid_at?->timezone(self::TZ)->format('Y-m-d H:i'), $r->invoice, $r->buyer_name, $r->buyer_email,
                    $r->course_title, $r->vaBankLabel(), $r->va_number, $r->payment_method, $r->gateway_reference, $r->amount, $r->failure_reason,
                ]));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function csvSafe(mixed $value): mixed
    {
        return is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /** @return array{0: string, 1: CarbonImmutable, 2: CarbonImmutable} */
    private function period(Request $request): array
    {
        $now = CarbonImmutable::now(self::TZ);
        $preset = array_key_exists((string) $request->query('period'), self::PRESETS) ? (string) $request->query('period') : 'this_month';

        [$from, $to] = match ($preset) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            '7d' => [$now->subDays(6)->startOfDay(), $now->endOfDay()],
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            'this_year' => [$now->startOfYear(), $now->endOfDay()],
            'custom' => [
                $this->date($request->query('from')) ?? $now->startOfMonth(),
                ($this->date($request->query('to')) ?? $now)->endOfDay(),
            ],
            default => [$now->startOfMonth(), $now->endOfDay()],
        };

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }
        // Batasi rentang maksimal 2 tahun agar laporan tetap ringan.
        if ($from->diffInDays($to) > 731) {
            $from = $to->subDays(731)->startOfDay();
        }

        return [$preset, $from->startOfDay(), $to];
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        return rescue(fn () => CarbonImmutable::createFromFormat('Y-m-d', $value, self::TZ)->startOfDay(), null, false);
    }

    /** @return Collection<int, CourseOrder> */
    private function paidRows(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return CourseOrder::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from->utc(), $to->utc()])
            ->get(['id', 'invoice', 'user_id', 'course_id', 'course_title', 'buyer_name', 'buyer_email', 'amount', 'va_bank', 'va_number', 'payment_method', 'gateway_reference', 'failure_reason', 'paid_at']);
    }

    /** Deret waktu harian (≤ 62 hari) atau bulanan, termasuk periode bernilai nol. */
    private function series(Collection $rows, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $monthly = $from->diffInDays($to) > 62;
        $key = fn ($d) => $d->timezone(self::TZ)->format($monthly ? 'Y-m' : 'Y-m-d');
        $sums = $rows->groupBy(fn ($r) => $key($r->paid_at))->map(fn ($g) => ['sum' => (int) $g->sum('amount'), 'count' => $g->count()]);

        $points = [];
        $period = $monthly
            ? CarbonPeriod::create($from->startOfMonth(), '1 month', $to)
            : CarbonPeriod::create($from->startOfDay(), '1 day', $to);
        foreach ($period as $date) {
            $k = $date->format($monthly ? 'Y-m' : 'Y-m-d');
            $points[] = [
                'key' => $k,
                'label' => $monthly ? $date->translatedFormat('M y') : $date->translatedFormat('d M'),
                'sum' => $sums[$k]['sum'] ?? 0,
                'count' => $sums[$k]['count'] ?? 0,
            ];
        }

        return ['monthly' => $monthly, 'points' => $points, 'max' => max(1, ...array_column($points, 'sum') ?: [1])];
    }

    private function groupBy(Collection $rows, callable $by, int $gross): Collection
    {
        return $rows->groupBy($by)
            ->map(fn ($g, $label) => [
                'label' => (string) $label,
                'count' => $g->count(),
                'sum' => (int) $g->sum('amount'),
                'share' => $gross > 0 ? round($g->sum('amount') / $gross * 100, 1) : 0,
            ])
            ->sortByDesc('sum')
            ->values();
    }
}
