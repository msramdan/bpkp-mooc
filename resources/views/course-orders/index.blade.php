@extends('layouts.app')

@section('title', __('Pembelian Kursus'))

@push('css')
    <link href="{{ asset('backend/assets/css/commerce.css') }}?v={{ @filemtime(public_path('backend/assets/css/commerce.css')) }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $tz = \App\Http\Controllers\FinancialReportController::TZ;
        $keep = array_filter([
            'q' => $filters['q'] ?: null, 'course' => $filters['course'],
            'from' => $filters['from']?->format('Y-m-d'), 'to' => $filters['to']?->format('Y-m-d'),
        ]);
        $stColor = ['pending' => 'var(--cm-amber)', 'paid' => 'var(--cm-green)', 'failed' => 'var(--cm-red)', 'expired' => 'var(--cm-slate)', 'cancelled' => 'var(--cm-slate)'];
        $all = (int) $counts->sum();
    @endphp

    <div class="my-4 page-header-breadcrumb d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h1 class="page-title fw-medium fs-18 mb-2">{{ __('Pembelian Kursus') }}</h1>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('Pembelian Kursus') }}</li>
            </ol>
        </div>
        <div class="d-flex gap-2">
            @can('finance report view')
                <a href="{{ route('financial-reports.index') }}" class="btn btn-light"><i class="ri-line-chart-line me-1"></i>{{ __('Laporan keuangan') }}</a>
            @endcan
            <a href="{{ route('course-orders.export', array_merge($keep, array_filter(['status' => $filters['status']]))) }}" class="btn btn-outline-primary"><i class="ri-download-2-line me-1"></i>CSV</a>
        </div>
    </div>

    <nav class="ord-stats" aria-label="{{ __('Filter status') }}">
        <a href="{{ route('course-orders.index', $keep) }}" class="ord-stat {{ $filters['status'] ? '' : 'is-active' }}" style="--cm-st: var(--cm-navy-deep)">
            <strong>{{ number_format($all, 0, ',', '.') }}</strong><span>{{ __('Semua') }}</span>
        </a>
        @foreach (['paid', 'pending', 'expired', 'failed'] as $st)
            <a href="{{ route('course-orders.index', array_merge($keep, ['status' => $st])) }}" class="ord-stat {{ $filters['status'] === $st ? 'is-active' : '' }}" style="--cm-st: {{ $stColor[$st] }}" @if ($filters['status'] === $st) aria-current="true" @endif>
                <strong>{{ number_format((int) ($counts[$st] ?? 0), 0, ',', '.') }}</strong><span>{{ \App\Models\CourseOrder::STATUSES[$st] }}</span>
            </a>
        @endforeach
        <div class="ord-stat ord-stat--revenue">
            <strong title="Rp {{ number_format($revenue, 0, ',', '.') }}">Rp {{ number_format($revenue, 0, ',', '.') }}</strong><span>{{ __('Uang masuk') }}</span>
        </div>
    </nav>

    <form method="get" class="ord-filters" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="input-group ord-q">
            <span class="input-group-text"><i class="ri-search-line"></i></span>
            <input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="{{ __('Invoice, nama, email, kursus…') }}" aria-label="{{ __('Cari') }}">
        </div>
        <select name="course" class="form-select ord-course" aria-label="{{ __('Kursus') }}">
            <option value="">{{ __('Semua kursus berbayar') }}</option>
            @foreach ($courses as $c)
                <option value="{{ $c->id }}" @selected($filters['course'] === $c->id)>{{ \Illuminate\Support\Str::limit($c->judul, 48) }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ $filters['from']?->format('Y-m-d') }}" class="form-control ord-date" aria-label="{{ __('Dari tanggal') }}">
        <input type="date" name="to" value="{{ $filters['to']?->format('Y-m-d') }}" class="form-control ord-date" aria-label="{{ __('Sampai tanggal') }}">
        <button class="btn btn-primary"><i class="ri-filter-3-line me-1"></i>{{ __('Terapkan') }}</button>
        @if ($keep || $filters['status'])
            <a href="{{ route('course-orders.index') }}" class="btn btn-light">{{ __('Reset') }}</a>
        @endif
    </form>

    <div class="ord-table">
        <div class="ord-row ord-row--head" aria-hidden="true">
            <span>{{ __('Peserta') }}</span><span>{{ __('Kursus') }}</span><span>{{ __('Tanggal') }}</span><span class="text-end">{{ __('Nominal') }}</span><span>{{ __('Status') }}</span><span></span>
        </div>
        @forelse ($orders as $order)
            <a href="{{ route('course-orders.show', $order) }}" class="ord-row">
                <span class="ord-who">
                    <span class="ord-avatar">{{ mb_strtoupper(mb_substr($order->buyer_name, 0, 1)) }}</span>
                    <span class="min-w-0"><strong>{{ $order->buyer_name }}</strong><small>{{ $order->buyer_email }}</small></span>
                </span>
                <span class="min-w-0 ord-col-course">
                    <span class="ord-course-t">{{ $order->course_title }}</span>
                    <span class="ord-sub cm-mono">{{ $order->invoice }}@if ($order->va_bank) · {{ $order->vaBankLabel() }} VA @endif</span>
                </span>
                <span class="ord-col-date"><span class="d-block small fw-semibold">{{ $order->created_at->timezone($tz)->translatedFormat('d M Y') }}</span><span class="ord-sub">{{ $order->created_at->timezone($tz)->format('H:i') }} WIB</span></span>
                <span class="ord-amount ord-col-amount">{{ $order->amountLabel() }}</span>
                <span class="ord-col-status"><span class="cm-status cm-status--{{ $order->status }}">{{ $order->statusLabel() }}</span>@if ($order->failure_reason && $order->status === 'paid')<i class="ri-error-warning-fill ms-1" style="color:var(--cm-red)" title="{{ $order->failure_reason }}"></i>@endif</span>
                <span class="ord-go"><i class="ri-arrow-right-s-line"></i></span>
            </a>
        @empty
            <div class="ord-empty"><i class="ri-receipt-line"></i>{{ __('Belum ada pembelian yang cocok dengan filter.') }}</div>
        @endforelse
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
@endsection
