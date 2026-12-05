@extends('layouts.app')

@section('title', __('Simulasi Pembayaran'))

@include('peserta.pembelian._css')

@section('content')
    @include('peserta.partials.page-header', ['title' => __('Simulasi Pembayaran'), 'parent' => __('Status Pembayaran'), 'parentUrl' => route('peserta.pembelian.show', $order)])

    <div class="sim-wrap">
        <div class="sim-flag"><i class="ri-flask-line fs-18"></i>{{ __('Mode simulasi — tidak ada uang yang ditransfer. Dipakai untuk uji coba sebelum payment gateway asli tersambung.') }}</div>
        <div class="sim-phone">
            <div class="sim-screen">
                <div class="sim-bar bank--{{ $order->va_bank }}">
                    <span class="bank-mono bank--{{ $order->va_bank }}" style="background:rgba(255,255,255,.2)">{{ \App\Models\CourseOrder::bankShort($order->va_bank) }}</span>
                    <strong>{{ $order->vaBankLabel() ?? 'Bank' }} Mobile</strong>
                </div>
                <form method="post" action="{{ route('peserta.pembelian.simulasi.submit', $order) }}" class="sim-body">
                    @csrf
                    <div class="sim-line"><span>{{ __('No. VA') }}</span><strong class="cm-mono">{{ $order->vaNumberFormatted() }}</strong></div>
                    <div class="sim-line"><span>{{ __('Nama') }}</span><strong>{{ $order->buyer_name }}</strong></div>
                    <div class="sim-line"><span>{{ __('Keterangan') }}</span><strong>{{ $order->course_title }}</strong></div>
                    <div class="sim-line"><span>{{ __('Nominal') }}</span><strong class="cm-num">{{ $order->amountLabel() }}</strong></div>
                    <div class="sim-methods" role="radiogroup" aria-label="{{ __('Kanal bayar') }}">
                        <label><input type="radio" name="method" value="VA" checked>m-Banking</label>
                        <label><input type="radio" name="method" value="QRIS">QRIS</label>
                        <label><input type="radio" name="method" value="E-Wallet">E-Wallet</label>
                    </div>
                    <button type="submit" name="result" value="paid" class="btn btn-success w-100 mt-2 fw-bold"><i class="ri-check-double-line me-1"></i>{{ __('Bayar sekarang') }}</button>
                    <button type="submit" name="result" value="failed" class="btn btn-link text-danger w-100 mt-1">{{ __('Simulasikan pembayaran gagal') }}</button>
                </form>
            </div>
        </div>
    </div>
@endsection
