@extends('layouts.app')

@section('title', __('File Manager'))

@push('css')
    <link href="{{ asset('backend') }}/assets/css/file-manager.css?v={{ @filemtime(public_path('backend/assets/css/file-manager.css')) ?: time() }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $hasFilter = $filters['q'] !== '' || $filters['kind'] !== '' || $filters['kategori'] !== '' || $filters['sort'] !== 'terbaru';
        $kindUrl = fn ($k) => route('media-files.index', array_filter([...$filters, 'kind' => $k, 'sort' => $filters['sort'] === 'terbaru' ? null : $filters['sort']]));
        $totalAll = $kindCounts->sum();
    @endphp

    <div class="my-4 page-header-breadcrumb d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h1 class="page-title fw-medium fs-18 mb-2">{{ __('File Manager') }}</h1>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('File Manager') }}</li>
            </ol>
        </div>
        <button type="button" class="btn btn-primary btn-wave" data-fm-toggle-upload aria-expanded="false" aria-controls="fmUpload">
            <i class="ri-upload-cloud-2-line me-1"></i>{{ __('Unggah file') }}
        </button>
    </div>

    <div class="fm-stats">
        <div class="fm-stat">
            <strong>{{ number_format($stats['files'], 0, ',', '.') }}</strong>
            <span>{{ __('File tersimpan') }}</span>
        </div>
        <div class="fm-stat">
            <strong>{{ \App\Services\MediaLibrary::humanSize($stats['size']) }}</strong>
            <span>{{ __('Total ukuran') }}</span>
        </div>
        <div class="fm-stat">
            <strong>{{ number_format($stats['shared'], 0, ',', '.') }}</strong>
            <span>{{ __('Dipakai lebih dari 1 aktivitas') }}</span>
        </div>
        <div class="fm-stat fm-stat--saved">
            <strong>{{ \App\Services\MediaLibrary::humanSize($stats['saved']) }}</strong>
            <span>{{ __('Storage dihemat') }} <em>· {{ __('tanpa upload ulang') }}</em></span>
        </div>
    </div>

    {{-- Unggah --}}
    <section class="fm-upload" id="fmUpload" hidden aria-label="{{ __('Unggah file') }}">
        <label class="fm-drop" data-fm-drop>
            <input type="file" multiple data-fm-input
                   accept="{{ collect($uploadLimits['mimes'])->map(fn ($m) => '.'.$m)->implode(',') }}">
            <div class="fm-drop__icon"><i class="ri-upload-cloud-2-line" aria-hidden="true"></i></div>
            <div class="fm-drop__title">{{ __('Tarik file ke sini atau klik untuk memilih') }}</div>
            <p class="fm-drop__hint">
                {{ __('Dokumen maks :doc MB (:docs). Video maks :vid MB (:vids). Hingga 20 file sekaligus.', [
                    'doc' => round($uploadLimits['doc_max_kb'] / 1024),
                    'docs' => strtoupper(implode(', ', $uploadLimits['doc_mimes'])),
                    'vid' => round($uploadLimits['video_max_kb'] / 1024),
                    'vids' => strtoupper(implode(', ', $uploadLimits['video_mimes'])),
                ]) }}
            </p>
        </label>
        <div class="fm-upload__bar">
            <label for="fmUploadKategori" class="fs-13 text-muted mb-0">{{ __('Kategori') }}</label>
            <select id="fmUploadKategori" class="form-select form-select-sm" data-fm-kategori>
                <option value="">{{ __('Tanpa kategori') }}</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
            <span class="fs-12 text-muted">{{ __('File yang isinya sama dengan file lama otomatis tidak disimpan ulang.') }}</span>
        </div>
        <ul class="fm-queue" data-fm-queue aria-live="polite"></ul>
    </section>

    {{-- Filter --}}
    <form method="GET" class="fm-toolbar" role="search" data-fm-filter>
        @if ($filters['kind'] !== '')
            <input type="hidden" name="kind" value="{{ $filters['kind'] }}">
        @endif
        <div class="input-group fm-search">
            <span class="input-group-text bg-transparent"><i class="ri-search-line"></i></span>
            <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" class="form-control"
                   placeholder="{{ __('Cari nama file atau judul pelatihan') }}" aria-label="{{ __('Cari file') }}">
        </div>
        <select name="kategori" class="form-select" aria-label="{{ __('Kategori') }}" data-fm-autosubmit>
            <option value="">{{ __('Semua kategori') }}</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected($filters['kategori'] === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
        <select name="sort" class="form-select" aria-label="{{ __('Urutkan') }}" data-fm-autosubmit>
            @foreach ($sorts as $key => $label)
                <option value="{{ $key }}" @selected($filters['sort'] === $key)>{{ __($label) }}</option>
            @endforeach
        </select>
        @if ($hasFilter)
            <a href="{{ route('media-files.index') }}" class="btn btn-light"><i class="ri-close-line me-1"></i>{{ __('Reset') }}</a>
        @endif
    </form>

    <nav class="fm-kinds" aria-label="{{ __('Jenis file') }}">
        <a href="{{ $kindUrl(null) }}" class="{{ $filters['kind'] === '' ? 'is-active' : '' }}">{{ __('Semua') }} <b>{{ number_format($totalAll, 0, ',', '.') }}</b></a>
        @foreach (\App\Models\MediaFile::KINDS as $key => $label)
            @if (($kindCounts[$key] ?? 0) > 0 || $filters['kind'] === $key)
                <a href="{{ $kindUrl($key) }}" class="{{ $filters['kind'] === $key ? 'is-active' : '' }}">{{ __($label) }} <b>{{ number_format($kindCounts[$key] ?? 0, 0, ',', '.') }}</b></a>
            @endif
        @endforeach
    </nav>

    @if ($files->isEmpty())
        <div class="fm-empty">
            <i class="ri-folder-open-line" aria-hidden="true"></i>
            <h6 class="fw-semibold mb-1 text-body">{{ $hasFilter ? __('Tidak ada file yang cocok') : __('Belum ada file') }}</h6>
            <p class="mb-3 fs-13">
                {{ $hasFilter
                    ? __('Coba kata kunci lain, atau cari dengan judul pelatihan yang memakai file tersebut.')
                    : __('Unggah berkas dan video materi sekali, lalu pilih ulang dari form aktivitas kursus mana pun.') }}
            </p>
            @unless ($hasFilter)
                <button type="button" class="btn btn-primary" data-fm-toggle-upload><i class="ri-upload-cloud-2-line me-1"></i>{{ __('Unggah file') }}</button>
            @endunless
        </div>
    @else
        <div class="fm-grid">
            @foreach ($files as $file)
                @php
                    $courseNames = $usages[$file->path] ?? [];
                    $uses = (int) $file->usage_count;
                @endphp
                <article class="fm-card fm-kind--{{ $file->kind }}">
                    <button type="button" class="fm-thumb" data-fm-detail="{{ route('media-files.show', $file) }}"
                            aria-label="{{ __('Lihat detail :t', ['t' => $file->title]) }}">
                        @if ($file->kind === 'gambar')
                            <img src="{{ $file->url() }}" alt="" loading="lazy">
                        @elseif ($file->kind === 'video')
                            <video src="{{ $file->url() }}#t=2" muted playsinline preload="metadata" tabindex="-1" aria-hidden="true"></video>
                            <span class="fm-play"><i class="ri-play-fill" aria-hidden="true"></i></span>
                        @else
                            <i class="{{ $file->icon() }}" aria-hidden="true"></i>
                        @endif
                        <span class="fm-ext">{{ $file->extension }}</span>
                    </button>
                    <div class="fm-card__body">
                        <h2 class="fm-card__title" title="{{ $file->title }}">{{ $file->title }}</h2>
                        <div class="fm-card__meta">
                            <span>{{ \App\Services\MediaLibrary::humanSize($file->size) }}</span>
                            <span>{{ $file->created_at?->translatedFormat('d M Y') }}</span>
                        </div>
                        @if ($uses === 0)
                            <div class="fm-usage is-unused"><i class="ri-error-warning-line"></i><span>{{ __('Belum dipakai kursus mana pun') }}</span></div>
                        @else
                            <div class="fm-usage {{ $uses > 1 ? 'is-shared' : '' }}" title="{{ implode(', ', $courseNames) }}">
                                <i class="ri-links-line"></i>
                                <span>{{ trans_choice(':n aktivitas', $uses, ['n' => $uses]) }} · {{ \Illuminate\Support\Str::limit(implode(', ', $courseNames), 80) }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="fm-card__foot">
                        <span class="fm-chip" title="{{ $file->kategori ?: __('Tanpa kategori') }}">{{ $file->kategori ?: __('Tanpa kategori') }}</span>
                        <div class="fm-card__btns">
                            <button type="button" class="btn btn-sm btn-light" data-fm-detail="{{ route('media-files.show', $file) }}" title="{{ __('Detail & pemakaian') }}" aria-label="{{ __('Detail & pemakaian') }}"><i class="ri-information-line"></i></button>
                            <a href="{{ $file->url() }}" target="_blank" rel="noopener" class="btn btn-sm btn-light" title="{{ __('Buka') }}" aria-label="{{ __('Buka file') }}"><i class="ri-external-link-line"></i></a>
                            @if ($uses > 0)
                                <span class="btn btn-sm btn-light fm-lock" tabindex="0" title="{{ __('Masih dipakai kursus, tidak bisa dihapus dari sini') }}" aria-label="{{ __('Terkunci: masih dipakai') }}"><i class="ri-lock-line"></i></span>
                            @else
                                <button type="button" class="btn btn-sm btn-danger-light" data-fm-delete="{{ route('media-files.destroy', $file) }}"
                                        data-title="{{ $file->title }}" title="{{ __('Hapus') }}" aria-label="{{ __('Hapus') }}"><i class="ri-delete-bin-line"></i></button>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-3">{{ $files->links() }}</div>
    @endif

    {{-- Detail file --}}
    <div class="offcanvas offcanvas-end fm-detail" tabindex="-1" id="fmDetail" aria-labelledby="fmDetailTitle" style="--bs-offcanvas-width: 460px">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title text-truncate" id="fmDetailTitle">{{ __('Detail file') }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Tutup') }}"></button>
        </div>
        <div class="offcanvas-body" data-fm-detail-body>
            <div class="text-muted fs-13">{{ __('Memuat...') }}</div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.FM_CONFIG = {
            storeUrl: @json(route('media-files.store')),
            categories: @json($categories),
            videoExts: @json($uploadLimits['video_mimes']),
            docMaxKb: {{ (int) $uploadLimits['doc_max_kb'] }},
            videoMaxKb: {{ (int) $uploadLimits['video_max_kb'] }},
            i18n: {
                uploading: @json(__('Mengunggah')),
                saved: @json(__('Tersimpan')),
                reused: @json(__('Dipakai ulang')),
                failed: @json(__('Gagal')),
                tooBig: @json(__('Ukuran melebihi batas')),
                doneReload: @json(__('Selesai. Memuat ulang daftar...')),
                deleteTitle: @json(__('Hapus file?')),
                deleteText: @json(__('File akan dihapus permanen dari storage.')),
                yesDelete: @json(__('Ya, hapus')),
                cancel: @json(__('Batal')),
                save: @json(__('Simpan')),
                title: @json(__('Nama file')),
                category: @json(__('Kategori')),
                noCategory: @json(__('Tanpa kategori')),
                type: @json(__('Jenis')),
                size: @json(__('Ukuran')),
                original: @json(__('Nama asli')),
                uploadedAt: @json(__('Diunggah')),
                usedIn: @json(__('Dipakai di')),
                notUsed: @json(__('Belum dipakai di kursus mana pun. File ini bisa dipilih dari form aktivitas (Berkas, Video, atau Penugasan).')),
                open: @json(__('Buka di tab baru')),
                copied: @json(__('Tautan disalin')),
                copy: @json(__('Salin tautan')),
                noPreview: @json(__('Pratinjau tidak tersedia untuk jenis file ini.')),
                error: @json(__('Terjadi kesalahan. Coba lagi.')),
            }
        };
    </script>
    <script src="{{ asset('backend') }}/assets/js/media-library.js?v={{ @filemtime(public_path('backend/assets/js/media-library.js')) ?: time() }}"></script>
@endpush
