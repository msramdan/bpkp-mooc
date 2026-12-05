@extends('layouts.app')

@section('title', __('Riwayat Pembelian'))

@include('peserta.pembelian._css')

@section('content')
    @php $tz = \App\Http\Controllers\FinancialReportController::TZ; @endphp
    @include('peserta.partials.page-header', ['title' => __('Riwayat Pembelian')])

    <div class="ph-stats">
        <div class="ph-stat" style="--c: var(--cm-green)">
            <span class="ph-stat__icon"><i class="ri-shopping-bag-3-line"></i></span>
            <div class="min-w-0"><strong>{{ (int) ($totals->paid ?? 0) }}</strong><span>{{ __('Kursus dibeli') }}</span></div>
        </div>
        <div class="ph-stat" style="--c: var(--cm-gold)">
            <span class="ph-stat__icon"><i class="ri-wallet-3-line"></i></span>
            <div class="min-w-0"><strong>Rp {{ number_format((int) ($totals->spent ?? 0), 0, ',', '.') }}</strong><span>{{ __('Total dibayar') }}</span></div>
        </div>
        <div class="ph-stat" style="--c: var(--cm-amber)">
            <span class="ph-stat__icon"><i class="ri-time-line"></i></span>
            <div class="min-w-0"><strong>{{ (int) ($totals->pending ?? 0) }}</strong><span>{{ __('Menunggu pembayaran') }}</span></div>
        </div>
    </div>

    @if ($orders->isEmpty())
        <div class="ph-empty">
            <i class="ri-receipt-line"></i>
            <strong class="d-block mb-1" style="color:var(--cm-ink)">{{ __('Belum ada pembelian') }}</strong>
            {{ __('Kursus berbayar yang Anda beli akan tercatat di sini.') }}
            <div class="mt-3"><a href="{{ route('peserta.katalog.index') }}" class="btn btn-primary btn-sm">{{ __('Lihat katalog') }}</a></div>
        </div>
    @else
        <div class="ph-list">
            @foreach ($orders as $order)
                <a href="{{ route('peserta.pembelian.show', $order) }}" class="ph-item">
                    @if ($order->course)
                        <x-course-thumbnail :course="$order->course" class="ph-item__thumb" />
                    @else
                        <span class="ph-item__thumb d-grid" style="place-items:center"><i class="ri-book-2-line fs-20 cm-muted"></i></span>
                    @endif
                    <div class="min-w-0">
                        <h3 class="ph-item__title">{{ $order->course_title }}</h3>
                        <div class="ph-item__meta">
                            <span class="cm-mono">{{ $order->invoice }}</span>
                            <span>{{ $order->created_at->timezone($tz)->translatedFormat('d M Y, H:i') }}</span>
                            @if ($order->va_bank)<span>{{ $order->vaBankLabel() }} VA</span>@endif
                        </div>
                    </div>
                    <div class="ph-item__side">
                        <span class="ph-item__amount">{{ $order->amountLabel() }}</span>
                        <span class="cm-status cm-status--{{ $order->status }}">{{ $order->statusLabel() }}</span>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-3">{{ $orders->links() }}</div>
    @endif
@endsection
