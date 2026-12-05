{{-- SweetAlert2 konfirmasi bahaya: .js-delete-confirm di <form> | opsional data-swal-* | API: BpkpSwal.confirmDanger(opts) --}}
<script>
    (function(w) {
        'use strict';
        if (typeof Swal === 'undefined') {
            return;
        }

        var defaults = {
            title: @json(__('Delete this record?')),
            text: @json(__('This action cannot be undone.')),
            confirmButtonText: @json(__('Yes, delete')),
            cancelButtonText: @json(__('Back')),
            icon: 'warning',
            position: 'center',
        };

        w.BpkpSwal = w.BpkpSwal || {};

        function pick(v, fallback) {
            return (v != null && v !== '') ? v : fallback;
        }

        w.BpkpSwal.confirmDanger = function(opts) {
            opts = opts || {};
            return Swal.fire({
                title: pick(opts.title, defaults.title),
                text: pick(opts.text, defaults.text),
                icon: pick(opts.icon, defaults.icon),
                position: pick(opts.position, defaults.position),
                showCancelButton: true,
                focusCancel: true,
                confirmButtonText: pick(opts.confirmButtonText, defaults.confirmButtonText),
                cancelButtonText: pick(opts.cancelButtonText, defaults.cancelButtonText),
                customClass: {
                    popup: 'bpkp-swal-confirm-danger',
                    confirmButton: 'btn btn-danger btn-wave me-2 px-4',
                    cancelButton: 'btn btn-light btn-wave px-4'
                },
                buttonsStyling: false
            });
        };

        w.BpkpSwal.alert = function(message, title, icon = 'warning') {
            return Swal.fire({
                title: title || @json(__('Pemberitahuan Sistem')),
                text: message,
                icon: icon,
                confirmButtonText: @json(__('Mengerti')),
                customClass: {
                    confirmButton: 'btn btn-primary btn-wave px-4'
                },
                buttonsStyling: false
            });
        };

        var originalAlert = w.alert;
        w.alert = function(message, title, icon) {
            if (typeof Swal !== 'undefined') {
                return w.BpkpSwal.alert(message, title, icon);
            }
            return originalAlert(message);
        };

        document.addEventListener('DOMContentLoaded', function() {
            // Konfirmasi "Masuk sebagai peserta" (nama dimasukkan sebagai teks, bukan HTML).
            document.body.addEventListener('click', function(e) {
                var btn = e.target.closest('.js-impersonate');
                if (!btn) {
                    return;
                }
                e.preventDefault();
                var form = btn.closest('form');
                if (!form || btn.disabled) {
                    return;
                }
                Swal.fire({
                    title: @json(__('Masuk sebagai peserta?')),
                    text: @json(__('Anda akan melihat aplikasi sebagai :name. Semua aksi tercatat atas nama peserta dan di log admin. Password peserta tidak bisa diubah. Sesi berakhir otomatis dalam :m menit.', ['m' => \App\Support\Impersonation::MAX_MINUTES])).replace(':name', btn.getAttribute('data-name') || ''),
                    icon: 'question',
                    showCancelButton: true,
                    focusCancel: true,
                    confirmButtonText: @json(__('Ya, masuk')),
                    cancelButtonText: @json(__('Batal')),
                    customClass: {
                        confirmButton: 'btn btn-warning btn-wave me-2 px-4',
                        cancelButton: 'btn btn-light btn-wave px-4'
                    },
                    buttonsStyling: false
                }).then(function(result) {
                    if (result.isConfirmed) {
                        btn.disabled = true;
                        form.submit();
                    }
                });
            });

            document.body.addEventListener('click', function(e) {
                var btn = e.target.closest('.js-delete-confirm');
                if (!btn) {
                    return;
                }
                e.preventDefault();
                var form = btn.closest('form');
                if (!form) {
                    return;
                }
                var payload = {};
                if (btn.hasAttribute('data-swal-title')) {
                    payload.title = btn.getAttribute('data-swal-title');
                }
                if (btn.hasAttribute('data-swal-text')) {
                    payload.text = btn.getAttribute('data-swal-text');
                }
                if (btn.hasAttribute('data-swal-confirm')) {
                    payload.confirmButtonText = btn.getAttribute('data-swal-confirm');
                }
                if (btn.hasAttribute('data-swal-cancel')) {
                    payload.cancelButtonText = btn.getAttribute('data-swal-cancel');
                }
                w.BpkpSwal.confirmDanger(payload).then(function(result) {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    })(window);
</script>
