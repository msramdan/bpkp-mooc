{{-- Pemilih sumber file di form aktivitas: unggah baru atau pilih dari File Manager. $field: video | berkas --}}
<div class="fm-source" role="tablist" data-fm-source="{{ $field }}">
    <button type="button" role="tab" class="is-active" data-mode="upload" aria-selected="true"><i class="ri-upload-2-line"></i>{{ __('Unggah baru') }}</button>
    <button type="button" role="tab" data-mode="library" aria-selected="false"><i class="ri-folder-2-line"></i>{{ __('Pilih dari File Manager') }}</button>
</div>
<div class="fm-picker" data-fm-library="{{ $field }}" hidden>
    <div class="fm-picker__filters">
        <input type="search" class="form-control form-control-sm" maxlength="100" data-fm-q
               placeholder="{{ __('Cari nama file atau judul pelatihan') }}" aria-label="{{ __('Cari file') }}">
        <select class="form-select form-select-sm" data-fm-cat aria-label="{{ __('Kategori') }}">
            <option value="">{{ __('Semua kategori') }}</option>
            @foreach ($fmCategories ?? [] as $cat)
                <option value="{{ $cat }}">{{ $cat }}</option>
            @endforeach
        </select>
    </div>
    <ul class="fm-picker__list" data-fm-list role="listbox" aria-label="{{ __('Daftar file') }}"></ul>
</div>
<div class="fm-picked" data-fm-picked="{{ $field }}" hidden>
    <span class="fm-pick__icon" data-fm-picked-icon><i class="ri-file-line"></i></span>
    <div class="fm-picked__text">
        <div class="fm-pick__name" data-fm-picked-name></div>
        <div class="fm-pick__meta" data-fm-picked-meta></div>
    </div>
    <button type="button" class="btn btn-sm btn-light" data-fm-unpick>{{ __('Ganti') }}</button>
</div>
