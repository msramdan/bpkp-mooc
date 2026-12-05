@php
    $isEnrolled = $enrolledIds->contains($course->id);
    $isPaid = $course->requiresPayment();
    $pendingOrderId = ($pendingOrders ?? collect())->get($course->id);
@endphp

<article class="peserta-kursus-card peserta-kursus-card--elevated peserta-katalog-item{{ $isEnrolled ? ' peserta-kursus-card--enrolled' : '' }}"
    data-kategori="{{ $course->kategori }}"
    data-search="{{ strtolower($course->judul.' '.$course->kode.' '.$course->kategori.' '.$course->instruktur.' '.$course->level) }}">
    <div class="peserta-kursus-card__media">
        <x-course-thumbnail :course="$course" class="peserta-kursus-card__image" />
        <div class="peserta-kursus-card__media-shade" aria-hidden="true"></div>
        @if ($isEnrolled)
            <span class="peserta-kursus-card__status peserta-kursus-card__status--success">{{ __('Sudah terdaftar') }}</span>
        @else
            <span class="peserta-kursus-card__status peserta-kursus-card__status--primary">{{ __($course->level) }}</span>
        @endif
        <span class="peserta-kursus-card__duration">
            {{ $course->modul_total }} {{ __('topik') }}
        </span>
    </div>
    <div class="peserta-kursus-card__body">
        <div class="price-row">
            <span class="peserta-kursus-card__category">{{ $course->kategori }}</span>
            <span class="price-tag {{ $isPaid ? 'price-tag--paid' : 'price-tag--free' }}">
                @if ($isPaid)
                    <i class="ri-price-tag-3-line" aria-hidden="true"></i>{{ $course->priceLabel() }}
                @else
                    {{ __('Gratis') }}
                @endif
            </span>
        </div>
        <h3 class="peserta-kursus-card__title">{{ $course->judul }}</h3>
        <p class="peserta-kursus-card__instructor">
            <i class="bi bi-person-circle"></i>
            <span>{{ $course->instruktur }}</span>
        </p>
        <div class="peserta-kursus-card__footer">
            <span class="peserta-kursus-card__chip">{{ $course->kode }}</span>
            <span class="peserta-kursus-card__chip peserta-kursus-card__chip--muted">
                {{ $course->modul_total }} {{ __('topik') }}
            </span>
            <span class="peserta-kursus-card__chip peserta-kursus-card__chip--muted">
                {{ $course->enrollments_count }} {{ __('peserta') }}
            </span>
        </div>
        <div class="peserta-kursus-card__actions">
            @if ($isEnrolled)
                <a href="{{ route('peserta.kursus.show', $course) }}" class="btn btn-success btn-wave peserta-kursus-card__cta w-100">
                    {{ __('Buka kursus') }}
                </a>
            @elseif ($isPaid && $pendingOrderId)
                <a href="{{ route('peserta.pembelian.show', $pendingOrderId) }}" class="btn btn-warning btn-wave peserta-kursus-card__cta w-100">
                    <i class="ri-time-line me-1" aria-hidden="true"></i>{{ __('Lanjutkan pembayaran') }}
                </a>
            @elseif ($isPaid)
                <a href="{{ route('peserta.katalog.beli', $course) }}" class="btn btn-primary btn-wave peserta-kursus-card__cta w-100">
                    <i class="ri-shopping-bag-3-line me-1" aria-hidden="true"></i>{{ __('Beli kursus') }}
                </a>
            @else
                <form action="{{ route('peserta.katalog.enroll', $course) }}" method="post">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-wave peserta-kursus-card__cta w-100">
                        {{ __('Daftar kursus') }}
                    </button>
                </form>
            @endif
        </div>
    </div>
</article>
