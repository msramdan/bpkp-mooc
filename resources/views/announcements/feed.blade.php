@extends('layouts.app')

@section('title', __('Pengumuman'))

@section('content')
    @php $tz = \App\Http\Requests\AnnouncementRequest::TZ; @endphp

    <div class="my-4 page-header-breadcrumb d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h1 class="page-title fw-medium fs-18 mb-2">{{ __('Pengumuman') }}</h1>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ auth()->user()->hasRole(\App\Support\Roles::PESERTA) ? route('peserta.dashboard') : route('dashboard') }}">{{ __('Beranda') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('Pengumuman') }}</li>
            </ol>
        </div>
    </div>

    @php
        $catIcons = ['mendesak' => 'ri-alarm-warning-line', 'penting' => 'ri-error-warning-line', 'info' => 'ri-information-line'];
        $catCounts = $announcements->countBy('category');
        $newCount = $announcements->reject(fn ($a) => in_array($a->id, $seenIds, true))->count();
        $now = now($tz);
    @endphp

    <section class="ann-board">
        <div class="ann-board__head">
            <span class="ann-board__icon" aria-hidden="true"><i class="ri-megaphone-fill"></i></span>
            <div class="min-w-0">
                <h2 class="ann-board__title">{{ __('Papan Pengumuman') }}</h2>
                <p class="ann-board__sub">
                    @if ($announcements->isEmpty())
                        {{ __('Belum ada pengumuman yang sedang berlaku untuk Anda.') }}
                    @else
                        {{ __(':n pengumuman berlaku', ['n' => $announcements->count()]) }}@if ($newCount > 0) · <b>{{ __(':n baru', ['n' => $newCount]) }}</b>@endif
                    @endif
                </p>
            </div>
        </div>
        @if ($announcements->count() > 1)
            <div class="ann-filter" role="tablist" aria-label="{{ __('Filter kategori') }}">
                <button type="button" class="is-active" data-ann-filter="all" role="tab" aria-selected="true">{{ __('Semua') }} <span>{{ $announcements->count() }}</span></button>
                @foreach (\App\Models\Announcement::CATEGORIES as $key => $label)
                    @if ($catCounts->get($key))
                        <button type="button" class="ann-cat--{{ $key }}" data-ann-filter="{{ $key }}" role="tab" aria-selected="false"><i class="ann-dot"></i>{{ __($label) }} <span>{{ $catCounts->get($key) }}</span></button>
                    @endif
                @endforeach
            </div>
        @endif
    </section>

    @if ($announcements->isEmpty())
        <div class="ann-empty">
            <i class="ri-inbox-2-line" aria-hidden="true"></i>
            <h6 class="fw-semibold mb-1">{{ __('Belum ada pengumuman') }}</h6>
            <p class="mb-0 fs-13">{{ __('Pengumuman baru akan muncul di sini dan sebagai pop up setelah Anda login.') }}</p>
        </div>
    @else
        <ol class="ann-timeline">
            @foreach ($announcements as $a)
                @php
                    $date = ($a->starts_at ?? $a->created_at)->timezone($tz);
                    $isNew = ! in_array($a->id, $seenIds, true);
                    $endsSoon = $a->ends_at && $a->ends_at->timezone($tz)->lte($now->copy()->addDays(2));
                @endphp
                <li class="ann-tl ann-cat--{{ $a->category }} {{ $isNew ? 'is-new' : '' }}" id="pengumuman-{{ $a->id }}" data-ann-cat="{{ $a->category }}">
                    <time class="ann-tl__date" datetime="{{ $date->toIso8601String() }}">
                        <span class="ann-tl__day">{{ $date->format('d') }}</span>
                        <span class="ann-tl__mon">{{ $date->translatedFormat('M Y') }}</span>
                    </time>
                    <span class="ann-tl__node" aria-hidden="true"><i class="{{ $catIcons[$a->category] ?? 'ri-notification-3-line' }}"></i></span>
                    <article class="ann-tl__card">
                        <header class="ann-tl__top">
                            <span class="ann-chip"><span class="ann-dot"></span>{{ \App\Models\Announcement::CATEGORIES[$a->category] ?? $a->category }}</span>
                            @if ($isNew)
                                <span class="ann-new">{{ __('BARU') }}</span>
                            @endif
                            <span class="ann-tl__when">
                                <span class="ann-tl__mdate">{{ $date->translatedFormat('d M Y') }} · </span>{{ $date->diffForHumans() }}
                            </span>
                        </header>
                        <h3 class="ann-tl__title">{{ $a->title }}</h3>
                        @include('announcements.partials.content', ['a' => $a])
                        @if ($a->ends_at)
                            <footer class="ann-tl__foot {{ $endsSoon ? 'is-soon' : '' }}">
                                <i class="ri-timer-line" aria-hidden="true"></i>{{ __('Berlaku s.d. :d WIB', ['d' => $a->ends_at->timezone($tz)->translatedFormat('d M Y, H:i')]) }}
                            </footer>
                        @endif
                    </article>
                </li>
            @endforeach
        </ol>
        <p class="ann-filter-empty d-none" data-ann-empty>{{ __('Tidak ada pengumuman pada kategori ini.') }}</p>
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            var tabs = document.querySelectorAll('[data-ann-filter]');
            if (!tabs.length) return;
            var items = document.querySelectorAll('[data-ann-cat]');
            var empty = document.querySelector('[data-ann-empty]');
            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    var cat = tab.getAttribute('data-ann-filter');
                    tabs.forEach(function (t) { var on = t === tab; t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
                    var shown = 0;
                    items.forEach(function (it) { var ok = cat === 'all' || it.getAttribute('data-ann-cat') === cat; it.hidden = !ok; if (ok) shown++; });
                    if (empty) empty.classList.toggle('d-none', shown > 0);
                });
            });
        })();
    </script>
@endpush
