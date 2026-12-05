@push('scripts')
    <script>
        document.querySelectorAll('[data-reveal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.querySelector(btn.dataset.reveal);
                if (!input) return;
                input.type = input.type === 'password' ? 'text' : 'password';
                btn.querySelector('i').className = input.type === 'password' ? 'ri-eye-line' : 'ri-eye-off-line';
            });
        });
        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                navigator.clipboard?.writeText(btn.dataset.copy);
                const old = btn.innerHTML; btn.innerHTML = '<i class="ri-check-line"></i>';
                setTimeout(function () { btn.innerHTML = old; }, 1400);
            });
        });
        // Field koneksi hanya relevan bila bukan mode simulasi
        const syncMode = function () {
            const mode = document.querySelector('input[name="mode"]:checked')?.value;
            document.querySelectorAll('[data-live-only]').forEach(function (el) { el.classList.toggle('opacity-50', mode === 'simulator'); });
        };
        document.querySelectorAll('input[name="mode"]').forEach(function (r) { r.addEventListener('change', syncMode); });
        syncMode();
    </script>
@endpush
