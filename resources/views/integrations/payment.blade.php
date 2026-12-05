@extends('layouts.app')

@section('title', __('Payment Gateway'))

@push('css')
    <link href="{{ asset('backend/assets/css/commerce.css') }}?v={{ @filemtime(public_path('backend/assets/css/commerce.css')) }}" rel="stylesheet">
@endpush

@section('content')
    @php $opt = fn ($k) => old('options.'.$k, $setting->option($k)); @endphp

    <div class="my-4 page-header-breadcrumb">
        <h1 class="page-title fw-medium fs-18 mb-2">{{ __('Payment Gateway') }}</h1>
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
            <li class="breadcrumb-item">{{ __('Integrasi') }}</li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Payment Gateway') }}</li>
        </ol>
    </div>

    @include('integrations._hero', [
        'icon' => 'ri-bank-card-2-line',
        'title' => __('Payment Gateway'),
        'subtitle' => __('Pembayaran kursus berbayar lewat Virtual Account. Nonaktif = tombol beli disembunyikan dari peserta.'),
    ])

    <div class="gw-stats">
        <div class="gw-stat" style="--c: var(--cm-green)"><span class="gw-stat__icon"><i class="ri-checkbox-circle-line"></i></span>
            <div class="min-w-0"><strong>{{ number_format($stats['paid'], 0, ',', '.') }}</strong><span>{{ __('Transaksi lunas (30 hari)') }}</span></div></div>
        <div class="gw-stat" style="--c: var(--cm-gold)"><span class="gw-stat__icon"><i class="ri-money-dollar-circle-line"></i></span>
            <div class="min-w-0"><strong>Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</strong><span>{{ __('Uang masuk (30 hari)') }}</span></div></div>
        <div class="gw-stat" style="--c: var(--cm-amber)"><span class="gw-stat__icon"><i class="ri-time-line"></i></span>
            <div class="min-w-0"><strong>{{ number_format($stats['pending'], 0, ',', '.') }}</strong><span>{{ __('Menunggu pembayaran') }}</span></div></div>
    </div>

    <div class="gw-layout">
        <form method="post" action="{{ route('integrations.update', 'payment') }}" id="gwForm" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="is_enabled" value="{{ $setting->is_enabled ? 1 : 0 }}">

            <section class="gw-section">
                <div class="gw-section__head">
                    <span class="gw-section__icon"><i class="ri-route-line"></i></span>
                    <div><h3 class="gw-section__title">{{ __('Mode koneksi') }}</h3><p class="gw-section__hint">{{ __('Mulai dari Simulasi untuk uji alur tanpa penyedia. Ganti ke Sandbox/Produksi setelah spesifikasi API diterima.') }}</p></div>
                </div>
                <div class="mode-seg" role="radiogroup" aria-label="{{ __('Mode') }}">
                    @foreach (['simulator' => ['ri-flask-line', __('Tagihan & VA tiruan, bayar lewat halaman simulasi.')], 'sandbox' => ['ri-test-tube-line', __('Server uji penyedia. Uang tidak sungguhan.')], 'production' => ['ri-shield-check-line', __('Transaksi nyata dari peserta.')]] as $mode => [$ic, $desc])
                        <label>
                            <input type="radio" name="mode" value="{{ $mode }}" @checked(old('mode', $setting->mode) === $mode)>
                            <strong><i class="{{ $ic }}"></i>{{ \Illuminate\Support\Str::before(\App\Models\IntegrationSetting::MODES[$mode], ' (') }}</strong>
                            <small>{{ $desc }}</small>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="gw-section" data-live-only>
                <div class="gw-section__head">
                    <span class="gw-section__icon"><i class="ri-plug-line"></i></span>
                    <div><h3 class="gw-section__title">{{ __('Koneksi API') }}</h3><p class="gw-section__hint">{{ __('Token & secret disimpan terenkripsi dan tidak pernah ditampilkan ulang.') }}</p></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label" for="provider">{{ __('Nama penyedia') }}</label>
                        <input type="text" class="form-control @error('provider') is-invalid @enderror" id="provider" name="provider" maxlength="60" value="{{ old('provider', $setting->provider) }}" placeholder="Midtrans, Xendit, Bank…">
                        @error('provider') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-7">
                        <label class="form-label" for="base_url">{{ __('Base URL API') }}</label>
                        <input type="url" class="form-control @error('base_url') is-invalid @enderror" id="base_url" name="base_url" maxlength="500" value="{{ old('base_url', $setting->base_url) }}" placeholder="https://api.penyedia.co.id/v1">
                        @error('base_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="row g-3 mt-0">
                    <div class="col-md-6">@include('integrations._secret', ['key' => 'token', 'label' => __('Token / API key'), 'placeholder' => 'sk_live_…', 'help' => __('Dikirim sebagai header Authorization: Bearer.')])</div>
                    <div class="col-md-6">@include('integrations._secret', ['key' => 'callback_secret', 'label' => __('Callback secret (HMAC)'), 'icon' => 'ri-shield-keyhole-line', 'help' => __('Untuk memverifikasi notifikasi pembayaran.')])</div>
                    <div class="col-md-6">@include('integrations._secret', ['key' => 'merchant_id', 'label' => __('Merchant ID (opsional)'), 'icon' => 'ri-store-2-line'])</div>
                    <div class="col-md-6">
                        <label class="form-label" for="charge_path">{{ __('Endpoint buat tagihan') }}</label>
                        <input type="text" class="form-control cm-mono @error('options.charge_path') is-invalid @enderror" id="charge_path" name="options[charge_path]" value="{{ $opt('charge_path') }}" placeholder="/charges">
                        @error('options.charge_path') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <label class="form-label mt-1">{{ __('URL callback / webhook') }} <span class="cm-muted fw-normal">— {{ __('daftarkan di dasbor penyedia') }}</span></label>
                <div class="copy-field">
                    <code>{{ $callbackUrl }}</code>
                    <button type="button" class="btn btn-sm btn-light" data-copy="{{ $callbackUrl }}" aria-label="{{ __('Salin URL callback') }}"><i class="ri-file-copy-line"></i></button>
                </div>
            </section>

            <section class="gw-section">
                <div class="gw-section__head">
                    <span class="gw-section__icon"><i class="ri-bank-line"></i></span>
                    <div><h3 class="gw-section__title">{{ __('Virtual Account') }}</h3><p class="gw-section__hint">{{ __('Bank yang bisa dipilih peserta saat checkout.') }}</p></div>
                </div>
                @php $activeBanks = (array) old('options.va_banks', $setting->option('va_banks', [])); @endphp
                <div class="chip-checks">
                    @foreach (\App\Models\CourseOrder::VA_BANKS as $code => $name)
                        <label class="chip-check">
                            <input type="checkbox" name="options[va_banks][]" value="{{ $code }}" @checked(in_array($code, $activeBanks, true))>
                            <span class="bank-mono bank--{{ $code }}" aria-hidden="true">{{ \App\Models\CourseOrder::bankShort($code) }}</span>{{ $name }}
                        </label>
                    @endforeach
                </div>
                @error('options.va_banks') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                <div class="row g-3 mt-1">
                    <div class="col-sm-6 col-lg-4">
                        <label class="form-label" for="expiry">{{ __('Batas waktu bayar') }}</label>
                        <div class="input-group">
                            <input type="number" class="form-control @error('options.expiry_minutes') is-invalid @enderror" id="expiry" name="options[expiry_minutes]" min="15" max="10080" value="{{ $opt('expiry_minutes') }}">
                            <span class="input-group-text">{{ __('menit') }}</span>
                            @error('options.expiry_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-text">{{ __('1440 = 24 jam') }}</div>
                    </div>
                </div>
            </section>

            <section class="gw-section" data-live-only>
                <details>
                    <summary class="gw-section__head mb-0" style="cursor:pointer;list-style:none">
                        <span class="gw-section__icon"><i class="ri-code-s-slash-line"></i></span>
                        <div><h3 class="gw-section__title">{{ __('Pemetaan respons (lanjutan)') }}</h3><p class="gw-section__hint">{{ __('Sesuaikan dengan dokumentasi API penyedia. Gunakan titik untuk field bersarang, mis. data.va_number.') }}</p></div>
                    </summary>
                    <div class="row g-3 mt-2">
                        @foreach (['response_va_key' => __('Field nomor VA'), 'response_url_key' => __('Field URL pembayaran'), 'response_reference_key' => __('Field ID transaksi'), 'signature_header' => __('Header tanda tangan callback')] as $k => $label)
                            <div class="col-md-6">
                                <label class="form-label" for="opt-{{ $k }}">{{ $label }}</label>
                                <input type="text" class="form-control cm-mono @error('options.'.$k) is-invalid @enderror" id="opt-{{ $k }}" name="options[{{ $k }}]" value="{{ $opt($k) }}">
                                @error('options.'.$k) <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        @endforeach
                    </div>
                </details>
            </section>

            <div class="gw-savebar">
                <a href="{{ route('payment-gateways.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
                <button type="submit" class="btn btn-primary btn-wave"><i class="ri-save-3-line me-1"></i>{{ __('Simpan pengaturan') }}</button>
            </div>
        </form>

        <aside class="gw-side">
            <section class="gw-section">
                <div class="gw-section__head mb-2">
                    <span class="gw-section__icon"><i class="ri-pulse-line"></i></span>
                    <div><h3 class="gw-section__title">{{ __('Uji koneksi') }}</h3><p class="gw-section__hint">{{ __('Memakai pengaturan yang sudah disimpan.') }}</p></div>
                </div>
                <form method="post" action="{{ route('payment-gateways.test') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary w-100"><i class="ri-flashlight-line me-1"></i>{{ __('Tes sekarang') }}</button>
                </form>
                @if ($setting->last_tested_at)
                    <div class="gw-test-result" style="--c: {{ $setting->last_test_ok ? 'var(--cm-green)' : 'var(--cm-red)' }}">
                        <i class="{{ $setting->last_test_ok ? 'ri-checkbox-circle-fill' : 'ri-close-circle-fill' }}"></i>
                        <div>{{ $setting->last_test_message }}<br><small class="cm-muted">{{ $setting->last_tested_at->timezone(\App\Http\Controllers\FinancialReportController::TZ)->translatedFormat('d M Y, H:i') }} WIB</small></div>
                    </div>
                @endif
            </section>
            <section class="gw-section">
                <h3 class="gw-section__title mb-3">{{ __('Alur pembayaran') }}</h3>
                <ol class="gw-flow">
                    <li><strong>{{ __('Peserta checkout') }}</strong>{{ __('Pilih bank, sistem membuat invoice & meminta nomor VA.') }}</li>
                    <li><strong>{{ __('Peserta transfer') }}</strong>{{ __('Ke nomor VA, nominal persis sesuai tagihan.') }}</li>
                    <li><strong>{{ __('Penyedia kirim callback') }}</strong>{{ __('Ditandatangani HMAC; nominal dicek ulang.') }}</li>
                    <li><strong>{{ __('Otomatis terdaftar') }}</strong>{{ __('Peserta masuk kursus & menerima WA konfirmasi.') }}</li>
                </ol>
            </section>
        </aside>
    </div>
@endsection

@include('integrations._scripts')
