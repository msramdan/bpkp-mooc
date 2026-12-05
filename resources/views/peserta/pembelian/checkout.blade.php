@extends('layouts.app')

@section('title', __('Beli Kursus'))

@include('peserta.pembelian._css')

@section('content')
    @include('peserta.partials.page-header', ['title' => __('Beli Kursus'), 'parent' => __('Katalog Kursus'), 'parentRoute' => 'peserta.katalog.index'])

    <form method="post" action="{{ route('peserta.katalog.beli.store', $course) }}" class="co-grid" id="checkoutForm">
        @csrf
        <div>
            <section class="co-panel">
                <div class="co-course">
                    <x-course-thumbnail :course="$course" class="co-course__thumb" />
                    <div class="min-w-0">
                        <span class="co-course__kicker">{{ $course->kategori }}</span>
                        <h2 class="co-course__title">{{ $course->judul }}</h2>
                        <div class="co-course__meta">
                            <span><i class="ri-user-star-line"></i>{{ $course->instruktur }}</span>
                            <span><i class="ri-stack-line"></i>{{ $course->modules_count ?: $course->modul_total }} {{ __('topik') }}</span>
                            <span><i class="ri-infinity-line"></i>{{ __('Akses setelah lunas') }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="co-panel" aria-labelledby="stepBank">
                <div class="co-step">
                    <span class="co-step__no">1</span>
                    <div>
                        <h3 class="co-step__title" id="stepBank">{{ __('Pilih bank Virtual Account') }}</h3>
                        <p class="co-step__hint">{{ __('Bayar dari m-banking, ATM, atau internet banking bank mana pun yang mendukung transfer ke VA.') }}</p>
                    </div>
                </div>
                @if (count($banks))
                    <div class="bank-grid" role="radiogroup" aria-labelledby="stepBank">
                        @foreach ($banks as $code => $name)
                            <label class="bank-opt">
                                <input type="radio" name="bank" value="{{ $code }}" @checked(old('bank', array_key_first($banks)) === $code) required>
                                <span class="bank-mono bank--{{ $code }}" aria-hidden="true">{{ \App\Models\CourseOrder::bankShort($code) }}</span>
                                <span class="bank-opt__name">{{ $name }}<span class="bank-opt__sub">{{ __('Virtual Account') }}</span></span>
                                <span class="bank-opt__check" aria-hidden="true"><i class="ri-check-line"></i></span>
                            </label>
                        @endforeach
                    </div>
                    @error('bank') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                @else
                    <div class="co-off"><i class="ri-bank-line"></i><div>{{ __('Belum ada bank Virtual Account yang diaktifkan admin.') }}</div></div>
                @endif
            </section>

            <section class="co-panel" aria-labelledby="stepWa">
                <div class="co-step">
                    <span class="co-step__no">2</span>
                    <div>
                        <h3 class="co-step__title" id="stepWa">{{ __('Nomor WhatsApp untuk bukti pembelian') }}</h3>
                        <p class="co-step__hint">{{ __('Kami kirim konfirmasi ke nomor ini begitu pembayaran diterima. Opsional.') }}</p>
                    </div>
                </div>
                <div class="input-group" style="max-width: 360px">
                    <span class="input-group-text"><i class="ri-whatsapp-line"></i></span>
                    <input type="tel" name="phone" inputmode="tel" autocomplete="tel" maxlength="20" class="form-control @error('phone') is-invalid @enderror"
                        value="{{ old('phone', $user->phone ? '0'.substr($user->phone, 2) : '') }}" placeholder="0812 3456 7890" aria-label="{{ __('Nomor WhatsApp') }}">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                @unless ($waEnabled)
                    <div class="form-text">{{ __('Notifikasi WhatsApp sedang tidak aktif; status tetap bisa dilihat di Riwayat Pembelian.') }}</div>
                @endunless
            </section>
        </div>

        <aside class="co-sticky">
            <div class="ticket">
                <div class="ticket__head">
                    <div class="ticket__label">{{ __('Total pembayaran') }}</div>
                    <div class="ticket__amount">{{ $course->priceLabel() }}</div>
                </div>
                <div class="ticket__perf" aria-hidden="true"></div>
                <div class="ticket__body">
                    <div class="ticket__row"><span>{{ __('Harga kursus') }}</span><strong>{{ $course->priceLabel() }}</strong></div>
                    <div class="ticket__row"><span>{{ __('Biaya layanan') }}</span><strong>Rp 0</strong></div>
                    <div class="ticket__row"><span>{{ __('Metode') }}</span><strong>{{ __('Virtual Account') }}</strong></div>
                    <div class="ticket__row ticket__row--total"><span>{{ __('Total') }}</span><strong>{{ $course->priceLabel() }}</strong></div>

                    @if ($gatewayReady && count($banks))
                        <label class="co-agree">
                            <input type="checkbox" name="agree" value="1" class="form-check-input" required @checked(old('agree'))>
                            <span>{{ __('Saya memahami akses kursus aktif setelah pembayaran terverifikasi dan pembayaran yang sudah lunas tidak dapat dibatalkan.') }}</span>
                        </label>
                        @error('agree') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                        <button type="submit" class="btn btn-primary btn-wave co-pay-btn" data-loading-text="{{ __('Membuat tagihan…') }}">
                            <i class="ri-secure-payment-line me-1"></i>{{ __('Buat tagihan VA') }}
                        </button>
                        <div class="co-secure"><i class="ri-shield-check-line"></i>{{ __('Nomor VA unik untuk pesanan Anda') }}</div>
                    @else
                        <div class="co-off mt-3">
                            <i class="ri-error-warning-line"></i>
                            <div><strong>{{ __('Pembayaran online belum tersedia.') }}</strong><br>{{ __('Silakan coba lagi nanti atau hubungi admin.') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </aside>
    </form>
@endsection

@push('scripts')
    <script>
        document.getElementById('checkoutForm')?.addEventListener('submit', function (e) {
            const btn = this.querySelector('[data-loading-text]');
            if (!btn || btn.disabled) { if (btn?.disabled) e.preventDefault(); return; }
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + btn.dataset.loadingText;
        });
    </script>
@endpush
