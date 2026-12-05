@if (\App\Support\Impersonation::active())
    @php
        $impUser = auth()->user();
        $impAdmin = \App\Models\User::query()->select(['id', 'name'])->find(\App\Support\Impersonation::impersonatorId());
        $impEndsAt = (\App\Support\Impersonation::startedAt() ?? time()) + \App\Support\Impersonation::MAX_MINUTES * 60;
        $impInitials = collect(preg_split('/\s+/', trim((string) $impUser->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    @endphp
    <div class="imp-bar" role="status" aria-live="polite">
        <span class="imp-bar__eye" aria-hidden="true"><i class="ri-spy-line"></i></span>
        <span class="imp-bar__avatar" aria-hidden="true">{{ $impInitials ?: '?' }}</span>
        <div class="imp-bar__text">
            <span class="imp-bar__kicker">{{ __('Mode peserta') }} · <span class="imp-bar__timer" data-ends="{{ $impEndsAt }}">{{ \App\Support\Impersonation::MAX_MINUTES }}:00</span></span>
            <strong class="imp-bar__name" title="{{ $impUser->email }}">{{ $impUser->name }}</strong>
        </div>
        <form method="POST" action="{{ route('impersonate.stop') }}" class="imp-bar__form">
            @csrf
            <button type="submit" class="imp-bar__btn" title="{{ __('Kembali ke akun :name', ['name' => $impAdmin?->name ?? 'admin']) }}">
                <i class="ri-arrow-go-back-line" aria-hidden="true"></i><span>{{ __('Kembali ke admin') }}</span>
            </button>
        </form>
    </div>
    <style>
        .imp-bar {
            position: fixed; z-index: 1090; left: 50%; bottom: 18px; transform: translateX(-50%);
            display: flex; align-items: center; gap: .6rem; max-width: calc(100vw - 24px);
            padding: .4rem .45rem .4rem .55rem; border-radius: 999px;
            background: #111827; color: #f9fafb;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .35), 0 0 0 3px rgba(245, 158, 11, .55);
        }
        .imp-bar__eye { display: grid; place-items: center; width: 1.9rem; height: 1.9rem; border-radius: 50%; background: #f59e0b; color: #111827; font-size: 1rem; flex-shrink: 0; }
        .imp-bar__avatar { display: grid; place-items: center; width: 1.9rem; height: 1.9rem; margin-left: -.95rem; border-radius: 50%; background: #334155; color: #fff; font-size: .68rem; font-weight: 700; border: 2px solid #111827; flex-shrink: 0; }
        .imp-bar__text { display: flex; flex-direction: column; min-width: 0; line-height: 1.15; }
        .imp-bar__kicker { font-size: .66rem; letter-spacing: .04em; text-transform: uppercase; color: #fbbf24; font-weight: 700; }
        .imp-bar__timer { font-variant-numeric: tabular-nums; }
        .imp-bar__name { font-size: .82rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 16rem; }
        .imp-bar__form { margin: 0; }
        .imp-bar__btn { display: inline-flex; align-items: center; gap: .35rem; border: 0; border-radius: 999px; padding: .45rem .85rem; background: #fff; color: #111827; font-size: .78rem; font-weight: 700; white-space: nowrap; cursor: pointer; }
        .imp-bar__btn:hover, .imp-bar__btn:focus-visible { background: #fde68a; outline: none; }
        [data-theme-mode='dark'] .imp-bar { background: #f8fafc; color: #0f172a; box-shadow: 0 10px 30px rgba(0, 0, 0, .5), 0 0 0 3px rgba(245, 158, 11, .6); }
        [data-theme-mode='dark'] .imp-bar__avatar { background: #cbd5e1; color: #0f172a; border-color: #f8fafc; }
        [data-theme-mode='dark'] .imp-bar__kicker { color: #b45309; }
        [data-theme-mode='dark'] .imp-bar__btn { background: #111827; color: #f9fafb; }
        [data-theme-mode='dark'] .imp-bar__btn:hover { background: #374151; }
        @media (max-width: 575.98px) {
            .imp-bar { left: 12px; right: 12px; bottom: 12px; transform: none; max-width: none; }
            .imp-bar__name { max-width: 100%; }
            .imp-bar__text { flex: 1; }
            .imp-bar__btn span { display: none; }
            .imp-bar__btn { padding: .55rem; }
        }
        body:has(.imp-bar) .main-content { padding-bottom: 5rem; }
    </style>
    <script>
        (function () {
            var el = document.querySelector('.imp-bar__timer');
            if (!el) return;
            var ends = parseInt(el.getAttribute('data-ends'), 10) * 1000;
            var skew = Date.now() - {{ time() }} * 1000;
            function tick() {
                var left = Math.max(0, Math.floor((ends + skew - Date.now()) / 1000));
                el.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
                if (left === 0) { clearInterval(t); setTimeout(function () { location.reload(); }, 1500); }
            }
            var t = setInterval(tick, 1000);
            tick();
        })();
    </script>
@endif
