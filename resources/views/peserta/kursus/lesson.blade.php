@extends('layouts.app')

@section('title', $lesson->judul)

@push('css')
    <link href="{{ asset('backend') }}/assets/css/peserta-kursus-detail.css" rel="stylesheet">
    <link href="{{ asset('backend/assets/css/peserta-lesson.css') }}?v={{ @filemtime(public_path('backend/assets/css/peserta-lesson.css')) ?: time() }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $type = $lesson->normalizedType();
        $accent = $typeMeta['color'] ?? '#2b488b';
        $icon = $typeMeta['icon'] ?? 'bi-circle';
        $penugasanMaxMb = round(((int) config('mooc.penugasan_max_kb', 10240)) / 1024, 1);
        $penugasanMimes = implode(', ', (array) config('mooc.penugasan_mimes', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip']));
    @endphp

    @include('peserta.partials.page-header', [
        'title' => $lesson->judul,
        'parent' => \Illuminate\Support\Str::limit($course->judul, 40),
        'parentUrl' => route('peserta.kursus.show', $course),
    ])

    <x-alert />

    <div class="peserta-lesson" style="--lesson-accent: {{ $accent }};">
        <header class="peserta-lesson__header">
            <div class="peserta-lesson__type">
                <span class="peserta-lesson__type-icon" aria-hidden="true"><i class="{{ $icon }}"></i></span>
                <div class="min-w-0">
                    <p class="peserta-lesson__type-label mb-0">{{ $lesson->typeLabel() }}</p>
                    <p class="peserta-lesson__topic mb-0">{{ __('Topik') }} {{ $lesson->module->urutan }} · {{ $lesson->module->judul }}</p>
                </div>
            </div>
            <div class="peserta-lesson__header-actions">
                @if ($isCompleted)
                    <span class="peserta-lesson__status is-done">
                        <i class="bi bi-check-circle-fill"></i>{{ __('Selesai') }}
                    </span>
                @else
                    <span class="peserta-lesson__status" data-lesson-status>
                        <i class="bi bi-hourglass-split"></i><span data-lesson-status-text>{{ __('Belum selesai') }}</span>
                    </span>
                @endif
                <a href="{{ route('peserta.kursus.show', $course) }}" class="btn btn-sm btn-light btn-wave">
                    <i class="bi bi-arrow-left me-1"></i>{{ __('Kembali') }}
                </a>
            </div>
        </header>

        <div class="peserta-lesson__grid">
            <section class="peserta-lesson__stage">
                @if ($lesson->sanitizedBody())
                    <article class="peserta-lesson__card peserta-lesson__card--brief">
                        <h2 class="peserta-lesson__card-title">{{ __('Instruksi') }}</h2>
                        <div class="peserta-lesson__body">
                            {!! $lesson->sanitizedBody() !!}
                        </div>
                    </article>
                @endif

                @if ($viewTracking)
                    @include('peserta.kursus.partials.view-tracker-bar', ['tracking' => $viewTracking])
                @endif

                @if ($type === 'video' && $lesson->isStreamableVideo())
                    <article class="peserta-lesson__card peserta-lesson__card--media">
                        <div class="peserta-lesson__media">
                            <video class="peserta-lesson__player js-no-download" id="lessonVideo" controls preload="metadata"
                                controlsList="nodownload noplaybackrate" disablePictureInPicture playsinline
                                src="{{ $lesson->resolveMediaUrlPublic() }}" title="{{ $lesson->judul }}">
                                {{ __('Browser Anda tidak mendukung pemutar video.') }}
                            </video>
                        </div>
                    </article>
                @elseif ($type === 'video' && $lesson->embedVideoUrl())
                    @php
                        $embedSrc = $lesson->embedVideoUrl();
                        if (($viewTracking['player'] ?? null) === 'youtube') {
                            $embedSrc .= '?enablejsapi=1&rel=0&modestbranding=1&origin='.urlencode(request()->getSchemeAndHttpHost());
                        }
                    @endphp
                    <article class="peserta-lesson__card peserta-lesson__card--media">
                        <div class="peserta-lesson__media ratio ratio-16x9">
                            <iframe class="peserta-lesson__player" id="lessonEmbed" src="{{ $embedSrc }}"
                                title="{{ $lesson->judul }}" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>
                        </div>
                    </article>
                @elseif ($type === 'berkas' && $lesson->externalUrl())
                    @php
                        // Materi hanya untuk dilihat (view only): PDF & gambar ditampilkan langsung tanpa tombol unduh.
                        $berkasUrl = $lesson->externalUrl();
                        $berkasExt = strtolower(pathinfo(parse_url($berkasUrl, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                        $berkasIsImage = in_array($berkasExt, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true);
                        $berkasIsPdf = $berkasExt === 'pdf';
                    @endphp
                    <article class="peserta-lesson__card peserta-lesson__card--media">
                        @if ($berkasIsPdf && ($viewTracking['player'] ?? null) === 'pdf')
                            {{-- Dirender per halaman agar bisa diketahui sampai halaman mana sudah dibaca. --}}
                            <div class="lesson-pdf js-no-download" id="lessonPdf" data-src="{{ $berkasUrl }}">
                                <div class="lesson-pdf__loading"><span class="spinner-border spinner-border-sm me-2"></span>{{ __('Memuat dokumen…') }}</div>
                            </div>
                        @elseif ($berkasIsPdf)
                            <div class="peserta-lesson__preview js-no-download">
                                <iframe src="{{ $berkasUrl }}#toolbar=0&navpanes=0" title="{{ $lesson->judul }}" loading="lazy"></iframe>
                            </div>
                        @elseif ($berkasIsImage)
                            <div class="peserta-lesson__preview text-center js-no-download">
                                <img src="{{ $berkasUrl }}" alt="{{ $lesson->judul }}" class="img-fluid" draggable="false" id="lessonImage">
                            </div>
                        @else
                            {{-- Format Office/arsip tidak bisa ditampilkan di browser tanpa diunduh. --}}
                            <div class="peserta-lesson__file-hero">
                                <div class="peserta-lesson__file-glow" aria-hidden="true"></div>
                                <i class="bi bi-file-earmark-richtext peserta-lesson__file-icon"></i>
                                <h3 class="peserta-lesson__file-title">{{ __('Berkas materi') }}</h3>
                                <p class="peserta-lesson__file-text">{{ __('Berkas ini dibuka di tab baru untuk mempelajari materi.') }}</p>
                                <a href="{{ $berkasUrl }}" class="btn btn-primary btn-wave" target="_blank" rel="noopener">
                                    <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('Buka berkas') }}
                                </a>
                            </div>
                        @endif
                    </article>
                @elseif ($type === 'url' && $lesson->externalUrl())
                    <article class="peserta-lesson__card">
                        <div class="peserta-lesson__link-hero">
                            <i class="bi bi-link-45deg"></i>
                            <h3>{{ __('Tautan eksternal') }}</h3>
                            <p>{{ __('Aktivitas ini mengarah ke halaman di luar aplikasi.') }}</p>
                            <a href="{{ $lesson->externalUrl() }}" class="btn btn-primary btn-wave" target="_blank" rel="noopener">
                                <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('Buka tautan') }}
                            </a>
                        </div>
                    </article>
                @elseif ($type === 'penugasan')
                    <article class="peserta-lesson__card">
                        @if ($lesson->externalUrl())
                            <div class="peserta-lesson__assign-instruction">
                                <div class="peserta-lesson__assign-badge">
                                    <i class="bi bi-journal-text"></i>{{ __('Materi / instruksi') }}
                                </div>
                                <p class="mb-3">{{ __('Pelajari instruksi berikut, lalu kirim jawaban sesuai kebutuhan penugasan.') }}</p>
                                <a href="{{ $lesson->externalUrl() }}" class="btn btn-outline-primary btn-wave" target="_blank" rel="noopener">
                                    <i class="bi bi-download me-1"></i>{{ __('Unduh berkas instruksi') }}
                                </a>
                            </div>
                        @endif

                        <div class="peserta-lesson__assign-panel">
                            <div class="peserta-lesson__assign-head">
                                <h3 class="mb-0">{{ __('Kumpulkan hasil pengerjaan') }}</h3>
                                <p class="mb-0 text-muted fs-13">{{ __('Lengkapi komponen jawaban yang diwajibkan oleh pengajar.') }}</p>
                            </div>

                            @if ($submission)
                                <div class="peserta-lesson__submission is-done">
                                    <div class="peserta-lesson__submission-icon"><i class="bi bi-check2-circle"></i></div>
                                    <div class="min-w-0">
                                        <div class="peserta-lesson__submission-name text-truncate">
                                            {{ $submission->original_name ?: __('Jawaban telah tersimpan') }}
                                        </div>
                                        <div class="peserta-lesson__submission-meta">
                                            @if ($submission->file_path)
                                                {{ $submission->humanSize() }} ·
                                            @endif
                                            {{ $submission->submitted_at?->timezone(config('app.timezone'))->format('d M Y H:i') }}
                                        </div>
                                    </div>
                                    @if ($submission->publicUrl())
                                        <a href="{{ $submission->publicUrl() }}" class="btn btn-sm btn-light btn-wave" target="_blank" rel="noopener">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endif
                                </div>
                                @if ($submission->submission_text)
                                    <div class="mt-3">
                                        <label class="form-label mb-1">{{ __('Uraian jawaban') }}</label>
                                        <div class="form-control bg-light" style="min-height: 90px;">{{ $submission->submission_text }}</div>
                                    </div>
                                @endif
                                @if ($submission->submission_link)
                                    <div class="mt-3">
                                        <label class="form-label mb-1">{{ __('Tautan jawaban') }}</label>
                                        <div>
                                            <a href="{{ $submission->submission_link }}" target="_blank" rel="noopener">{{ $submission->submission_link }}</a>
                                        </div>
                                    </div>
                                @endif
                            @endif

                            <form method="POST" action="{{ route('peserta.kursus.lessons.submit', [$course, $lesson]) }}"
                                enctype="multipart/form-data" class="peserta-lesson__upload">
                                @csrf
                                @if ($lesson->assignment_allow_text)
                                    <div class="mb-3">
                                        <label class="form-label">{{ __('Uraian jawaban') }}</label>
                                        <textarea name="submission_text" rows="4" class="form-control"
                                            placeholder="{{ __('Tulis jawaban atau penjelasan Anda di sini...') }}">{{ old('submission_text', $submission?->submission_text) }}</textarea>
                                        @error('submission_text')
                                            <div class="text-danger fs-13 mt-2">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endif

                                @if ($lesson->assignment_allow_link)
                                    <div class="mb-3">
                                        <label class="form-label">{{ __('Tautan jawaban') }}</label>
                                        <input type="url" name="submission_link" class="form-control"
                                            value="{{ old('submission_link', $submission?->submission_link) }}"
                                            placeholder="https://contoh.com/jawaban">
                                        @error('submission_link')
                                            <div class="text-danger fs-13 mt-2">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endif

                                @if ($lesson->assignment_allow_file)
                                    <label class="peserta-lesson__dropzone" for="submission_file">
                                        <input type="file" name="submission_file" id="submission_file" class="visually-hidden js-upload-size"
                                            accept=".pdf,.doc,.docx,.ppt,.pptx,.zip"
                                            data-max-kb="{{ (int) config('mooc.penugasan_max_kb', 10240) }}"
                                            data-label="{{ __('Hasil pengerjaan') }}">
                                        <span class="peserta-lesson__dropzone-icon"><i class="bi bi-cloud-arrow-up"></i></span>
                                        <span class="peserta-lesson__dropzone-title">
                                            {{ $submission?->file_path ? __('Ganti berkas hasil pengerjaan') : __('Seret berkas ke sini atau klik untuk memilih') }}
                                        </span>
                                        <span class="peserta-lesson__dropzone-file text-muted fs-12" data-file-name></span>
                                    </label>
                                    <p class="mb-0 mt-2 text-muted fs-13">
                                        {{ __('Format: :formats — maks. :max MB', ['formats' => strtoupper($penugasanMimes), 'max' => $penugasanMaxMb]) }}
                                    </p>
                                    @error('submission_file')
                                        <div class="text-danger fs-13 mt-2">{{ $message }}</div>
                                    @enderror
                                @endif
                                <button type="submit" class="btn btn-primary btn-wave w-100 mt-3">
                                    <i class="bi bi-send-check me-1"></i>
                                    {{ $submission ? __('Perbarui jawaban') : __('Kirim jawaban') }}
                                </button>
                            </form>
                        </div>
                    </article>
                @elseif ($type === 'video' || $type === 'berkas' || $type === 'url')
                    <article class="peserta-lesson__card">
                        <p class="text-muted mb-0">{{ __('Konten aktivitas belum tersedia.') }}</p>
                    </article>
                @elseif ($type === 'survey')
                    <article class="peserta-lesson__card">
                        @if($lesson->survey && $lesson->survey->questions->count() > 0)
                            <div class="mb-4">
                                <h3 class="mb-2">{{ $lesson->survey->title }}</h3>
                                @if($lesson->survey->description)
                                    <p class="text-muted fs-14 mb-2">{{ $lesson->survey->description }}</p>
                                @endif
                                <div class="d-flex align-items-center flex-wrap gap-2 mt-2">
                                    @php
                                        $qCount = \App\Services\QuestionSetService::effectiveCount($lesson, $lesson->survey->questions->count());
                                        $estMenit = $lesson->durasi_menit > 0 ? $lesson->durasi_menit : max(5, $qCount * 2);
                                    @endphp
                                    <span class="badge bg-info-transparent text-info border border-info-subtle d-inline-flex align-items-center py-1 px-3 fs-12">
                                        <i class="bi bi-clock-history me-1"></i>{{ __('Estimasi pengerjaan: :menit menit', ['menit' => $estMenit]) }}
                                    </span>
                                    <span class="badge bg-primary-transparent text-primary border border-primary-subtle d-inline-flex align-items-center py-1 px-3 fs-12">
                                        <i class="bi bi-list-check me-1"></i>{{ $qCount }} {{ __('Pertanyaan') }}
                                    </span>
                                </div>
                            </div>

                            @if ($attemptInfo)
                                <div class="peserta-attempt mb-3">
                                    <span class="peserta-attempt__mode peserta-attempt__mode--{{ $attemptInfo['mode'] }}">{{ __($attemptInfo['mode_label']) }}</span>
                                    <div class="peserta-attempt__tickets" aria-label="{{ __('Percobaan') }}">
                                        @for ($i = 1; $i <= $attemptInfo['max']; $i++)
                                            <span class="{{ $i <= $attemptInfo['used'] ? 'is-used' : '' }}"></span>
                                        @endfor
                                    </div>
                                    <span class="peserta-attempt__text">
                                        {{ __('Percobaan :used dari :max', ['used' => $attemptInfo['used'], 'max' => $attemptInfo['max']]) }}
                                        @if ($attemptInfo['max'] > 1)
                                            · {{ __(':p yang dipakai', ['p' => __($attemptInfo['policy_label'])]) }}
                                        @endif
                                    </span>
                                </div>
                                @if ($attemptInfo['was_reset'])
                                    <div class="alert alert-info py-2 fs-13">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>{{ __('Percobaan Anda sebelumnya telah di-reset oleh admin. Silakan kerjakan ulang.') }}
                                    </div>
                                @endif
                            @endif

                            @php $showScore = (bool) ($lesson->show_score ?? true); @endphp
                            @if($surveyResponse)
                                <div class="quiz-result mb-3">
                                    <div class="quiz-result__status">
                                        <span class="quiz-result__icon"><i class="bi bi-check2"></i></span>
                                        <div class="min-w-0">
                                            <strong>{{ __('Jawaban terkirim') }}</strong>
                                            <span class="quiz-result__sub">
                                                @if (($attemptInfo['max'] ?? 1) > 1 && $showScore)
                                                    {{ __('Nilai dari percobaan ke-:n · :date', ['n' => $surveyResponse->attempt_number, 'date' => $surveyResponse->created_at?->translatedFormat('d M Y, H:i')]) }}
                                                @else
                                                    {{ $surveyResponse->created_at?->translatedFormat('d M Y, H:i') }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                    @if ($showScore)
                                        @include('peserta.kursus.partials.score-cards', ['response' => $surveyResponse])
                                    @else
                                        <div class="quiz-result__hidden">
                                            <i class="bi bi-eye-slash"></i>
                                            <span>{{ __('Nilai tidak ditampilkan oleh pengajar') }}</span>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if ($surveyResponse && $attemptInfo && $attemptInfo['attempts']->count() > 1)
                                <div class="peserta-attempt__history mb-3">
                                    @foreach ($attemptInfo['attempts'] as $att)
                                        <div class="{{ $showScore && $att->id === $surveyResponse->id ? 'is-official' : '' }}">
                                            <span>{{ __('Percobaan ke-:n', ['n' => $att->attempt_number]) }}</span>
                                            @if ($showScore)
                                                <strong>{{ $att->max_possible_score > 0 ? 'PG '.number_format(\App\Services\SurveyScoring::percentage($att), 1) : __('Terkirim') }}</strong>
                                                @if (\App\Services\SurveyScoring::essayStatus($att) === 'graded')
                                                    <small>{{ __('Esai :n', ['n' => number_format((float) $att->essay_score, 1)]) }}</small>
                                                @elseif (\App\Services\SurveyScoring::essayStatus($att) === 'pending')
                                                    <small class="text-warning">{{ __('Esai menunggu') }}</small>
                                                @endif
                                                @if ($att->id === $surveyResponse->id)
                                                    <em>{{ __('dipakai') }}</em>
                                                @endif
                                            @else
                                                <strong class="is-sent"><i class="bi bi-check2-all"></i> {{ __('Terkirim') }}</strong>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if ($surveyResponse && $attemptInfo && $attemptInfo['remaining'] > 0)
                                <button type="button" class="btn btn-outline-primary btn-wave mb-3" id="surveyRetakeBtn">
                                    <i class="bi bi-arrow-repeat me-1"></i>{{ __('Kerjakan lagi (sisa :n percobaan)', ['n' => $attemptInfo['remaining']]) }}
                                </button>
                            @endif

                            {{-- Setelah dikirim hanya skor yang ditampilkan; form muncul lagi hanya jika masih ada sisa percobaan. --}}
                            @if (! $surveyResponse || ($attemptInfo && $attemptInfo['remaining'] > 0))
                            <form id="surveySubmitForm" action="{{ route('peserta.kursus.lessons.survey.submit', [$course, $lesson]) }}" method="POST" novalidate
                                class="{{ $surveyResponse ? 'd-none' : '' }}"
                                data-confirm-title="{{ __('Apakah Anda yakin mengirim jawaban?') }}"
                                data-confirm-text="{{ __('Jawaban yang sudah dikirim tidak dapat diubah.') }}"
                                data-confirm-yes="{{ __('Ya, kirim') }}"
                                data-confirm-no="{{ __('Batal') }}">
                                @csrf
                                @if ($surveyQuestions->count() > 1)
                                    <nav class="quiz-nav" id="quizNav" aria-label="{{ __('Navigasi soal') }}">
                                        <div class="quiz-nav__bar">
                                            <span class="quiz-nav__title"><i class="bi bi-grid-3x3-gap"></i> {{ __('Navigasi soal') }}</span>
                                            <span class="quiz-nav__count"><b data-quiz-answered>0</b>/{{ $surveyQuestions->count() }} {{ __('terjawab') }}</span>
                                            <button type="button" class="quiz-nav__toggle" data-quiz-toggle aria-expanded="true" aria-controls="quizNavGrid">
                                                <i class="bi bi-chevron-up"></i><span class="visually-hidden">{{ __('Ciutkan') }}</span>
                                            </button>
                                        </div>
                                        <div class="quiz-nav__progress"><span data-quiz-progress style="width:0%"></span></div>
                                        <div class="quiz-nav__grid" id="quizNavGrid">
                                            @foreach ($surveyQuestions as $index => $q)
                                                <a href="#sq-{{ $index + 1 }}" class="quiz-nav__dot" data-quiz-dot="{{ $index + 1 }}"
                                                   aria-label="{{ __('Soal :n', ['n' => $index + 1]) }}">{{ $index + 1 }}</a>
                                            @endforeach
                                        </div>
                                        <div class="quiz-nav__legend">
                                            <span><i class="is-answered"></i>{{ __('Terjawab') }}</span>
                                            <span><i></i>{{ __('Belum') }}</span>
                                            <span><i class="is-required"></i>{{ __('Wajib belum diisi') }}</span>
                                        </div>
                                    </nav>
                                @endif
                                <div class="survey-questions">
                                    @foreach($surveyQuestions as $index => $q)
                                        @php $oldVal = old('answers.'.$q->id); @endphp
                                        <div role="group" aria-labelledby="sqh-{{ $index + 1 }}" id="sq-{{ $index + 1 }}" data-quiz-q="{{ $index + 1 }}" class="survey-q survey-question-item {{ $errors->has('answers.'.$q->id) ? 'is-invalid border-danger' : '' }}">
                                            <div class="survey-q__head" id="sqh-{{ $index + 1 }}">
                                                <span class="survey-q__no">{{ $index + 1 }}</span>
                                                <span class="survey-q__text">{{ $q->question_text }}@if($q->is_required)<span class="survey-q__req" aria-hidden="true">*</span>@endif</span>
                                            </div>
                                            @error('answers.'.$q->id)
                                                <div class="survey-q__error"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
                                            @enderror

                                            @if($q->type === 'text')
                                                <textarea name="answers[{{ $q->id }}]" class="form-control survey-q__textarea" rows="3" placeholder="{{ __('Tuliskan jawaban Anda di sini...') }}" @required($q->is_required)>{{ $oldVal }}</textarea>

                                            @elseif($q->type === 'rating')
                                                <div class="survey-scale">
                                                    <span class="survey-scale__end">{{ __('Sangat Buruk') }}</span>
                                                    <div class="survey-scale__dots">
                                                        @for($i = 1; $i <= 5; $i++)
                                                            <label class="survey-scale__dot">
                                                                <input type="radio" name="answers[{{ $q->id }}]" id="q_{{ $q->id }}_{{ $i }}" value="{{ $i }}" @checked($oldVal == $i) @required($q->is_required)>
                                                                <span>{{ $i }}</span>
                                                            </label>
                                                        @endfor
                                                    </div>
                                                    <span class="survey-scale__end">{{ __('Sangat Baik') }}</span>
                                                </div>

                                            @elseif($q->type === 'radio' || $q->type === 'checkbox')
                                                <div class="survey-opts">
                                                    @foreach($q->options as $opt)
                                                        <label class="survey-opt" for="q_{{ $q->id }}_{{ $opt->id }}">
                                                            @if ($q->type === 'radio')
                                                                <input type="radio" name="answers[{{ $q->id }}]" id="q_{{ $q->id }}_{{ $opt->id }}" value="{{ $opt->id }}" @checked($oldVal == $opt->id) @required($q->is_required)>
                                                            @else
                                                                <input type="checkbox" name="answers[{{ $q->id }}][]" id="q_{{ $q->id }}_{{ $opt->id }}" value="{{ $opt->id }}" @checked(is_array($oldVal) && in_array($opt->id, $oldVal))>
                                                            @endif
                                                            <span class="survey-opt__letter {{ $q->type === 'checkbox' ? 'is-square' : '' }}">{{ chr(65 + ($loop->index % 26)) }}</span>
                                                            <span class="survey-opt__text">{{ $opt->option_text }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                                @if ($q->type === 'checkbox')
                                                    <div class="survey-q__hint">{{ __('Boleh pilih lebih dari satu.') }}</div>
                                                @endif
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                                <div class="text-end mt-4">
                                    <button type="submit" class="btn btn-primary btn-wave px-4">
                                        <i class="bi bi-send-check me-2"></i>{{ __('Kirim Jawaban') }}
                                    </button>
                                </div>
                            </form>
                            @endif
                        @else
                            <div class="peserta-lesson__soon">
                                <i class="bi bi-clipboard2-data"></i>
                                <p class="mb-0">{{ __('Belum ada pertanyaan pada survey ini.') }}</p>
                            </div>
                        @endif
                    </article>
                @elseif ($type === 'h5p')
                    <article class="peserta-lesson__card" style="padding: 0; overflow: hidden; border: none; background: transparent;">
                        <div id="h5p-container"></div>
                    </article>
                @elseif ($type === 'sertifikat')
                    <article class="peserta-lesson__card border-0 shadow-sm p-4 text-center rounded-3 bg-white" style="border-top: 5px solid #d4a017 !important;">
                        @if ($certGate && $certGate['unlocked'])
                            <div class="py-4">
                                <div class="mb-3">
                                    <span class="d-inline-block rounded-circle p-4 bg-warning-subtle text-warning">
                                        <i class="bi bi-award-fill" style="font-size: 3.5rem; color: #d4a017;"></i>
                                    </span>
                                </div>
                                <h3 class="fw-bold text-dark mb-2">{{ __('Selamat! Sertifikat Anda Siap Diterbitkan') }}</h3>
                                <p class="text-muted max-w-lg mx-auto mb-4">{{ __('Anda telah menyelesaikan seluruh rangkaian prasyarat kelulusan dan evaluasi pembelajaran pada kursus ini dengan sukses.') }}</p>
                                <a href="{{ route('peserta.kursus.lessons.certificate.print', [$course, $lesson]) }}" target="_blank" class="btn btn-lg fw-semibold shadow px-4 py-2" style="background-color: #0f2a4a; color: #fff;">
                                    <i class="bi bi-printer-fill me-2"></i>{{ __('Cetak / Unduh Sertifikat (PDF A4 Landscape)') }}
                                </a>
                            </div>
                        @else
                            <div class="py-3 text-start">
                                <div class="d-flex align-items-center gap-3 mb-4 p-3 rounded bg-danger-subtle border-start border-danger border-4">
                                    <i class="bi bi-lock-fill text-danger fs-1"></i>
                                    <div>
                                        <h5 class="fw-bold text-dark mb-1">{{ __('Gerbang Sertifikat Terkunci (Activity Gate)') }}</h5>
                                        <p class="mb-0 text-muted fs-14">{{ __('Sertifikat kelulusan belum dapat diunduh. Silahkan selesaikan daftar prasyarat berikut terlebih dahulu:') }}</p>
                                    </div>
                                </div>
                                <div class="card bg-light border-0 mb-3">
                                    <ul class="list-group list-group-flush fs-14">
                                        <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent py-3">
                                            <span><i class="bi bi-journal-check me-2 text-muted"></i>{{ __('Menyelesaikan 100% seluruh modul dan materi pembelajaran') }}</span>
                                            @if ($certGate['all_required_completed'])
                                                <span class="badge bg-success rounded-pill px-3 py-2"><i class="bi bi-check-circle-fill me-1"></i> {{ __('Terpenuhi') }}</span>
                                            @else
                                                <span class="badge bg-danger rounded-pill px-3 py-2"><i class="bi bi-x-circle-fill me-1"></i> {{ __('Belum Selesai') }}</span>
                                            @endif
                                        </li>
                                        @if ($certGate && $certGate['prereq_survey'])
                                            <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent py-3">
                                                <span><i class="bi bi-clipboard2-check me-2 text-muted"></i>{{ __('Mengisi Kuesioner Evaluasi: ') }} <strong>{{ $certGate['prereq_survey']->title }}</strong></span>
                                                @if ($certGate['survey_completed'])
                                                    <span class="badge bg-success rounded-pill px-3 py-2"><i class="bi bi-check-circle-fill me-1"></i> {{ __('Sudah Diisi') }}</span>
                                                @else
                                                    <span class="badge bg-danger rounded-pill px-3 py-2"><i class="bi bi-x-circle-fill me-1"></i> {{ __('Belum Diisi') }}</span>
                                                @endif
                                            </li>
                                        @endif
                                        @if ($certGate && ($certGate['passing_grade'] ?? 0) > 0)
                                            <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent py-3">
                                                <span>
                                                    <i class="bi bi-award me-2 text-muted"></i>{{ __('Memenuhi Nilai Minimal Kelulusan (Passing Grade): ') }} 
                                                    <strong class="text-dark">{{ number_format($certGate['passing_grade'], 0) }} / 100</strong>
                                                </span>
                                                @if ($certGate['passed_grade'] ?? true)
                                                    <span class="badge bg-success rounded-pill px-3 py-2"><i class="bi bi-check-circle-fill me-1"></i> {{ __('Lulus (Nilai: ') . ($certGate['user_score'] ?? 100) . '/100)' }}</span>
                                                @else
                                                    <span class="badge bg-danger rounded-pill px-3 py-2"><i class="bi bi-x-circle-fill me-1"></i> {{ __('Belum Lulus (Nilai: ') . ($certGate['user_score'] ?? 0) . '/100)' }}</span>
                                                @endif
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                        @endif
                    </article>
                @elseif (in_array($type, ['pre_test', 'post_test', 'scorm', 'forum'], true))
                    <article class="peserta-lesson__card">
                        <div class="peserta-lesson__soon">
                            <i class="bi bi-stars"></i>
                            <p class="mb-0">{{ __('Tipe aktivitas ini sedang disiapkan. Anda tetap dapat menandai selesai setelah mempelajari konten yang tersedia.') }}</p>
                        </div>
                    </article>
                @elseif ($lesson->externalUrl() || $lesson->resolveMediaUrlPublic())
                    <article class="peserta-lesson__card">
                        <a href="{{ $lesson->externalUrl() ?: $lesson->resolveMediaUrlPublic() }}" class="btn btn-primary btn-wave" target="_blank" rel="noopener">
                            <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('Buka materi') }}
                        </a>
                    </article>
                @endif
            </section>

            <aside class="peserta-lesson__aside">
                <div class="peserta-lesson__card peserta-lesson__card--aside">
                    <h2 class="peserta-lesson__card-title">{{ __('Progres aktivitas') }}</h2>
                    <ul class="peserta-lesson__meta-list">
                        <li>
                            <span>{{ __('Tipe') }}</span>
                            <strong>{{ $lesson->typeLabel() }}</strong>
                        </li>
                        <li>
                            <span>{{ __('Status') }}</span>
                            <strong @unless ($isCompleted) data-lesson-status-text @endunless>{{ $isCompleted ? __('Selesai') : __('Belum selesai') }}</strong>
                        </li>
                        @if ($lesson->normalizedType() === 'survey' || $lesson->durasi_menit > 0)
                        <li>
                            <span>{{ __('Estimasi Waktu') }}</span>
                            <strong>{{ $lesson->durasi_menit > 0 ? $lesson->durasi_menit : (in_array($type, ['survey', 'pre_test', 'post_test'], true) && $lesson->survey ? max(5, $lesson->survey->questions->count() * 2) : 10) }} {{ __('Menit') }}</strong>
                        </li>
                        @endif
                        @if ($type === 'penugasan')
                            <li>
                                <span>{{ __('Pengumpulan') }}</span>
                                <strong>{{ $submission ? __('Sudah dikumpulkan') : __('Belum dikumpulkan') }}</strong>
                            </li>
                        @elseif (in_array($type, ['survey', 'pre_test', 'post_test'], true) || $lesson->survey_id)
                            <li>
                                <span>{{ __('Pengisian') }}</span>
                                <strong>{{ $surveyResponse ? __('Sudah mengerjakan') : __('Belum mengerjakan') }}</strong>
                            </li>
                            @if ($surveyResponse && ($lesson->show_score ?? true) && $surveyResponse->max_possible_score > 0)
                                <li>
                                    <span>{{ __('Nilai PG') }}</span>
                                    <strong class="text-primary">{{ number_format(\App\Services\SurveyScoring::percentage($surveyResponse), 1) }} / 100</strong>
                                </li>
                            @endif
                            @if ($surveyResponse && ($lesson->show_score ?? true) && \App\Services\SurveyScoring::essayStatus($surveyResponse) !== 'none')
                                <li>
                                    <span>{{ __('Nilai Esai') }}</span>
                                    @if (\App\Services\SurveyScoring::essayStatus($surveyResponse) === 'graded')
                                        <strong class="text-primary">{{ number_format((float) $surveyResponse->essay_score, 1) }} / 100</strong>
                                    @else
                                        <strong class="text-warning">{{ __('Menunggu penilaian') }}</strong>
                                    @endif
                                </li>
                            @endif
                        @endif
                    </ul>

                    <div class="peserta-lesson__nav-btns">
                        @if ($previousLesson)
                            <a href="{{ route('peserta.kursus.lessons.show', [$course, $previousLesson]) }}"
                                class="btn btn-light btn-wave">
                                <i class="bi bi-chevron-left"></i> {{ __('Sebelumnya') }}
                            </a>
                        @endif

                        @if (! $isCompleted && ! $viewTracking && ! in_array($type, ['penugasan', 'survey', 'pre_test', 'post_test', 'sertifikat'], true) && ! $lesson->survey_id)
                            <form action="{{ route('peserta.kursus.lessons.complete', [$course, $lesson]) }}" method="post" class="flex-grow-1">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-wave w-100">
                                    <i class="bi bi-check-lg me-1"></i>{{ __('Tandai selesai') }}
                                </button>
                            </form>
                        @elseif (! $isCompleted && (($type === 'penugasan' && $submission) || (in_array($type, ['survey', 'pre_test', 'post_test'], true) && $surveyResponse)))
                            <form action="{{ route('peserta.kursus.lessons.complete', [$course, $lesson]) }}" method="post" class="flex-grow-1">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-wave w-100">
                                    <i class="bi bi-check-lg me-1"></i>{{ __('Tandai selesai') }}
                                </button>
                            </form>
                        @endif

                        @if ($nextLesson && ($isCompleted || $lesson->is_preview || ($type === 'penugasan' && $submission)))
                            <a href="{{ route('peserta.kursus.lessons.show', [$course, $nextLesson]) }}"
                                class="btn btn-outline-primary btn-wave {{ $nextAccessible || $isCompleted || ($type === 'penugasan' && $submission) ? '' : 'disabled' }}"
                                @if (! $nextAccessible && ! $isCompleted && ! ($type === 'penugasan' && $submission)) aria-disabled="true" data-lesson-next-gate @endif>
                                {{ __('Selanjutnya') }} <i class="bi bi-chevron-right"></i>
                            </a>
                        @elseif ($nextLesson && $viewTracking)
                            {{-- Video/dokumen: tombol muncul otomatis begitu progres 100% (lesson-tracker.js). --}}
                            <a href="{{ route('peserta.kursus.lessons.show', [$course, $nextLesson]) }}"
                                class="btn btn-primary btn-wave flex-grow-1 d-none" data-lesson-next hidden>
                                {{ __('Selanjutnya') }} <i class="bi bi-chevron-right"></i>
                            </a>
                        @elseif (! $nextLesson && $viewTracking && ! $isCompleted)
                            <a href="{{ route('peserta.kursus.show', $course) }}"
                                class="btn btn-primary btn-wave flex-grow-1 d-none" data-lesson-next hidden>
                                <i class="bi bi-flag me-1"></i>{{ __('Kembali ke kursus') }}
                            </a>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection

@push('css')
    @if ($type === 'h5p')
        <link rel="stylesheet" href="{{ asset('vendor/h5p-standalone/styles/h5p.css') }}">
        <style>
            #h5p-container {
                max-width: 100%;
                margin: 0 auto;
            }
        </style>
    @endif
