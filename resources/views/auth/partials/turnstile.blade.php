{{-- Widget Cloudflare Turnstile; tampil hanya bila diaktifkan admin. Pakai: @include('auth.partials.turnstile', ['action' => 'login']) --}}
@inject('turnstile', 'App\Services\Auth\Turnstile')
@if ($siteKey = $turnstile->siteKey())
    <div class="auth-turnstile mt-3">
        <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" data-action="{{ $action }}" data-theme="light"
            data-language="id" data-size="flexible" data-response-field-name="{{ \App\Services\Auth\Turnstile::FIELD }}"></div>
        <noscript><p class="text-danger fs-12 mb-0">{{ __('Aktifkan JavaScript untuk menyelesaikan verifikasi keamanan.') }}</p></noscript>
    </div>
    @error(\App\Services\Auth\Turnstile::FIELD)
        <div class="auth-turnstile-error" role="alert"><i class="ri-error-warning-line" aria-hidden="true"></i>{{ $message }}</div>
    @enderror
    @once
        @push('scripts')
            <script>
                // Widget Turnstile minimal 300px; di kolom yang lebih sempit (login, HP) diperkecil proporsional agar tidak keluar kotak.
                (function () {
                    var fit = function () {
                        document.querySelectorAll('.auth-turnstile').forEach(function (box) {
                            var widget = box.querySelector('.cf-turnstile');
                            var ratio = Math.min(1, box.clientWidth / 300);
                            widget.style.width = ratio < 1 ? '300px' : '';
                            widget.style.transform = ratio < 1 ? 'scale(' + ratio + ')' : '';
                            widget.style.transformOrigin = 'left top';
                            box.style.height = ratio < 1 ? Math.ceil(65 * ratio) + 'px' : '';
                        });
                    };
                    window.addEventListener('resize', fit);
                    document.addEventListener('DOMContentLoaded', fit);
                })();
            </script>
            <script src="{{ \App\Services\Auth\Turnstile::SCRIPT_URL }}" async defer></script>
        @endpush
        @push('css')
            <style>.auth-turnstile { min-height: 0; overflow: visible; } .auth-turnstile .cf-turnstile { min-height: 65px; } .auth-turnstile-error { display: flex; align-items: flex-start; gap: .35rem; margin-top: .5rem; font-size: .8125rem; color: var(--danger-color, #dc2626); } .auth-turnstile-error i { font-size: 1rem; line-height: 1.1; }</style>
        @endpush
    @endonce
@endif
