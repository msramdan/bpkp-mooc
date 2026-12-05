<div class="modal fade" id="importPgModal" tabindex="-1" aria-labelledby="importPgModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('surveys.import-pg.preview', $survey) }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="importPgModalTitle">{{ __('Import Soal Pilihan Ganda') }}</h5>
                        <p class="text-muted mb-0 fs-12">{{ __('Tambahkan banyak soal sekaligus dari file Word atau Excel ke ":title".', ['title' => $survey->title]) }}</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <ol class="import-pg-steps list-unstyled mb-0">
                        <li class="import-pg-step">
                            <span class="import-pg-step__number">1</span>
                            <div class="import-pg-step__body">
                                <h6 class="mb-1">{{ __('Unduh template') }}</h6>
                                <p class="text-muted mb-2">{{ __('Pilih yang paling nyaman. Keduanya berisi contoh soal dan petunjuk pengisian.') }}</p>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('surveys.import-pg.template-word') }}" class="btn btn-sm btn-primary btn-wave">
                                        <i class="ri-file-word-2-line me-1"></i>{{ __('Template Word') }}
                                    </a>
                                    <a href="{{ route('surveys.import-pg.template') }}" class="btn btn-sm btn-success btn-wave">
                                        <i class="ri-file-excel-2-line me-1"></i>{{ __('Template Excel') }}
                                    </a>
                                </div>
                            </div>
                        </li>
                        <li class="import-pg-step">
                            <span class="import-pg-step__number">2</span>
                            <div class="import-pg-step__body">
                                <h6 class="mb-1">{{ __('Isi soal') }}</h6>
                                <div class="import-pg-formats">
                                    <div class="import-pg-format">
                                        <span class="import-pg-format__tag"><i class="ri-file-word-2-line"></i> Word</span>
                                        <p class="text-muted mb-2">{{ __('Ketik soal seperti biasa di bawah judul "SOAL ANDA". Penomoran otomatis Word juga terbaca.') }}</p>
