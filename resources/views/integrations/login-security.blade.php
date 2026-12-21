@extends('layouts.app')

@section('title', __('Keamanan Login'))

@push('css')
    <link href="{{ asset('backend/assets/css/commerce.css') }}?v={{ @filemtime(public_path('backend/assets/css/commerce.css')) }}" rel="stylesheet">
    <style>
        .ls-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; align-items: start; }
        @media (max-width: 991.98px) { .ls-grid { grid-template-columns: 1fr; } }
        .ls-status { display: inline-flex; align-items: center; gap: .35rem; font-size: .75rem; font-weight: 600; padding: .2rem .55rem; border-radius: 999px; }
        .ls-status--on { background: rgba(22, 163, 74, .12); color: #15803d; }
        .ls-status--off { background: rgba(100, 116, 139, .14); color: #475569; }
        [data-theme-mode='dark'] .ls-status--on { color: #4ade80; }
        [data-theme-mode='dark'] .ls-status--off { color: #cbd5e1; }
        .ls-steps { margin: 0; padding-left: 1.1rem; font-size: .8125rem; color: var(--text-muted, #64748b); }
        .ls-steps li + li { margin-top: .3rem; }
        .ls-copy { display: flex; gap: .4rem; align-items: center; }
        .ls-copy code { flex: 1; min-width: 0; overflow-wrap: anywhere; padding: .4rem .6rem; border-radius: .4rem; background: rgba(var(--primary-rgb), .07); font-size: .78rem; }
        .ls-note { display: flex; gap: .5rem; padding: .65rem .8rem; border-radius: .6rem; font-size: .8125rem; background: rgba(245, 158, 11, .12); color: #92400e; }
        [data-theme-mode='dark'] .ls-note { color: #fcd34d; }
        .ls-card-foot { display: flex; justify-content: space-between; align-items: center; gap: .75rem; flex-wrap: wrap; margin-top: 1rem; }
    </style>
@endpush

@section('content')
    <div class="my-4 page-header-breadcrumb">
        <h1 class="page-title fw-medium fs-18 mb-2">{{ __('Keamanan Login') }}</h1>
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
            <li class="breadcrumb-item">{{ __('Integrasi') }}</li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('Keamanan Login') }}</li>
        </ol>
    </div>

    @if ($isIpHost)
        <div class="ls-note mb-3" role="note">
            <i class="ri-error-warning-line fs-16" aria-hidden="true"></i>
            <div>{{ __('Aplikasi sedang dibuka lewat alamat IP (:host). Cloudflare Turnstile dan Google hanya menerima nama domain, dan Google mewajibkan HTTPS. Aktifkan keduanya setelah domain (mis. mooc.bpkp.go.id) sudah mengarah ke server ini.', ['host' => $host]) }}</div>
        </div>
    @endif

    <div class="ls-grid">
        @foreach ([
            ['setting' => $turnstile, 'type' => 'turnstile', 'icon' => 'ri-shield-check-line', 'title' => __('Cloudflare Turnstile'),
             'sub' => __('Verifikasi "bukan robot" di halaman login dan registrasi, tanpa teka-teki gambar.'),
             'public' => ['site_key', __('Site key')], 'secret' => ['secret_key', __('Secret key')]],
            ['setting' => $google, 'type' => 'google_login', 'icon' => 'ri-google-fill', 'title' => __('Login dengan Google'),
             'sub' => __('Peserta bisa masuk atau mendaftar memakai akun Google. Akun admin tetap wajib memakai password.'),
             'public' => ['client_id', __('Client ID')], 'secret' => ['client_secret', __('Client secret')]],
        ] as $card)
            @php
                $s = $card['setting'];
                $bag = $errors->getBag($card['type']);
                $masked = $s->maskedCredential($card['secret'][0]);
                $ready = $s->is_enabled && filled($s->option($card['public'][0])) && $masked;
                $old = fn (string $k, $default) => $bag->any() ? old($k, $default) : $default;
            @endphp
            <form method="post" action="{{ route('login-securities.update', $card['type']) }}" class="gw-section mb-0" novalidate>
                @csrf
                @method('PUT')
                <div class="gw-section__head">
                    <span class="gw-section__icon"><i class="{{ $card['icon'] }}" aria-hidden="true"></i></span>
                    <div class="flex-grow-1">
                        <h2 class="gw-section__title d-flex align-items-center gap-2 flex-wrap">{{ $card['title'] }}
                            <span class="ls-status {{ $ready ? 'ls-status--on' : 'ls-status--off' }}"><i class="{{ $ready ? 'ri-checkbox-circle-line' : 'ri-pause-circle-line' }}" aria-hidden="true"></i>{{ $ready ? __('Aktif') : __('Nonaktif') }}</span>
                        </h2>
                        <p class="gw-section__hint">{{ $card['sub'] }}</p>
                    </div>
                </div>

                @if ($bag->any())
                    <div class="alert alert-danger py-2 fs-13" role="alert">{{ $bag->first() }}</div>
                @endif

                <div class="mb-3">
                    <label class="form-label" for="{{ $card['type'] }}-public">{{ $card['public'][1] }}</label>
                    <input type="text" class="form-control @if ($bag->has('public_key')) is-invalid @endif" id="{{ $card['type'] }}-public" name="public_key"
                        maxlength="255" spellcheck="false" autocomplete="off" value="{{ $old('public_key', $s->option($card['public'][0])) }}">
                </div>
                <div class="mb-2">
                    <label class="form-label" for="{{ $card['type'] }}-secret">{{ $card['secret'][1] }}</label>
                    <div class="input-group">
                        <input type="password" class="form-control @if ($bag->has('secret_key')) is-invalid @endif" id="{{ $card['type'] }}-secret" name="secret_key"
                            maxlength="255" spellcheck="false" autocomplete="new-password" placeholder="{{ $masked ? __('Kosongkan bila tidak diubah') : '' }}">
                        <button class="btn btn-light" type="button" data-reveal="#{{ $card['type'] }}-secret" aria-label="{{ __('Tampilkan') }}"><i class="ri-eye-line"></i></button>
                    </div>
                    <div class="mt-1 fs-12">
                        @if ($masked)
                            <span class="secret-saved"><i class="ri-lock-2-line"></i>{{ __('Tersimpan') }} <code>{{ $masked }}</code></span>
                            <label class="secret-clear"><input type="checkbox" class="form-check-input mt-0" name="clear_secret" value="1">{{ __('hapus') }}</label>
                        @else
                            <span class="form-text">{{ __('Disimpan terenkripsi, tidak pernah ditampilkan ulang.') }}</span>
                        @endif
                    </div>
                </div>

                @if ($card['type'] === 'google_login')
                    <div class="mb-3">
                        <label class="form-label">{{ __('Authorized redirect URI (isi di Google Cloud Console)') }}</label>
                        <div class="ls-copy"><code>{{ $callbackUrl }}</code>
                            <button type="button" class="btn btn-sm btn-light" data-copy="{{ $callbackUrl }}" aria-label="{{ __('Salin') }}"><i class="ri-file-copy-line"></i></button></div>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="allow_registration" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="google-allow-reg" name="allow_registration" value="1" @checked($old('allow_registration', $s->option('allow_registration', true)))>
                        <label class="form-check-label" for="google-allow-reg">{{ __('Email Google yang belum terdaftar otomatis dibuatkan akun peserta eksternal') }}</label>
                    </div>
                    <ol class="ls-steps">
                        <li>{{ __('Google Cloud Console → APIs & Services → Credentials → Create OAuth client ID (Web application).') }}</li>
                        <li>{{ __('Isi Authorized redirect URI di atas, lalu salin Client ID dan Client secret ke sini.') }}</li>
                        <li>{{ __('OAuth consent screen: atur nama aplikasi & logo, lalu Publish app.') }}</li>
                    </ol>
                @else
                    <div class="mb-3">
                        <label class="form-label">{{ __('Hostname (isi di Cloudflare Turnstile)') }}</label>
                        <div class="ls-copy"><code>{{ $host }}</code>
                            <button type="button" class="btn btn-sm btn-light" data-copy="{{ $host }}" aria-label="{{ __('Salin') }}"><i class="ri-file-copy-line"></i></button></div>
                    </div>
                    <ol class="ls-steps">
                        <li>{{ __('Cloudflare dashboard → Turnstile → Add widget, mode Managed.') }}</li>
                        <li>{{ __('Tambahkan hostname domain MOOC, lalu salin Site key dan Secret key ke sini.') }}</li>
                        <li>{{ __('Bila Cloudflare tidak bisa dihubungi, login tetap berjalan (dicatat di log) agar pengguna tidak terkunci.') }}</li>
                    </ol>
                @endif

                <div class="ls-card-foot">
                    <div class="form-check form-switch m-0">
                        <input type="hidden" name="is_enabled" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="{{ $card['type'] }}-enabled" name="is_enabled" value="1" @checked($old('is_enabled', $s->is_enabled))>
                        <label class="form-check-label fw-medium" for="{{ $card['type'] }}-enabled">{{ __('Aktifkan') }}</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-wave"><i class="ri-save-3-line me-1" aria-hidden="true"></i>{{ __('Simpan') }}</button>
                </div>
            </form>
        @endforeach
    </div>
@endsection

@include('integrations._scripts')
