@extends('layouts.app')

@section('title', __('Status Pembayaran'))

@include('peserta.pembelian._css')

@php
    $tz = \App\Http\Controllers\FinancialReportController::TZ;
    $status = $order->status;
    $bankName = $order->vaBankLabel() ?? __('Virtual Account');
    $steps = [
        ['label' => __('Tagihan dibuat'), 'state' => 'is-done'],
        ['label' => __('Menunggu transfer'), 'state' => $status === 'pending' ? 'is-now' : 'is-done'],
        ['label' => $status === 'paid' ? __('Lunas & terdaftar') : ($status === 'pending' ? __('Lunas & terdaftar') : $order->statusLabel()), 'state' => $status === 'paid' ? 'is-done' : ''],
    ];
@endphp

@section('content')
    @include('peserta.partials.page-header', ['title' => __('Status Pembayaran'), 'parent' => __('Riwayat Pembelian'), 'parentRoute' => 'peserta.pembelian.index'])

    <div class="va-wrap" id="orderStatus" data-status="{{ $status }}" data-status-url="{{ route('peserta.pembelian.status', $order) }}">
        <div class="va-track" aria-label="{{ __('Tahapan pembayaran') }}">
            @foreach ($steps as $step)
                <div class="va-track__step {{ $step['state'] }}"><span class="va-track__bar"></span>{{ $step['label'] }}</div>
            @endforeach
        </div>

        @if ($status === 'pending')
            <article class="va-card">
                <div class="va-card__top">
                    <span class="bank-mono bank--{{ $order->va_bank }}" aria-hidden="true">{{ \App\Models\CourseOrder::bankShort($order->va_bank) }}</span>
                    <div class="min-w-0">
                        <div class="va-card__bank">{{ $bankName }} · {{ __('Virtual Account') }}</div>
                        <div class="va-card__inv cm-mono">{{ $order->invoice }}</div>
                    </div>
                    <span class="cm-status cm-status--pending">{{ $order->statusLabel() }}</span>
                </div>

                @if ($order->va_number)
                    <div class="va-number">
                        <div class="min-w-0">
                            <div class="va-number__label">{{ __('Nomor Virtual Account') }}</div>
                            <div class="va-number__value" id="vaNumber">{{ $order->vaNumberFormatted() }}</div>
                        </div>
                        <button type="button" class="va-copy" data-copy="{{ $order->va_number }}" data-copied="{{ __('Tersalin') }}">
                            <i class="ri-file-copy-line"></i><span>{{ __('Salin') }}</span>
                        </button>
                    </div>
                @endif

                <div class="va-facts">
                    <div class="va-fact">
                        <span>{{ __('Jumlah transfer (harus tepat)') }}</span>
                        <strong>{{ $order->amountLabel() }}
                            <button type="button" class="va-mini-copy" data-copy="{{ $order->amount }}" data-copied="✓" aria-label="{{ __('Salin nominal') }}"><i class="ri-file-copy-line"></i></button>
                        </strong>
                    </div>
                    <div class="va-fact">
                        <span>{{ __('Bayar sebelum') }} {{ $order->expires_at?->timezone($tz)->translatedFormat('d M Y, H:i') }} WIB</span>
                        <strong class="va-countdown" data-deadline="{{ $order->expires_at?->toIso8601String() }}" data-late="{{ __('Waktu habis') }}">—</strong>
                    </div>
                    <div class="va-fact">
                        <span>{{ __('Kursus') }}</span>
                        <strong style="font-size:14px">{{ $order->course_title }}</strong>
                    </div>
                    <div class="va-fact">
                        <span>{{ __('Atas nama') }}</span>
                        <strong style="font-size:14px">{{ $order->buyer_name }}</strong>
                    </div>
                </div>
            </article>

            <div class="va-howto">
                <details open>
                    <summary><i class="ri-smartphone-line"></i>{{ __('Lewat m-Banking') }}</summary>
                    <ol>
                        <li>{{ __('Buka aplikasi m-banking, pilih menu Transfer / Bayar ke Virtual Account.') }}</li>
                        <li>{{ __('Masukkan nomor VA di atas, lalu periksa nama dan nominal tagihan.') }}</li>
                        <li>{{ __('Konfirmasi dengan PIN. Status di halaman ini berubah otomatis setelah pembayaran diterima.') }}</li>
                    </ol>
                </details>
                <details>
                    <summary><i class="ri-bank-card-line"></i>{{ __('Lewat ATM') }}</summary>
                    <ol>
                        <li>{{ __('Masukkan kartu dan PIN, pilih Transaksi Lainnya → Transfer → Virtual Account.') }}</li>
                        <li>{{ __('Ketik nomor VA, pastikan detail tagihan sesuai, lalu pilih Benar / Ya.') }}</li>
                        <li>{{ __('Simpan struk sebagai bukti pembayaran.') }}</li>
                    </ol>
                </details>
                <details>
                    <summary><i class="ri-computer-line"></i>{{ __('Lewat Internet Banking') }}</summary>
                    <ol>
                        <li>{{ __('Masuk ke internet banking, pilih Transfer → Virtual Account.') }}</li>
                        <li>{{ __('Masukkan nomor VA dan nominal yang sama persis, lalu konfirmasi dengan token.') }}</li>
                    </ol>
                </details>
            </div>

            <div class="va-actions">
                @if ($order->gateway_mode === 'simulator')
                    <a href="{{ route('peserta.pembelian.simulasi', $order) }}" class="btn btn-primary btn-wave"><i class="ri-flask-line me-1"></i>{{ __('Bayar (mode simulasi)') }}</a>
                @elseif ($order->payment_url)
                    <a href="{{ route('peserta.pembelian.pay', $order) }}" class="btn btn-primary btn-wave" rel="noopener"><i class="ri-external-link-line me-1"></i>{{ __('Buka halaman pembayaran') }}</a>
                @endif
                <form method="post" action="{{ route('peserta.pembelian.cancel', $order) }}" class="d-contents" data-confirm="{{ __('Batalkan pesanan ini? Nomor VA tidak bisa dipakai lagi.') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger"><i class="ri-close-circle-line me-1"></i>{{ __('Batalkan pesanan') }}</button>
                </form>
                <span class="va-live ms-auto align-self-center">{{ __('Memantau pembayaran…') }}</span>
            </div>
        @else
            <article class="va-result va-result--{{ $status }}">
                @if ($status === 'paid')
                    <span class="va-stamp" aria-hidden="true">LUNAS</span>
                @endif
                <div class="va-result__icon" aria-hidden="true">
                    <i class="{{ ['paid' => 'ri-check-line', 'failed' => 'ri-close-line', 'expired' => 'ri-time-line', 'cancelled' => 'ri-forbid-line'][$status] ?? 'ri-information-line' }}"></i>
                </div>
                <h2>
                    {{ match ($status) {
                        'paid' => __('Pembayaran berhasil'),
                        'failed' => __('Pembayaran gagal'),
                        'expired' => __('Waktu pembayaran habis'),
                        default => __('Pesanan dibatalkan'),
                    } }}
                </h2>
                <p>
                    {{ match ($status) {
                        'paid' => __('Terima kasih! Anda sudah terdaftar dan bisa langsung mulai belajar.'),
                        'expired' => __('Nomor VA sudah tidak berlaku. Silakan buat pesanan baru bila masih ingin membeli.'),
                        'failed' => __('Tagihan tidak dapat diproses. Silakan coba lagi.'),
                        default => __('Pesanan ini tidak lagi aktif.'),
                    } }}
                </p>

                <div class="ticket va-receipt">
                    <div class="ticket__body pt-3">
                        <div class="ticket__row"><span>{{ __('Invoice') }}</span><strong class="cm-mono">{{ $order->invoice }}</strong></div>
                        <div class="ticket__row"><span>{{ __('Kursus') }}</span><strong>{{ $order->course_title }}</strong></div>
                        <div class="ticket__row"><span>{{ __('Metode') }}</span><strong>{{ $order->payment_method ?? ($bankName.' VA') }}</strong></div>
                        @if ($order->paid_at)
                            <div class="ticket__row"><span>{{ __('Dibayar') }}</span><strong>{{ $order->paid_at->timezone($tz)->translatedFormat('d M Y, H:i') }} WIB</strong></div>
                        @endif
                        <div class="ticket__row ticket__row--total"><span>{{ __('Total') }}</span><strong>{{ $order->amountLabel() }}</strong></div>
                    </div>
                </div>

                <div class="va-actions justify-content-center">
                    @if ($status === 'paid' && $order->course_id)
                        <a href="{{ route('peserta.kursus.show', $order->course_id) }}" class="btn btn-success btn-wave"><i class="ri-play-circle-line me-1"></i>{{ __('Mulai belajar') }}</a>
                    @elseif ($order->course_id && $order->course)
                        <a href="{{ route('peserta.katalog.beli', $order->course_id) }}" class="btn btn-primary btn-wave"><i class="ri-refresh-line me-1"></i>{{ __('Beli lagi') }}</a>
                    @endif
                    <a href="{{ route('peserta.pembelian.index') }}" class="btn btn-light">{{ __('Riwayat pembelian') }}</a>
                </div>
            </article>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            // Salin nomor VA / nominal
            document.querySelectorAll('[data-copy]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const text = btn.dataset.copy;
                    const done = function () {
                        const label = btn.querySelector('span');
                        const old = label ? label.textContent : btn.innerHTML;
                        btn.classList.add('is-copied');
                        if (label) label.textContent = btn.dataset.copied; else btn.textContent = btn.dataset.copied;
                        setTimeout(function () { btn.classList.remove('is-copied'); if (label) label.textContent = old; else btn.innerHTML = old; }, 1600);
                    };
                    if (navigator.clipboard) { navigator.clipboard.writeText(text).then(done).catch(done); }
                    else { const t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); done(); }
                });
            });

            // Hitung mundur batas bayar
            const cd = document.querySelector('.va-countdown[data-deadline]');
            if (cd && cd.dataset.deadline) {
                const end = new Date(cd.dataset.deadline).getTime();
                const pad = function (n) { return String(n).padStart(2, '0'); };
                const tick = function () {
                    const left = Math.max(0, Math.floor((end - Date.now()) / 1000));
                    if (left === 0) { cd.textContent = cd.dataset.late; cd.classList.add('is-late'); return; }
                    const h = Math.floor(left / 3600), m = Math.floor(left % 3600 / 60), s = left % 60;
                    cd.textContent = (h ? h + ' jam ' : '') + pad(m) + ':' + pad(s);
                    setTimeout(tick, 1000);
                };
                tick();
            }

            // Pantau status selama menunggu pembayaran
            const root = document.getElementById('orderStatus');
            if (root && root.dataset.status === 'pending') {
                let wait = 6000;
                const poll = function () {
                    if (document.hidden) { setTimeout(poll, wait); return; }
                    fetch(root.dataset.statusUrl, { headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.ok ? r.json() : null; })
                        .then(function (d) {
                            if (d && d.status && d.status !== 'pending') { window.location.reload(); return; }
                            wait = Math.min(wait + 2000, 20000);
                            setTimeout(poll, wait);
                        })
                        .catch(function () { setTimeout(poll, 20000); });
                };
                setTimeout(poll, wait);
            }

            // Konfirmasi batal
            document.querySelectorAll('form[data-confirm]').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    if (form.dataset.confirmed) return;
                    e.preventDefault();
                    const go = function () { form.dataset.confirmed = '1'; form.requestSubmit ? form.requestSubmit() : form.submit(); };
                    if (window.Swal) {
                        Swal.fire({ icon: 'warning', text: form.dataset.confirm, showCancelButton: true, confirmButtonText: @json(__('Ya, batalkan')), cancelButtonText: @json(__('Tidak')), confirmButtonColor: '#d33a3a' })
                            .then(function (r) { if (r.isConfirmed) go(); });
                    } else if (confirm(form.dataset.confirm)) { go(); }
                });
            });
        })();
    </script>
@endpush
