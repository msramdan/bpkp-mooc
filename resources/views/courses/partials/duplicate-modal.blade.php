{{--
    Modal duplikasi kursus (batch baru). Dipakai di daftar & detail kursus.
    Tombol pemicu: data-bs-toggle="modal" data-bs-target="#courseDuplicateModal" + data-duplicate-url,
    data-duplicate-title, data-duplicate-source, data-duplicate-batch, data-duplicate-paid.
--}}
@php $dupErrors = $errors->getBag('duplicateCourse'); @endphp
<div class="modal fade course-duplicate-modal" id="courseDuplicateModal" tabindex="-1" aria-labelledby="courseDuplicateTitle" aria-hidden="true"
    @if ($dupErrors->any()) data-reopen="1" data-reopen-url="{{ old('_duplicate_url') }}" @endif>
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <form method="POST" action="{{ old('_duplicate_url', '#') }}" class="modal-content" id="courseDuplicateForm">
            @csrf
            <input type="hidden" name="_duplicate_url" value="{{ old('_duplicate_url') }}">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-16 fw-semibold" id="courseDuplicateTitle">{{ __('Duplikasi kursus (batch baru)') }}</h2>
                    <p class="text-muted fs-12 mb-0" data-dup-source-label>{{ old('_duplicate_source') }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="_duplicate_source" value="{{ old('_duplicate_source') }}">

                @if ($dupErrors->any())
                    <div class="alert alert-danger py-2 fs-13" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($dupErrors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row gy-3">
                    <div class="col-sm-9">
                        <label for="dup-judul" class="form-label">{{ __('Judul kursus baru') }} <span class="text-danger">*</span></label>
                        <input type="text" id="dup-judul" name="judul" maxlength="255" required class="form-control @if ($dupErrors->has('judul')) is-invalid @endif"
                            value="{{ old('judul') }}">
                    </div>
                    <div class="col-sm-3">
                        <label for="dup-batch" class="form-label">{{ __('Batch') }} <span class="text-danger">*</span></label>
                        <input type="number" id="dup-batch" name="batch" min="1" max="999" required class="form-control @if ($dupErrors->has('batch')) is-invalid @endif"
                            value="{{ old('batch') }}">
                    </div>
                    <div class="col-sm-6">
                        <label for="dup-starts" class="form-label">{{ __('Tanggal mulai') }}</label>
                        <input type="datetime-local" id="dup-starts" name="starts_at" class="form-control" value="{{ old('starts_at') }}">
                    </div>
                    <div class="col-sm-6">
                        <label for="dup-ends" class="form-label">{{ __('Tanggal selesai') }}</label>
                        <input type="datetime-local" id="dup-ends" name="ends_at" class="form-control @if ($dupErrors->has('ends_at')) is-invalid @endif"
                            value="{{ old('ends_at') }}">
                    </div>
                    <div class="col-12" data-dup-price-row>
                        <div class="form-check form-switch">
                            <input type="hidden" name="copy_price" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="dup-copy-price" name="copy_price" value="1" @checked(old('copy_price', '1') === '1')>
                            <label class="form-check-label" for="dup-copy-price">{{ __('Salin harga kursus berbayar') }}</label>
                        </div>
                    </div>
                </div>

                <div class="course-duplicate-modal__scope mt-3">
                    <div>
                        <p class="course-duplicate-modal__scope-title"><i class="ri-checkbox-circle-line text-success" aria-hidden="true"></i>{{ __('Ikut disalin') }}</p>
                        <ul>
                            <li>{{ __('Info kursus, thumbnail & tag') }}</li>
                            <li>{{ __('Semua topik & aktivitas beserta pengaturannya') }}</li>
                            <li>{{ __('Bank soal, kuesioner & template sertifikat') }}</li>
                        </ul>
                    </div>
                    <div>
                        <p class="course-duplicate-modal__scope-title"><i class="ri-close-circle-line text-danger" aria-hidden="true"></i>{{ __('Tidak disalin') }}</p>
                        <ul>
                            <li>{{ __('Peserta terdaftar & progres') }}</li>
                            <li>{{ __('Nilai, jawaban & tugas') }}</li>
                            <li>{{ __('Sertifikat terbit, pembelian & forum') }}</li>
                        </ul>
                    </div>
                </div>
                <p class="text-muted fs-12 mt-3 mb-0"><i class="ri-information-line me-1" aria-hidden="true"></i>{{ __('Kursus hasil duplikasi berstatus Draft, jadi belum terlihat peserta sampai dipublikasikan.') }}</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                <button type="submit" class="btn btn-primary" data-dup-submit>
                    <i class="ri-file-copy-2-line me-1" aria-hidden="true"></i>{{ __('Duplikasi') }}
                </button>
            </div>
        </form>
    </div>
</div>

@once
    @push('css')
        <style>
            .course-duplicate-modal .modal-content { border-radius: 1rem; }
            .course-duplicate-modal__scope {
                display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem;
                padding: 0.85rem 1rem; border-radius: 0.75rem; background: rgba(var(--primary-rgb), 0.06);
                font-size: 0.8125rem;
            }
            .course-duplicate-modal__scope ul { margin: 0; padding-left: 1.1rem; color: var(--text-muted, #6c757d); }
            .course-duplicate-modal__scope-title { display: flex; align-items: center; gap: 0.35rem; font-weight: 600; margin-bottom: 0.35rem; }
            @media (max-width: 575.98px) {
                .course-duplicate-modal__scope { grid-template-columns: 1fr; }
                .course-duplicate-modal .modal-content { border-radius: 0; }
            }
        </style>
    @endpush
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var modal = document.getElementById('courseDuplicateModal');
                if (!modal) return;
                var form = document.getElementById('courseDuplicateForm');
                var set = function (name, value) { var el = form.querySelector('[name="' + name + '"]'); if (el) el.value = value; };

                modal.addEventListener('show.bs.modal', function (event) {
                    var btn = event.relatedTarget;
                    if (!btn || !btn.dataset.duplicateUrl) return; // dibuka ulang setelah gagal validasi: biarkan isian lama
                    form.action = btn.dataset.duplicateUrl;
                    set('_duplicate_url', btn.dataset.duplicateUrl);
                    set('_duplicate_source', btn.dataset.duplicateSource || '');
                    set('judul', btn.dataset.duplicateTitle || '');
                    set('batch', btn.dataset.duplicateBatch || '');
                    set('starts_at', '');
                    set('ends_at', '');
                    modal.querySelector('[data-dup-source-label]').textContent = btn.dataset.duplicateSource || '';
                    modal.querySelector('[data-dup-price-row]').hidden = btn.dataset.duplicatePaid !== '1';
                    modal.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
                    var alert = modal.querySelector('.alert-danger'); if (alert) alert.remove();
                });

                form.addEventListener('submit', function () {
                    var submit = form.querySelector('[data-dup-submit]');
                    submit.disabled = true;
                    submit.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>' + @json(__('Menduplikasi...'));
                });

                if (modal.dataset.reopen === '1' && window.bootstrap) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @endpush
@endonce
