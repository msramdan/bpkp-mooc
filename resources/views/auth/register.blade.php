@extends('layouts.auth')

@section('title', __('Daftar Peserta Eksternal') . ' | ' . config('app.brand_display'))

@section('content')
    <div class="container">
        <div class="row justify-content-center authentication authentication-basic align-items-center h-100 py-4">
            <div class="col-xxl-6 col-xl-7 col-lg-8 col-md-10 col-12">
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

                    <div class="card custom-card my-4 border position-relative">
                        <div class="card-body p-4 p-sm-5">
                            <p class="h4 fw-semibold mb-1 text-center">{{ __('Daftar Peserta Eksternal') }}</p>
                            <p class="mb-3 text-muted fw-normal text-center">
                                {{ __('Untuk peserta dari luar BPKP/APIP yang ingin mengikuti kursus.') }}
                            </p>

                            <div class="alert alert-primary small d-flex gap-2 align-items-start" role="note">
                                <i class="ri-information-line fs-16 lh-1 mt-1" aria-hidden="true"></i>
                                <span>{{ __('Pegawai BPKP/APIP yang sudah punya akun MOOC tidak perlu mendaftar. Silakan langsung masuk menggunakan email atau NIP.') }}</span>
                            </div>

                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <ul class="mb-0 ps-3 small">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('register') }}" novalidate>
                                @csrf
                                {{-- Jebakan bot: harus kosong --}}
                                <div class="d-none" aria-hidden="true">
                                    <label for="reg-website">Website</label>
                                    <input type="text" name="website" id="reg-website" tabindex="-1" autocomplete="off">
                                </div>

                                <div class="row gy-3">
                                    <div class="col-12">
                                        <label for="reg-name" class="form-label text-default">{{ __('Nama lengkap') }} <span class="text-danger">*</span></label>
                                        <input type="text" name="name" id="reg-name" value="{{ old('name') }}" maxlength="255"
                                            class="form-control @error('name') is-invalid @enderror" placeholder="{{ __('Nama sesuai identitas, beserta gelar') }}"
                                            autocomplete="name" required autofocus>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="reg-email" class="form-label text-default">{{ __('Email') }} <span class="text-danger">*</span></label>
                                        <input type="email" name="email" id="reg-email" value="{{ old('email') }}" maxlength="255"
                                            class="form-control @error('email') is-invalid @enderror" placeholder="nama@instansi.go.id"
                                            autocomplete="email" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="reg-phone" class="form-label text-default">{{ __('Nomor WhatsApp') }} <span class="text-danger">*</span></label>
                                        <input type="tel" name="phone" id="reg-phone" value="{{ old('phone') }}" maxlength="20" inputmode="tel"
                                            class="form-control @error('phone') is-invalid @enderror" placeholder="081234567890"
                                            autocomplete="tel" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="reg-instansi" class="form-label text-default">{{ __('Instansi / organisasi') }} <span class="text-danger">*</span></label>
                                        <input type="text" name="instansi" id="reg-instansi" value="{{ old('instansi') }}" maxlength="255"
                                            class="form-control @error('instansi') is-invalid @enderror" placeholder="{{ __('Contoh: PT Maju Jaya, Universitas ...') }}"
                                            autocomplete="organization" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="reg-jabatan" class="form-label text-default">{{ __('Jabatan') }} <span class="text-danger">*</span></label>
                                        <input type="text" name="jabatan" id="reg-jabatan" value="{{ old('jabatan') }}" maxlength="255"
                                            class="form-control @error('jabatan') is-invalid @enderror" placeholder="{{ __('Contoh: Staf Keuangan, Mahasiswa') }}"
                                            autocomplete="organization-title" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="reg-password" class="form-label text-default">{{ __('Password') }} <span class="text-danger">*</span></label>
                                        <div class="position-relative">
                                            <input type="password" name="password" id="reg-password" minlength="8"
                                                class="form-control form-control-password-toggle @error('password') is-invalid @enderror"
                                                placeholder="{{ __('Minimal 8 karakter') }}" autocomplete="new-password" required>
                                            <button type="button" class="show-password-button text-muted" onclick="createpassword('reg-password',this)"
                                                aria-label="{{ __('Show password') }}"><i class="ri-eye-off-line align-middle"></i></button>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="reg-password-confirm" class="form-label text-default">{{ __('Ulangi password') }} <span class="text-danger">*</span></label>
                                        <div class="position-relative">
                                            <input type="password" name="password_confirmation" id="reg-password-confirm" minlength="8"
                                                class="form-control form-control-password-toggle" placeholder="{{ __('Ketik ulang password') }}"
                                                autocomplete="new-password" required>
                                            <button type="button" class="show-password-button text-muted" onclick="createpassword('reg-password-confirm',this)"
                                                aria-label="{{ __('Show password') }}"><i class="ri-eye-off-line align-middle"></i></button>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input @error('agree') is-invalid @enderror" type="checkbox" name="agree" id="reg-agree" value="1" @checked(old('agree'))>
                                            <label class="form-check-label text-muted fs-13" for="reg-agree">
                                                {{ __('Saya menyatakan data yang saya isi benar dan dapat dipertanggungjawabkan.') }}
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                @include('auth.partials.turnstile', ['action' => 'register'])
                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-lg btn-primary">{{ __('Daftar') }}</button>
                                </div>
                            </form>

                            @include('auth.partials.google-button', ['label' => __('Daftar dengan Google')])

                            <p class="text-center text-muted mt-4 mb-0">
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
