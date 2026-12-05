@extends('layouts.app')

@section('title', __('Laporan Keuangan'))

@push('css')
    <link href="{{ asset('backend/assets/css/commerce.css') }}?v={{ @filemtime(public_path('backend/assets/css/commerce.css')) }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $tz = \App\Http\Controllers\FinancialReportController::TZ;
        $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
        $range = ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
        $exportQuery = $preset === 'custom' ? array_merge(['period' => 'custom'], $range) : ['period' => $preset];
        $codeByLabel = array_flip(\App\Models\CourseOrder::VA_BANKS);
        $points = $series['points'];
        $step = max(1, (int) ceil(count($points) / 10));
    @endphp

    <div class="my-4 page-header-breadcrumb d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h1 class="page-title fw-medium fs-18 mb-2">{{ __('Laporan Keuangan') }}</h1>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('Laporan Keuangan') }}</li>
            </ol>
        </div>
        <a href="{{ route('financial-reports.export', $exportQuery) }}" class="btn btn-outline-primary"><i class="ri-file-excel-2-line me-1"></i>{{ __('Unduh CSV') }}</a>
    </div>

    <div class="fin-head">
        <div class="fin-presets" role="tablist" aria-label="{{ __('Periode') }}">
            @foreach (\App\Http\Controllers\FinancialReportController::PRESETS as $key => $label)
                @if ($key === 'custom')
                    <button type="button" class="{{ $preset === 'custom' ? 'is-active' : '' }}" data-toggle-custom aria-expanded="{{ $preset === 'custom' ? 'true' : 'false' }}"><i class="ri-calendar-2-line me-1"></i>{{ __($label) }}</button>
                @else
                    <a href="{{ route('financial-reports.index', ['period' => $key]) }}" class="{{ $preset === $key ? 'is-active' : '' }}" @if ($preset === $key) aria-current="true" @endif>{{ __($label) }}</a>
                @endif
            @endforeach
        </div>
        <form method="get" class="fin-custom {{ $preset === 'custom' ? 'is-open' : '' }}" id="finCustom">
            <input type="hidden" name="period" value="custom">
            <input type="date" name="from" class="form-control" value="{{ $range['from'] }}" aria-label="{{ __('Dari') }}">
            <span class="cm-muted">–</span>
            <input type="date" name="to" class="form-control" value="{{ $range['to'] }}" aria-label="{{ __('Sampai') }}">
            <button class="btn btn-primary">{{ __('Tampilkan') }}</button>
        </form>
        <span class="small cm-muted ms-lg-auto"><i class="ri-calendar-line me-1"></i>{{ $from->translatedFormat('d M Y') }} – {{ $to->translatedFormat('d M Y') }} (WIB)</span>
    </div>

    <div class="fin-hero">
        <div class="fin-kpi fin-kpi--main">
            <div class="fin-kpi__label"><i class="ri-safe-2-line"></i>{{ __('Total uang masuk') }}</div>
            <div class="fin-kpi__value" title="{{ $rp($summary['gross']) }}">{{ $rp($summary['gross']) }}</div>
            <div class="fin-kpi__foot">
                @if ($summary['delta'] !== null)
                    <span class="fin-delta {{ $summary['delta'] >= 0 ? 'fin-delta--up' : 'fin-delta--down' }}"><i class="{{ $summary['delta'] >= 0 ? 'ri-arrow-up-line' : 'ri-arrow-down-line' }}"></i>{{ abs($summary['delta']) }}%</span>
                    {{ __('vs periode sebelumnya') }} ({{ $rp($summary['prev_gross']) }})
                @else
                    {{ __('Belum ada pembanding periode sebelumnya') }}
                @endif
            </div>
        </div>
        <div class="fin-kpi">
            <div class="fin-kpi__label"><i class="ri-checkbox-circle-line" style="color:var(--cm-green)"></i>{{ __('Transaksi lunas') }}</div>
            <div class="fin-kpi__value">{{ number_format($summary['count'], 0, ',', '.') }}</div>
            <div class="fin-kpi__foot">{{ $summary['buyers'] }} {{ __('peserta pembeli') }}</div>
        </div>
        <div class="fin-kpi">
            <div class="fin-kpi__label"><i class="ri-scales-3-line" style="color:var(--cm-navy)"></i>{{ __('Rata-rata transaksi') }}</div>
            <div class="fin-kpi__value" title="{{ $rp($summary['avg']) }}">{{ $rp($summary['avg']) }}</div>
            <div class="fin-kpi__foot">{{ __('per pembelian') }}</div>
        </div>
        <div class="fin-kpi">
            <div class="fin-kpi__label"><i class="ri-time-line" style="color:var(--cm-amber)"></i>{{ __('Potensi tertunda') }}</div>
            <div class="fin-kpi__value" title="{{ $rp($summary['pending_amount']) }}">{{ $rp($summary['pending_amount']) }}</div>
            <div class="fin-kpi__foot">{{ $summary['pending_count'] }} {{ __('tagihan belum dibayar (saat ini)') }}</div>
        </div>
    </div>

    @if ($summary['flagged']->isNotEmpty())
        <div class="fin-flag">
            <i class="ri-error-warning-line"></i>
            <div><strong>{{ $summary['flagged']->count() }} {{ __('transaksi perlu ditinjau') }}</strong> ({{ $rp($summary['flagged']->sum('amount')) }}) — {{ __('mis. pembayaran ganda yang perlu dikembalikan.') }}
                @foreach ($summary['flagged']->take(3) as $f)
                    <a href="{{ route('course-orders.show', $f->id) }}" class="cm-mono ms-1">{{ $f->invoice }}</a>
                @endforeach
            </div>
        </div>
    @endif

    <section class="fin-panel">
        <div class="fin-panel__head">
            <h2 class="fin-panel__title">{{ __('Uang masuk') }} {{ $series['monthly'] ? __('per bulan') : __('per hari') }}</h2>
            <span class="fin-panel__sub">{{ __('Arahkan kursor ke batang untuk detail') }}</span>
        </div>
        <div class="fin-chart" role="img" aria-label="{{ __('Grafik uang masuk') }}">
            @foreach ($points as $p)
                @php $h = $p['sum'] > 0 ? max(3, round($p['sum'] / $series['max'] * 100)) : 0; @endphp
                <div class="fin-chart__col" tabindex="0">
                    <span class="fin-chart__bar {{ $p['sum'] ? '' : 'is-zero' }}" style="height: {{ $h ?: 1 }}%"></span>
                    <span class="fin-chart__tip">{{ $p['label'] }} · {{ $rp($p['sum']) }} · {{ $p['count'] }} trx</span>
                </div>
            @endforeach
        </div>
        <div class="fin-axis" aria-hidden="true">
            @foreach ($points as $i => $p)
                <span>{{ $i % $step === 0 ? $p['label'] : '' }}</span>
            @endforeach
        </div>
    </section>

    <div class="fin-split">
        <section class="fin-panel">
            <div class="fin-panel__head"><h2 class="fin-panel__title">{{ __('Per kursus') }}</h2><span class="fin-panel__sub">{{ $byCourse->count() }} {{ __('kursus') }}</span></div>
            @if ($byCourse->isEmpty())
                <p class="cm-muted small mb-0">{{ __('Belum ada transaksi lunas di periode ini.') }}</p>
            @else
                <ol class="fin-rank">
                    @foreach ($byCourse->take(8) as $row)
                        <li>
                            <span class="fin-rank__name" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                            <span class="fin-rank__val">{{ $rp($row['sum']) }}</span>
                            <span class="fin-rank__bar"><i style="width: {{ $row['share'] }}%"></i></span>
                            <span class="fin-rank__meta">{{ $row['count'] }} {{ __('terjual') }} · {{ $row['share'] }}%</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
        <section class="fin-panel">
            <div class="fin-panel__head"><h2 class="fin-panel__title">{{ __('Per bank VA') }}</h2></div>
            @if ($byBank->isEmpty())
                <p class="cm-muted small mb-0">{{ __('Belum ada data.') }}</p>
            @else
                <div class="fin-stack" aria-hidden="true">
                    @foreach ($byBank as $row)
                        <i class="bank--{{ $codeByLabel[$row['label']] ?? 'X' }}" style="width: {{ $row['share'] }}%"></i>
                    @endforeach
                </div>
                <ul class="fin-legend">
                    @foreach ($byBank as $row)
                        @php $code = $codeByLabel[$row['label']] ?? null; @endphp
                        <li>
                            <span class="bank-mono bank--{{ $code }}">{{ \App\Models\CourseOrder::bankShort($code) }}</span>
                            <span class="min-w-0"><span class="fw-bold">{{ $row['label'] }}</span><small>{{ $row['count'] }} trx · {{ $row['share'] }}%</small></span>
                            <strong>{{ $rp($row['sum']) }}</strong>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="fin-panel">
        <div class="fin-panel__head">
            <h2 class="fin-panel__title">{{ __('Buku kas masuk') }}</h2>
            <span class="fin-panel__sub">{{ $ledger->total() }} {{ __('transaksi') }}</span>
        </div>
        <div class="fin-ledger-wrap">
            <table class="fin-ledger">
                <thead>
                    <tr><th>{{ __('Tanggal bayar') }}</th><th>{{ __('Invoice') }}</th><th>{{ __('Peserta') }}</th><th>{{ __('Kursus') }}</th><th>{{ __('Bank') }}</th><th class="text-end">{{ __('Nominal') }}</th></tr>
                </thead>
                <tbody>
                    @forelse ($ledger as $row)
                        <tr>
                            <td class="text-nowrap">{{ $row->paid_at->timezone($tz)->translatedFormat('d M Y') }}<br><small class="cm-muted">{{ $row->paid_at->timezone($tz)->format('H:i') }} WIB</small></td>
                            <td><a href="{{ route('course-orders.show', $row) }}" class="cm-mono">{{ $row->invoice }}</a></td>
                            <td>{{ $row->buyer_name }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($row->course_title, 44) }}</td>
                            <td class="text-nowrap">{{ $row->vaBankLabel() ?? '—' }}</td>
                            <td class="num">{{ $rp($row->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center cm-muted py-4">{{ __('Belum ada uang masuk di periode ini.') }}</td></tr>
                    @endforelse
                </tbody>
                @if ($ledger->total())
                    <tfoot><tr><td colspan="5">{{ __('Total periode') }}</td><td class="num">{{ $rp($summary['gross']) }}</td></tr></tfoot>
                @endif
            </table>
        </div>
        <div class="mt-3">{{ $ledger->links() }}</div>
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelector('[data-toggle-custom]')?.addEventListener('click', function () {
            const f = document.getElementById('finCustom');
            const open = f.classList.toggle('is-open');
            this.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) f.querySelector('input[type=date]')?.focus();
        });
    </script>
@endpush
