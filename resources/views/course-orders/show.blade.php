@extends('layouts.app')

@section('title', $order->invoice)

@push('css')
    <link href="{{ asset('backend/assets/css/commerce.css') }}?v={{ @filemtime(public_path('backend/assets/css/commerce.css')) }}" rel="stylesheet">
@endpush

@section('content')
    @php $tz = \App\Http\Controllers\FinancialReportController::TZ; $fmt = fn ($d) => $d?->timezone($tz)->translatedFormat('d M Y, H:i').' WIB'; @endphp

    <div class="my-4 page-header-breadcrumb d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h1 class="page-title fw-medium fs-18 mb-2 cm-mono">{{ $order->invoice }}</h1>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('course-orders.index') }}">{{ __('Pembelian Kursus') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('Detail') }}</li>
            </ol>
        </div>
        @if ($order->status === 'paid')
            <form method="post" action="{{ route('course-orders.resend-wa', $order) }}">
                @csrf
                <button class="btn btn-success"><i class="ri-whatsapp-line me-1"></i>{{ __('Kirim ulang WA') }}</button>
            </form>
        @endif
    </div>

    @if ($order->failure_reason)
        <div class="od-note"><i class="ri-error-warning-line"></i><div><strong>{{ __('Catatan') }}:</strong> {{ $order->failure_reason }}</div></div>
    @endif

    <div class="od-grid">
        <div>
            <section class="gw-section">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <span class="bank-mono bank--{{ $order->va_bank }}" aria-hidden="true">{{ \App\Models\CourseOrder::bankShort($order->va_bank) }}</span>
                    <div class="min-w-0 flex-fill">
                        <div class="fw-bold" style="color:var(--cm-ink)">{{ $order->course_title }}</div>
                        <div class="small cm-muted">{{ $order->vaBankLabel() ?? '—' }} VA @if ($order->va_number)· <span class="cm-mono">{{ $order->vaNumberFormatted() }}</span>@endif</div>
                    </div>
                    <span class="cm-status cm-status--{{ $order->status }}">{{ $order->statusLabel() }}</span>
                </div>
                <div class="va-facts mt-3" style="margin-left:-20px;margin-right:-20px;margin-bottom:-18px">
                    <div class="va-fact"><span>{{ __('Nominal') }}</span><strong>{{ $order->amountLabel() }}</strong></div>
                    <div class="va-fact"><span>{{ __('Metode') }}</span><strong style="font-size:14px">{{ $order->payment_method ?? '—' }}</strong></div>
                    <div class="va-fact"><span>{{ __('Gateway') }}</span><strong style="font-size:14px">{{ $order->gateway }} <span class="cm-muted fw-normal">({{ $order->gateway_mode }})</span></strong></div>
                    <div class="va-fact"><span>{{ __('Ref. gateway') }}</span><strong style="font-size:13px" class="cm-mono">{{ $order->gateway_reference ?? '—' }}</strong></div>
                </div>
            </section>

            <section class="gw-section">
                <h3 class="gw-section__title mb-3">{{ __('Riwayat status') }}</h3>
                <ul class="od-timeline">
                    <li style="--c: var(--cm-navy)">{{ __('Pesanan dibuat') }}<small>{{ $fmt($order->created_at) }}</small></li>
                    @if ($order->paid_at)
                        <li style="--c: var(--cm-green)">{{ __('Pembayaran diterima') }} — {{ __('peserta otomatis terdaftar') }}<small>{{ $fmt($order->paid_at) }}</small></li>
                    @elseif ($order->closed_at)
                        <li style="--c: var(--cm-red)">{{ $order->statusLabel() }}<small>{{ $fmt($order->closed_at) }}</small></li>
                    @else
                        <li style="--c: var(--cm-amber)">{{ __('Menunggu pembayaran') }}<small>{{ __('Batas') }} {{ $fmt($order->expires_at) }}</small></li>
                    @endif
                </ul>
            </section>

            <section class="gw-section">
                <h3 class="gw-section__title mb-2">{{ __('Notifikasi WhatsApp') }}</h3>
                @forelse ($order->waMessages as $log)
                    @if ($loop->first)<ul class="wa-log">@endif
                    @php $c = ['sent' => 'var(--cm-green)', 'failed' => 'var(--cm-red)', 'skipped' => 'var(--cm-slate)'][$log->status] ?? 'var(--cm-slate)'; @endphp
                    <li>
                        <span class="wa-log__dot" style="--c: {{ $c }}"><i class="{{ ['sent' => 'ri-check-double-line', 'failed' => 'ri-close-line', 'skipped' => 'ri-skip-forward-line'][$log->status] ?? 'ri-question-line' }}"></i></span>
                        <div class="min-w-0">
                            <strong>{{ $log->statusLabel() }}</strong> · {{ $log->phone ?: __('tanpa nomor') }} · {{ __('percobaan') }} {{ $log->attempts }}
                            <small>{{ $fmt($log->created_at) }}</small>
                            @if ($log->error)<small style="color:var(--cm-red)">{{ $log->error }}</small>@endif
                        </div>
                    </li>
                    @if ($loop->last)</ul>@endif
                @empty
                    <p class="cm-muted small mb-0">{{ __('Belum ada notifikasi untuk pesanan ini.') }}</p>
                @endforelse
            </section>
        </div>

        <aside>
            <section class="gw-section">
                <h3 class="gw-section__title mb-3">{{ __('Pembeli') }}</h3>
                <div class="ord-who mb-3">
                    <span class="ord-avatar">{{ mb_strtoupper(mb_substr($order->buyer_name, 0, 1)) }}</span>
                    <span class="min-w-0"><strong>{{ $order->buyer_name }}</strong><small>{{ $order->buyer_email }}</small></span>
                </div>
                <div class="ticket__row px-0"><span>{{ __('No. WA saat beli') }}</span><strong class="cm-mono">{{ $order->buyer_phone ?? '—' }}</strong></div>
                <div class="ticket__row px-0"><span>{{ __('No. WA di profil') }}</span><strong class="cm-mono">{{ $order->user?->phone ?? '—' }}</strong></div>
                @if ($order->user)
                    <a href="{{ route('users.courses', $order->user) }}" class="btn btn-light btn-sm w-100 mt-2"><i class="ri-book-open-line me-1"></i>{{ __('Lihat kursus peserta') }}</a>
                @endif
            </section>
            @if ($order->last_payload)
                <section class="gw-section">
                    <h3 class="gw-section__title mb-2">{{ __('Payload terakhir') }}</h3>
                    <pre class="od-payload">{{ json_encode($order->last_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                </section>
            @endif
        </aside>
    </div>
@endsection
