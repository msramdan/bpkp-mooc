@extends('layouts.auth')

@section('title', __('Daftar Peserta Eksternal') . ' | ' . config('app.brand_display'))

@php
    // Error umum (batas percobaan, bot) dikirim lewat key "email" oleh CreateNewUser:
    // tampilkan di atas form, bukan di bawah kolom email.
    $emailError = $errors->first('email');
    $isGeneral = $emailError && (str_contains($emailError, 'Terlalu banyak') || str_contains($emailError, 'Pendaftaran gagal'));
@endphp

@push('css')
    <style>
        .reg-card .card-body { padding: 2rem 1.25rem; }
        @media (min-width: 576px) { .reg-card .card-body { padding: 2.5rem 2.75rem; } }
        .reg-head { text-align: center; margin-bottom: 1.5rem; }
        .reg-head h1 { font-size: 1.375rem; font-weight: 600; margin-bottom: .35rem; }
        .reg-head p { color: var(--text-muted, #64748b); font-size: .875rem; margin: 0; }
        .reg-switch { display: flex; align-items: center; justify-content: center; gap: .4rem; flex-wrap: wrap; font-size: .8125rem;
            color: var(--text-muted, #64748b); background: rgba(var(--primary-rgb), .06); border-radius: .6rem; padding: .55rem .8rem; margin-bottom: 1.5rem; }
        .reg-switch a { font-weight: 600; }
        .reg-section + .reg-section { margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px dashed var(--default-border, #e2e8f0); }
        .reg-section__title { font-size: .75rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--text-muted, #64748b); margin-bottom: .9rem; }
        .reg-card .form-label { font-size: .8125rem; font-weight: 500; margin-bottom: .35rem; }
        .reg-card .form-control { padding: .6rem .85rem; }
        .reg-card .form-text { font-size: .75rem; }
        .reg-rules { display: flex; flex-wrap: wrap; gap: .35rem .9rem; margin: .5rem 0 0; padding: 0; list-style: none; font-size: .75rem; color: var(--text-muted, #64748b); }
        .reg-rules li { display: inline-flex; align-items: center; gap: .25rem; transition: color .15s ease; }
        .reg-rules li i { font-size: .9rem; }
        .reg-rules li.is-ok { color: #15803d; }
        .reg-agree { font-size: .8125rem; color: var(--text-muted, #64748b); }
    </style>
@endpush

@section('content')
    <div class="container">
        <div class="row justify-content-center authentication authentication-basic align-items-center h-100 py-4">
            <div class="col-xxl-5 col-xl-6 col-lg-7 col-md-9 col-12">
                <div class="position-relative z-3">
                    <div class="mb-3 text-center px-2">
                        <a href="{{ route('landing-page.index') }}" class="text-decoration-none d-inline-block text-white">
                            <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                                <i class="bi bi-mortarboard-fill fs-2 lh-1" aria-hidden="true"></i>
                                <span class="fw-bold fs-3 lh-sm">{{ config('app.brand_display') }}</span>
                            </div>
                            <p class="small text-white mt-2 mb-0 opacity-75">{{ __('LMS kursus Pusdiklatwas.') }}</p>
                        </a>
                    </div>

                    <div class="card custom-card my-4 border reg-card">
                        <div class="card-body">
                            <div class="reg-head">
                                <h1>{{ __('Buat akun peserta') }}</h1>
                                <p>{{ __('Untuk peserta dari luar BPKP/APIP. Semua kolom wajib diisi.') }}</p>
                            </div>

                            <div class="reg-switch">
                                <i class="ri-building-2-line" aria-hidden="true"></i>
                                <span>{{ __('Pegawai BPKP/APIP sudah punya akun.') }}</span>
                                <a href="{{ route('login') }}">{{ __('Masuk dengan email/NIP') }} <i class="ri-arrow-right-line align-middle" aria-hidden="true"></i></a>
                            </div>


                            @if ($isGeneral)
                                <div class="alert alert-danger small py-2" role="alert">{{ $emailError }}</div>
                            @endif

                            <form method="POST" action="{{ route('register') }}" novalidate>
                                @csrf
                                {{-- Jebakan bot: harus kosong --}}
                                <div class="d-none" aria-hidden="true">
                                    <label for="reg-website">Website</label>
                                    <input type="text" name="website" id="reg-website" tabindex="-1" autocomplete="off">
                                </div>

                                <section class="reg-section" aria-labelledby="reg-sec-1">
                                    <h2 class="reg-section__title" id="reg-sec-1">{{ __('Data diri') }}</h2>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label for="reg-name" class="form-label">{{ __('Nama lengkap') }}</label>
                                            <input type="text" name="name" id="reg-name" value="{{ old('name') }}" maxlength="255"
                                                class="form-control @error('name') is-invalid @enderror" placeholder="{{ __('Sesuai identitas, beserta gelar') }}"
                                                autocomplete="name" required autofocus>
                                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @else <div class="form-text">{{ __('Dicetak apa adanya di sertifikat.') }}</div> @enderror
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="reg-instansi" class="form-label">{{ __('Instansi / organisasi') }}</label>
                                            <input type="text" name="instansi" id="reg-instansi" value="{{ old('instansi') }}" maxlength="255"
                                                class="form-control @error('instansi') is-invalid @enderror" placeholder="{{ __('PT Maju Jaya') }}"
                                                autocomplete="organization" required>
                                            @error('instansi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="reg-jabatan" class="form-label">{{ __('Jabatan') }}</label>
                                            <input type="text" name="jabatan" id="reg-jabatan" value="{{ old('jabatan') }}" maxlength="255"
                                                class="form-control @error('jabatan') is-invalid @enderror" placeholder="{{ __('Staf Keuangan') }}"
                                                autocomplete="organization-title" required>
                                            @error('jabatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                </section>

                                <section class="reg-section" aria-labelledby="reg-sec-2">
                                    <h2 class="reg-section__title" id="reg-sec-2">{{ __('Kontak') }}</h2>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <label for="reg-email" class="form-label">Email</label>
                                            <input type="email" name="email" id="reg-email" value="{{ old('email') }}" maxlength="255"
                                                class="form-control {{ $emailError && ! $isGeneral ? 'is-invalid' : '' }}" placeholder="nama@email.com"
                                                autocomplete="email" inputmode="email" required>
                                            @if ($emailError && ! $isGeneral) <div class="invalid-feedback">{{ $emailError }}</div> @else <div class="form-text">{{ __('Dipakai untuk masuk.') }}</div> @endif
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="reg-phone" class="form-label">{{ __('Nomor WhatsApp') }}</label>
                                            <input type="tel" name="phone" id="reg-phone" value="{{ old('phone') }}" maxlength="20" inputmode="tel"
                                                class="form-control @error('phone') is-invalid @enderror" placeholder="0812 3456 7890"
                                                autocomplete="tel" required>
                                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @else <div class="form-text">{{ __('Untuk info kursus & pembayaran.') }}</div> @enderror
                                        </div>
                                    </div>
                                </section>

                                <section class="reg-section" aria-labelledby="reg-sec-3">
                                    <h2 class="reg-section__title" id="reg-sec-3">{{ __('Keamanan akun') }}</h2>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <label for="reg-password" class="form-label">{{ __('Kata sandi') }}</label>
                                            <div class="position-relative">
                                                <input type="password" name="password" id="reg-password" minlength="8"
                                                    class="form-control form-control-password-toggle @error('password') is-invalid @enderror"
                                                    autocomplete="new-password" aria-describedby="reg-rules" required>
                                                <button type="button" class="show-password-button text-muted" onclick="createpassword('reg-password',this)"
                                                    aria-label="{{ __('Show password') }}"><i class="ri-eye-off-line align-middle"></i></button>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="reg-password-confirm" class="form-label">{{ __('Ulangi kata sandi') }}</label>
                                            <div class="position-relative">
                                                <input type="password" name="password_confirmation" id="reg-password-confirm" minlength="8"
                                                    class="form-control form-control-password-toggle" autocomplete="new-password" required>
                                                <button type="button" class="show-password-button text-muted" onclick="createpassword('reg-password-confirm',this)"
                                                    aria-label="{{ __('Show password') }}"><i class="ri-eye-off-line align-middle"></i></button>
                                            </div>
                                        </div>
                                        <div class="col-12 mt-0">
                                            <ul class="reg-rules" id="reg-rules">
                                                <li data-rule="length"><i class="ri-checkbox-blank-circle-line" aria-hidden="true"></i>{{ __('Minimal 8 karakter') }}</li>
                                                <li data-rule="mix"><i class="ri-checkbox-blank-circle-line" aria-hidden="true"></i>{{ __('Huruf & angka') }}</li>
                                                <li data-rule="match"><i class="ri-checkbox-blank-circle-line" aria-hidden="true"></i>{{ __('Kedua kata sandi sama') }}</li>
                                            </ul>
                                            @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                </section>

                                <div class="form-check mt-4">
                                    <input class="form-check-input @error('agree') is-invalid @enderror" type="checkbox" name="agree" id="reg-agree" value="1" @checked(old('agree'))>
                                    <label class="form-check-label reg-agree" for="reg-agree">
                                        {{ __('Data yang saya isi benar, dan saya menyetujui') }}
                                        <a href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('Kebijakan Privasi') }}</a>.
                                    </label>
                                    @error('agree') <div class="invalid-feedback">{{ __('Centang persetujuan ini untuk melanjutkan.') }}</div> @enderror
                                </div>

                                @include('auth.partials.turnstile', ['action' => 'register'])

                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-lg btn-primary">{{ __('Buat akun') }}</button>
                                </div>
                            </form>

                            <p class="text-center text-muted fs-13 mt-4 mb-0">
                                {{ __('Sudah punya akun?') }}
                                <a href="{{ route('login') }}" class="fw-semibold">{{ __('Masuk') }}</a>
                            </p>
                        </div>
                    </div>
                    <p class="text-center small mt-3 mb-0 text-white" style="opacity: 0.75;">
                        &copy; {{ now()->year }} {{ config('app.brand_display') }} · <a href="{{ route('privacy') }}" class="text-white text-decoration-underline">{{ __('Kebijakan Privasi') }}</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var pw = document.getElementById('reg-password');
            var pw2 = document.getElementById('reg-password-confirm');
            if (!pw || !pw2) return;
            var set = function (rule, ok) {
                var li = document.querySelector('#reg-rules [data-rule="' + rule + '"]');
                li.classList.toggle('is-ok', ok);
                li.querySelector('i').className = ok ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line';
            };
            var check = function () {
                set('length', pw.value.length >= 8);
                set('mix', /[A-Za-z]/.test(pw.value) && /\d/.test(pw.value));
                set('match', pw.value.length > 0 && pw.value === pw2.value);
            };
            pw.addEventListener('input', check);
            pw2.addEventListener('input', check);
        })();
    </script>
@endpush
