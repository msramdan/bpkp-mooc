{{-- Widget Cloudflare Turnstile; tampil hanya bila diaktifkan admin. Pakai: @include('auth.partials.turnstile', ['action' => 'login']) --}}
@inject('turnstile', 'App\Services\Auth\Turnstile')
@if ($siteKey = $turnstile->siteKey())
    <div class="auth-turnstile mt-3" data-sitekey="{{ $siteKey }}" data-action="{{ $action }}"
        data-field="{{ \App\Services\Auth\Turnstile::FIELD }}">
        <noscript><p class="text-danger fs-12 mb-0">{{ __('Aktifkan JavaScript untuk menyelesaikan verifikasi keamanan.') }}</p></noscript>
    </div>
    @error(\App\Services\Auth\Turnstile::FIELD)
        <div class="auth-turnstile-error" role="alert"><i class="ri-error-warning-line" aria-hidden="true"></i>{{ $message }}</div>
    @enderror
    @once
        @push('scripts')
            <script>
                // Render eksplisit: ukuran standar 300x65; kolom yang lebih sempit dari 300px memakai mode compact (150x140).
                window.onMoocTurnstileLoad = function () {
                    document.querySelectorAll('.auth-turnstile[data-sitekey]').forEach(function (box) {
                        if (box.dataset.rendered) return;
                        box.dataset.rendered = '1';
                        window.turnstile.render(box, {
                            sitekey: box.dataset.sitekey,
                            action: box.dataset.action,
                            theme: 'light',
                            language: 'id',
                            size: box.clientWidth >= 300 ? 'normal' : 'compact',
                            'response-field-name': box.dataset.field
                        });
                    });
                };
            </script>
            <script src="{{ \App\Services\Auth\Turnstile::SCRIPT_URL }}?render=explicit&onload=onMoocTurnstileLoad" async defer></script>
        @endpush
        @push('css')
            <style>
                .auth-turnstile { display: flex; justify-content: center; min-height: 65px; }
                .auth-turnstile iframe { max-width: 100%; }
                .auth-turnstile-error { display: flex; align-items: flex-start; justify-content: center; gap: .35rem; margin-top: .5rem; font-size: .8125rem; color: var(--danger-color, #dc2626); text-align: center; }
                .auth-turnstile-error i { font-size: 1rem; line-height: 1.1; }
            </style>
        @endpush
    @endonce
@endif