@endpush

@push('scripts')
    @if ($type === 'survey' && ! empty($surveyQuestions) && $surveyQuestions->count() > 1)
        <script src="{{ asset('backend/assets/js/quiz-nav.js') }}?v={{ @filemtime(public_path('backend/assets/js/quiz-nav.js')) ?: time() }}"></script>
    @endif
    <script>
        // Konten view only: matikan klik kanan & drag pada media materi.
        document.addEventListener('contextmenu', function (e) {
            if (e.target.closest && e.target.closest('.js-no-download')) e.preventDefault();
        });
        document.addEventListener('dragstart', function (e) {
            if (e.target.closest && e.target.closest('.js-no-download')) e.preventDefault();
        });

        // Tombol "Kerjakan lagi": tampilkan form percobaan berikutnya.
        document.addEventListener('DOMContentLoaded', function () {
            var retake = document.getElementById('surveyRetakeBtn');
            var form = document.getElementById('surveySubmitForm');
            if (!retake || !form) return;
            retake.addEventListener('click', function () {
                form.classList.remove('d-none');
                retake.classList.add('d-none');
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        // Konfirmasi sebelum kirim jawaban kuis/survei.
        document.addEventListener('DOMContentLoaded', function () {
            var form = document.getElementById('surveySubmitForm');
            if (!form) return;
            var confirmed = false;
            form.addEventListener('submit', function (e) {
                if (confirmed) return;
                // Masih ada soal wajib kosong: biarkan validasi di bawah yang menandai, jangan tampilkan konfirmasi.
                var missing = Array.prototype.some.call(form.querySelectorAll('.survey-question-item'), function (item) {
                    if (!item.querySelector('[required]')) return false;
                    var picked = Array.prototype.some.call(item.querySelectorAll('input[type=radio], input[type=checkbox]'), function (i) { return i.checked; });
                    var typed = Array.prototype.some.call(item.querySelectorAll('textarea'), function (t) { return t.value.trim() !== ''; });
                    return !picked && !typed;
                });
                if (missing) return;
                e.preventDefault();
                var d = form.dataset;
                var send = function () { confirmed = true; form.submit(); };
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: d.confirmTitle,
                        text: d.confirmText,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: d.confirmYes,
                        cancelButtonText: d.confirmNo,
                        reverseButtons: true,
                    }).then(function (r) { if (r.isConfirmed) send(); });
                } else if (window.confirm(d.confirmTitle + '\n' + d.confirmText)) {
                    send();
                }
            });
        });

        document.addEventListener('DOMContentLoaded', function () {
            var input = document.getElementById('submission_file');
            var nameEl = document.querySelector('[data-file-name]');
            if (!input || !nameEl) return;
            input.addEventListener('change', function () {
                nameEl.textContent = input.files && input.files[0] ? input.files[0].name : '';
            });
            document.querySelectorAll('.js-upload-size').forEach(function (el) {
                el.addEventListener('change', function () {
                    var maxKb = parseInt(el.getAttribute('data-max-kb') || '0', 10);
                    if (!maxKb || !el.files || !el.files.length) return;
                    if (el.files[0].size <= maxKb * 1024) return;
                    var maxMb = Math.round((maxKb / 1024) * 10) / 10;
                    alert((el.getAttribute('data-label') || 'File') + ' maksimal ' + maxMb + ' MB.');
                    el.value = '';
                    nameEl.textContent = '';
                });
            });

            const surveyForm = document.getElementById('surveySubmitForm');
            if (surveyForm) {
                surveyForm.addEventListener('submit', function (e) {
                    let isComplete = true;
                    let firstUnansweredItem = null;
                    surveyForm.querySelectorAll('.survey-question-item').forEach(item => {
                        const hasRequired = item.querySelector('[required]');
                        if (hasRequired) {
                            const inputs = item.querySelectorAll('input[type="radio"], input[type="checkbox"], textarea');
                            let answered = false;
                            inputs.forEach(el => {
                                if (el.type === 'radio' || el.type === 'checkbox') {
                                    if (el.checked) answered = true;
                                } else {
                                    if (el.value.trim() !== '') answered = true;
                                }
                            });
                            if (!answered) {
                                isComplete = false;
                                item.classList.add('border-danger', 'border-2');
                                if (!firstUnansweredItem) firstUnansweredItem = item;
                            } else {
                                item.classList.remove('border-danger', 'border-2');
                            }
                        }
                    });

                    if (!isComplete) {
                        e.preventDefault();
                        if (firstUnansweredItem) {
                            firstUnansweredItem.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        if (typeof BpkpSwal !== 'undefined') {
                            BpkpSwal.alert('Harap jawab seluruh pertanyaan kuesioner yang berstatus wajib (*) sebelum mengirimkan!', 'Belum Lengkap', 'warning');
                        } else if (typeof Swal !== 'undefined') {
                            Swal.fire('Belum Lengkap', 'Harap jawab seluruh pertanyaan kuesioner yang berstatus wajib (*) sebelum mengirimkan!', 'warning');
                        } else {
                            alert('Harap jawab seluruh pertanyaan kuesioner yang berstatus wajib (*) sebelum mengirimkan!');
                        }
                        return false;
                    }
                });
            }
        });
    </script>
    @if ($type === 'h5p')
        <script src="{{ asset('vendor/h5p-standalone/main.bundle.js') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', async function() {
                const el = document.getElementById('h5p-container');
                if (!el) return;

                const options = {
                    h5pJsonPath: '{{ route('h5p.assets', ['lesson' => $lesson, 'path' => '']) }}',
                    frameJs: '{{ asset('vendor/h5p-standalone/frame.bundle.js') }}',
                    frameCss: '{{ asset('vendor/h5p-standalone/styles/h5p.css') }}',
                };
                
                try {
                    await new H5PStandalone.H5P(el, options);
                } catch (err) {
                    console.error('Error initializing H5P:', err);
                    el.innerHTML = '<div class="alert alert-danger">Gagal memuat player H5P.</div>';
                }
            });
        </script>
    @endif
@endpush

@if ($viewTracking)
    @push('scripts')
        @if (($viewTracking['player'] ?? null) === 'pdf')
            <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
        @elseif (($viewTracking['player'] ?? null) === 'vimeo')
            <script src="https://player.vimeo.com/api/player.js"></script>
        @endif
        <script src="{{ asset('backend/assets/js/lesson-tracker.js') }}?v={{ @filemtime(public_path('backend/assets/js/lesson-tracker.js')) ?: time() }}"></script>
    @endpush
@endif
