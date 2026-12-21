@can('course create')
    @php $nextBatch = \App\Services\CourseDuplicator::nextBatchNumber($model); @endphp
    <button type="button"
        class="{{ $class ?? 'btn btn-sm btn-warning btn-icon btn-wave' }}"
        title="{{ __('Duplikasi untuk batch baru') }}"
        data-bs-toggle="modal" data-bs-target="#courseDuplicateModal"
        data-duplicate-url="{{ route('courses.duplicate', $model) }}"
        data-duplicate-source="{{ __('Dari: :judul', ['judul' => $model->judul]) }}"
        data-duplicate-title="{{ \App\Services\CourseDuplicator::suggestedTitle($model, $nextBatch) }}"
        data-duplicate-batch="{{ $nextBatch }}"
        data-duplicate-paid="{{ $model->requiresPayment() ? '1' : '0' }}">
        <i class="ri-file-copy-2-line" aria-hidden="true"></i>@isset($label)<span class="ms-1">{{ $label }}</span>@endisset
    </button>
@endcan
