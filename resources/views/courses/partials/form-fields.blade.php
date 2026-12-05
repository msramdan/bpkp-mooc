@php
    $course = $course ?? null;
    $startsAt = old('starts_at', optional($course?->starts_at)->format('Y-m-d\TH:i'));
    $endsAt = old('ends_at', optional($course?->ends_at)->format('Y-m-d\TH:i'));
    $currentThumb = $course?->thumbnail_url;
    $learningCategories = \App\Models\LearningCategory::query()->orderBy('name')->get(['id', 'name']);
    $kompetensiTags = app(\App\Services\TnaKompetensiService::class)->names();
    $selectedTags = collect(old('tags', $course?->relationLoaded('tags')
        ? $course->tags->pluck('name')->all()
        : ($course?->tags()->pluck('name')->all() ?? [])
    ))->map(fn ($name) => (string) $name)->all();
    // Tag tersimpan tetap tampil walau namanya sudah tidak ada di TNA.
    $tagOptions = collect($kompetensiTags)->merge($selectedTags)->unique()->values();
    $selectedKategori = old('kategori', $course?->kategori);
    $selectedInstansi = old('instansi', $course?->instansi ?? 'Internal');
    $forumOpen = old('is_forum_open', $course?->is_forum_open ?? false);
@endphp
<div class="course-form-moodle">
    <div class="course-form-section">
        <h3 class="course-form-section__title">{{ __('Umum') }}</h3>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">{{ __('Nama kursus') }} <span class="text-danger">*</span></label>
                <input type="text" name="judul" class="form-control @error('judul') is-invalid @enderror"
                    value="{{ old('judul', $course?->judul) }}" required maxlength="255"
                    placeholder="{{ __('Contoh: Audit Intern dan Perkembangan Teknologi Informasi') }}">
                @error('judul')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label d-block mb-2">{{ __('Instansi') }} <span class="text-danger">*</span></label>
                <div class="course-form-radio-group">
                    <div class="form-check course-form-radio">
                        <input
                            class="form-check-input @error('instansi') is-invalid @enderror"
                            type="radio"
                            name="instansi"
                            id="instansi-internal-{{ $course?->id ?? 'new' }}"
                            value="Internal"
                            @checked($selectedInstansi === 'Internal')
                        >
                        <label class="form-check-label" for="instansi-internal-{{ $course?->id ?? 'new' }}">
                            {{ __('Internal') }}
                        </label>
                    </div>
                    <div class="form-check course-form-radio">
                        <input
                            class="form-check-input @error('instansi') is-invalid @enderror"
                            type="radio"
                            name="instansi"
                            id="instansi-eksternal-{{ $course?->id ?? 'new' }}"
                            value="Eksternal"
                            @checked($selectedInstansi === 'Eksternal')
                        >
                        <label class="form-check-label" for="instansi-eksternal-{{ $course?->id ?? 'new' }}">
                            {{ __('Eksternal') }}
                        </label>
                    </div>
                </div>
                @error('instansi')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">{{ __('Kategori') }} <span class="text-danger">*</span></label>
                <select
                    name="kategori"
                    class="form-select course-form-native-select @error('kategori') is-invalid @enderror"
                    data-searchable-select
                    data-placeholder="{{ __('Pilih kategori...') }}"
                    data-search-placeholder="{{ __('Cari kategori') }}"
                    required
                >
                    <option value="">{{ __('Pilih kategori...') }}</option>
                    @foreach ($learningCategories as $category)
                        <option value="{{ $category->name }}" @selected($selectedKategori === $category->name)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('kategori')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">{{ __('Nomor ID kursus') }}</label>
                <input type="text" name="id_number" class="form-control @error('id_number') is-invalid @enderror"
                    value="{{ old('id_number', $course?->id_number) }}" maxlength="100">
                @error('id_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">{{ __('Tag Kompetensi') }}</label>
                <select
                    name="tags[]"
                    id="courseTagSelect-{{ $course?->id ?? 'new' }}"
                    class="form-select course-form-native-select course-form-native-select--multi @error('tags') is-invalid @enderror"
                    data-searchable-select
                    data-search-placeholder="{{ __('Cari kompetensi') }}"
                    data-placeholder="{{ __('Pilih satu atau lebih kompetensi...') }}"
                    multiple>
                    @foreach ($tagOptions as $tagName)
                        <option value="{{ $tagName }}" @selected(in_array($tagName, $selectedTags, true))>
                            {{ $tagName }}
                        </option>
                    @endforeach
                </select>
                @if ($kompetensiTags === [])
                    <div class="form-text text-warning">{{ __('Data kompetensi dari Aplikasi TNA belum dapat dimuat.') }}</div>
                @else
                    <div class="form-text">{{ __('Sumber: Kamus Kompetensi Aplikasi TNA.') }}</div>
                @endif
                @error('tags')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @error('tags.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">{{ __('Tanggal mulai') }}</label>
                <input type="datetime-local" name="starts_at" class="form-control @error('starts_at') is-invalid @enderror"
                    value="{{ $startsAt }}">
                @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label d-flex align-items-center justify-content-between gap-2">
                    <span>{{ __('Tanggal selesai') }}</span>
                    <span class="form-check mb-0">
                        <input type="hidden" name="ends_at_enabled" value="0">
                        <input type="checkbox" name="ends_at_enabled" value="1" class="form-check-input"
                            id="endsAtEnabled-{{ $course?->id ?? 'new' }}" @checked(old('ends_at_enabled', $course?->ends_at_enabled))
                            onchange="document.getElementById('endsAtInput-{{ $course?->id ?? 'new' }}').disabled = !this.checked">
                        <label class="form-check-label" for="endsAtEnabled-{{ $course?->id ?? 'new' }}">{{ __('Aktifkan') }}</label>
                    </span>
                </label>
                <input type="datetime-local" name="ends_at" id="endsAtInput-{{ $course?->id ?? 'new' }}"
                    class="form-control @error('ends_at') is-invalid @enderror"
                    value="{{ $endsAt }}"
                    @disabled(! old('ends_at_enabled', $course?->ends_at_enabled))>
                @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    <div class="course-form-section mt-4">
        <h3 class="course-form-section__title">{{ __('Deskripsi') }}</h3>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">{{ __('Ringkasan kursus') }}</label>
                <textarea name="deskripsi" rows="5" class="form-control @error('deskripsi') is-invalid @enderror"
                    placeholder="{{ __('Ringkasan singkat tentang kursus...') }}">{{ old('deskripsi', $course?->deskripsi) }}</textarea>
                @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    <div class="course-form-section mt-4">
        <h3 class="course-form-section__title">{{ __('Gambar kursus') }}</h3>
        <div class="row g-3 align-items-start">
            <div class="col-md-4">
                <div class="course-thumb-preview">
                    <img
                        src="{{ $currentThumb }}"
                        alt="{{ __('Pratinjau thumbnail') }}"
                        id="courseThumbPreview-{{ $course?->id ?? 'new' }}"
                        class="course-thumb-preview__img"
                        onerror="this.onerror=null;this.src='{{ asset(config('mooc.course_placeholder', 'images/course-no-image.png')) }}';"
                    >
                </div>
            </div>
            <div class="col-md-8">
                <label class="form-label">{{ __('Thumbnail') }}</label>
                <input type="file" name="thumbnail_file" accept="image/png,image/jpeg,image/jpg,image/webp,image/gif"
                    class="form-control @error('thumbnail_file') is-invalid @enderror"
                    data-thumb-preview="courseThumbPreview-{{ $course?->id ?? 'new' }}">
                <div class="form-text">{{ __('Unggah gambar JPG/PNG/WebP (maks. 2 MB). Kosongkan untuk tetap memakai gambar saat ini / default.') }}</div>
                @error('thumbnail_file')<div class="invalid-feedback">{{ $message }}</div>@enderror

                @if ($course?->hasUsableThumbnail())
                    <div class="form-check mt-2">
                        <input type="checkbox" name="remove_thumbnail" value="1" class="form-check-input" id="removeThumb-{{ $course->id }}">
                        <label class="form-check-label" for="removeThumb-{{ $course->id }}">{{ __('Hapus thumbnail (pakai default)') }}</label>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="course-form-section mt-4">
        <div class="form-check form-switch mb-3">
            <input type="hidden" name="is_forum_open" value="0">
            <input type="checkbox" name="is_forum_open" value="1" class="form-check-input"
                id="isForumOpen-{{ $course?->id ?? 'new' }}"
                role="switch"
                @checked($forumOpen)>
            <label class="form-check-label" for="isForumOpen-{{ $course?->id ?? 'new' }}">
                {{ __('Buka forum') }}
            </label>
        </div>
        <div class="form-text">{{ __('Jika aktif, peserta dapat membuka forum diskusi khusus untuk kursus ini dan admin dapat memantau semua percakapan.') }}</div>
    </div>

    @once
        @push('css')
            <link href="{{ asset('backend/assets/css/commerce.css') }}?v={{ @filemtime(public_path('backend/assets/css/commerce.css')) }}" rel="stylesheet">
        @endpush
        @push('scripts')
            <script>
                // Gratis / Berbayar: tampilkan input harga hanya bila berbayar, format ribuan saat mengetik.
                document.addEventListener('change', function (e) {
                    if (!e.target.matches('[data-price-mode]')) return;
                    const box = e.target.closest('.course-form-section').querySelector('[data-price-box]');
                    const paid = e.target.value === '1';
                    box.hidden = !paid;
                    box.querySelector('input').required = paid;
                    if (paid) box.querySelector('input').focus();
                });
                document.addEventListener('input', function (e) {
                    if (!e.target.matches('[data-price-input]')) return;
                    const digits = e.target.value.replace(/\D/g, '').replace(/^0+/, '');
                    e.target.value = digits ? Number(digits).toLocaleString('id-ID') : '';
                });
            </script>
        @endpush
    @endonce
    @php
        $pid = $course?->id ?? 'new';
        $isPaidOld = (bool) old('is_paid', $course?->is_paid ?? false);
        $priceOld = old('price', $course?->price ? number_format($course->price, 0, ',', '.') : '');
    @endphp
    <div class="course-form-section mt-4">
        <h3 class="course-form-section__title">{{ __('Harga') }}</h3>
        <div class="price-seg" role="radiogroup" aria-label="{{ __('Jenis kursus') }}">
            <label><input type="radio" name="is_paid" value="0" data-price-mode @checked(! $isPaidOld)><i class="ri-gift-line"></i>{{ __('Gratis') }}</label>
            <label><input type="radio" name="is_paid" value="1" data-price-mode @checked($isPaidOld)><i class="ri-price-tag-3-line"></i>{{ __('Berbayar') }}</label>
        </div>
        <div class="mt-3" data-price-box @if (! $isPaidOld) hidden @endif>
            <label class="form-label" for="price-{{ $pid }}">{{ __('Harga kursus') }}</label>
            <div class="input-group price-input">
                <span class="input-group-text">Rp</span>
                <input type="text" inputmode="numeric" name="price" id="price-{{ $pid }}" data-price-input value="{{ $priceOld }}"
                    class="form-control cm-num @error('price') is-invalid @enderror" placeholder="150.000" maxlength="15" @required($isPaidOld)>
                @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="form-text">{{ __('Peserta membayar lewat Virtual Account dan langsung terdaftar setelah lunas. Minimal Rp 1.000.') }}</div>
        </div>
    </div>

    <div class="course-form-section mt-4">
        <div class="form-check form-switch">
            <input type="hidden" name="is_published" value="0">
            <input type="checkbox" name="is_published" value="1" class="form-check-input"
                id="isPublished-{{ $course?->id ?? 'new' }}"
                role="switch"
                @checked(old('is_published', $course?->is_published ?? true))>
            <label class="form-check-label" for="isPublished-{{ $course?->id ?? 'new' }}">
                {{ __('Publikasikan ke katalog peserta') }}
            </label>
        </div>
        <div class="form-text">{{ __('Jika aktif, kursus tampil di katalog dan bisa didaftarkan peserta.') }}</div>
    </div>
</div>