<pre class="import-pg-word mb-0">1. {{ __('Apa kepanjangan dari SPIP?') }}
A. {{ __('Sistem Pengendalian Intern Pemerintah') }}
B. {{ __('Sistem Pengawasan Internal Pusat') }}
<b>Kunci: A</b></pre>
                                    </div>
                                    <div class="import-pg-format">
                                        <span class="import-pg-format__tag import-pg-format__tag--excel"><i class="ri-file-excel-2-line"></i> Excel</span>
                                        <p class="text-muted mb-2">{{ __('Satu baris = satu soal. Isi minimal Pilihan A dan B, lalu pilih huruf kunci dari dropdown.') }}</p>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered mb-0 import-pg-example">
                                        <thead>
                                            <tr>
                                                <th>{{ __('Pertanyaan') }}</th>
                                                <th>{{ __('Pilihan A') }}</th>
                                                <th>{{ __('Pilihan B') }}</th>
                                                <th>…</th>
                                                <th>{{ __('Kunci') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>{{ __('Apa kepanjangan dari SPIP?') }}</td>
                                                <td>{{ __('Sistem Pengendalian Intern Pemerintah') }}</td>
                                                <td>{{ __('Sistem Pengawasan Internal Pusat') }}</td>
                                                <td>…</td>
                                                <td class="text-center fw-semibold text-success">A</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                    </div>
                                </div>
                            </div>
                        </li>
                        <li class="import-pg-step">
                            <span class="import-pg-step__number">3</span>
                            <div class="import-pg-step__body">
                                <h6 class="mb-1">{{ __('Unggah file yang sudah diisi') }}</h6>
                                <p class="text-muted mb-2">{{ __('Soal belum langsung disimpan. Anda akan melihat pratinjau dan bisa memperbaiki baris yang salah terlebih dahulu.') }}</p>
                                <label for="importPgFile" class="import-pg-dropzone">
                                    <i class="ri-upload-cloud-2-line import-pg-dropzone__icon"></i>
                                    <span class="import-pg-dropzone__text" data-empty-text="{{ __('Klik untuk memilih file Word (.docx) atau Excel (.xlsx)') }}">{{ __('Klik untuk memilih file Word (.docx) atau Excel (.xlsx)') }}</span>
                                    <span class="import-pg-dropzone__hint">{{ __('Maksimal 5 MB') }}</span>
                                </label>
                                <input type="file" name="import_file" id="importPgFile" class="d-none" accept=".docx,.xlsx,.xls" required>
                            </div>
                        </li>
                    </ol>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-wave" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary btn-wave" id="importPgSubmit" disabled>
                        <i class="ri-eye-line me-1"></i>{{ __('Lihat Pratinjau') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('css')
    <style>
        .import-pg-step {
            position: relative;
            display: flex;
            gap: 14px;
            padding-bottom: 22px;
        }

        .import-pg-step:last-child {
            padding-bottom: 0;
        }

        .import-pg-step:not(:last-child)::before {
            position: absolute;
            top: 34px;
            bottom: 4px;
            left: 15px;
            width: 2px;
            content: '';
            background-color: var(--default-border, #e9ecef);
        }

        .import-pg-step__number {
            display: flex;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-color: rgb(var(--primary-rgb, 33, 75, 154));
            color: #ffffff;
            font-weight: 600;
        }

        .import-pg-step__body {
            flex: 1;
            min-width: 0;
        }

        .import-pg-example {
            font-size: 12px;
        }

        .import-pg-formats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .import-pg-format {
            min-width: 0;
            padding: 12px;
            border-radius: 10px;
            background-color: rgba(var(--primary-rgb, 33, 75, 154), 0.04);
        }

        .import-pg-format__tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-bottom: 6px;
            padding: 2px 8px;
            border-radius: 999px;
            background-color: rgba(43, 87, 154, 0.12);
            color: #2b579a;
            font-size: 11px;
            font-weight: 700;
        }

        .import-pg-format__tag--excel {
            background-color: rgba(33, 115, 70, 0.12);
            color: #217346;
        }

        .import-pg-word {
            padding: 10px 12px;
            border-radius: 8px;
            background-color: var(--custom-white, #fff);
            border: 1px solid var(--default-border, #e5e7eb);
            font-family: inherit;
            font-size: 12px;
            line-height: 1.6;
            white-space: pre-wrap;
            color: inherit;
        }

        .import-pg-word b {
            color: rgb(var(--success-rgb, 38, 191, 148));
        }

        [data-theme-mode='dark'] .import-pg-format__tag { background-color: rgba(96, 165, 250, 0.16); color: #93c5fd; }
        [data-theme-mode='dark'] .import-pg-format__tag--excel { background-color: rgba(74, 222, 128, 0.14); color: #86efac; }

        @media (max-width: 767.98px) {
            .import-pg-formats { grid-template-columns: 1fr; }
        }

        .import-pg-dropzone {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            padding: 20px 16px;
            border: 2px dashed var(--default-border, #d1d5db);
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }

        .import-pg-dropzone:hover,
        .import-pg-dropzone.is-selected {
            border-color: rgb(var(--success-rgb, 38, 191, 148));
            background-color: rgba(var(--success-rgb, 38, 191, 148), 0.06);
        }

        .import-pg-dropzone__icon {
            font-size: 30px;
            color: rgb(var(--success-rgb, 38, 191, 148));
        }

        .import-pg-dropzone__text {
            font-weight: 600;
            word-break: break-all;
        }

        .import-pg-dropzone__hint {
            font-size: 12px;
            color: var(--text-muted, #6b7280);
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var input = document.getElementById('importPgFile');
            var submit = document.getElementById('importPgSubmit');
            var dropzone = document.querySelector('.import-pg-dropzone');
            var label = document.querySelector('.import-pg-dropzone__text');

            if (!input) {
                return;
            }

            input.addEventListener('change', function () {
                var file = input.files[0];
                label.textContent = file ? file.name : label.dataset.emptyText;
                dropzone.classList.toggle('is-selected', Boolean(file));
                submit.disabled = !file;
            });

            submit.closest('form').addEventListener('submit', function () {
                submit.disabled = true;
                submit.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>' + @json(__('Membaca file...'));
            });
        });
    </script>
@endpush
