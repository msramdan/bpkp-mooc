<?php

namespace App\Http\Requests\Courses;

use App\Support\ActivityTypes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCourseLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('course edit') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_preview' => $this->boolean('is_preview'),
            'shuffle_questions' => $this->boolean('shuffle_questions'),
            'shuffle_options' => $this->boolean('shuffle_options'),
            'show_score' => $this->boolean('show_score', true),
            'is_required' => $this->boolean('is_required', true),
            'assignment_allow_text' => $this->boolean('assignment_allow_text'),
            'assignment_allow_file' => $this->boolean('assignment_allow_file'),
            'assignment_allow_link' => $this->boolean('assignment_allow_link'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tipe = ActivityTypes::normalize((string) $this->input('tipe'));
        $isUpdate = $this->route('lesson') !== null;
        $berkasMaxKb = (int) config('mooc.berkas_max_kb', 10240);
        $berkasMimes = implode(',', (array) config('mooc.berkas_mimes', ['pdf']));
        $penugasanMaxKb = (int) config('mooc.penugasan_max_kb', 10240);
        $penugasanMimes = implode(',', (array) config('mooc.penugasan_mimes', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip']));
        $videoMaxKb = (int) config('mooc.video_max_kb', 51200);
        $videoMimes = implode(',', (array) config('mooc.video_mimes', ['mp4', 'webm']));

        $lesson = $isUpdate ? $this->route('lesson') : null;
        $fromLibrary = filled($this->input('media_file_id')) && in_array($tipe, ['berkas', 'penugasan', 'video'], true);
        $hasExistingBerkas = ($isUpdate && filled(optional($lesson)->file_url)) || $fromLibrary;
        $hasExistingVideo = ($isUpdate && filled(optional($lesson)->video_url)) || $fromLibrary;

        $h5pMaxKb = (int) config('mooc.h5p_max_kb', 204800);
        $fileMaxKb = match ($tipe) {
            'penugasan' => $penugasanMaxKb,
            'h5p' => $h5pMaxKb,
            default => $berkasMaxKb,
        };
        $fileMimes = match ($tipe) {
            'penugasan' => $penugasanMimes,
            'h5p' => 'h5p,zip',
            default => $berkasMimes,
        };

        return [
            'judul' => ['required', 'string', 'max:255'],
            'tipe' => [
                'required',
                Rule::in($isUpdate
                    ? array_values(array_unique([...ActivityTypes::keys(), ...array_keys(ActivityTypes::LEGACY_MAP)]))
                    : ActivityTypes::enabledKeys()),
            ],
            'deskripsi' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'durasi_menit' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'file_url' => [
                Rule::requiredIf(fn () => in_array($tipe, ['url'], true)),
                'nullable',
                'url',
                'max:2048',
            ],
            'berkas_file' => [
                Rule::requiredIf(fn () => in_array($tipe, ['berkas', 'h5p'], true) && ! $hasExistingBerkas),
                'nullable',
                'file',
                'mimes:'.$fileMimes,
                'max:'.$fileMaxKb,
            ],
            'video_file' => [
                Rule::requiredIf(fn () => $tipe === 'video' && ! $hasExistingVideo),
                'nullable',
                'file',
                'mimetypes:video/mp4,video/webm,video/quicktime,video/x-msvideo,video/x-matroska,video/x-m4v',
                'mimes:'.$videoMimes,
                'max:'.$videoMaxKb,
            ],
            'media_file_id' => ['nullable', 'uuid', 'exists:media_files,id'],
            'survey_id' => [
                Rule::requiredIf(fn () => $tipe === 'survey'),
                'nullable',
                'exists:surveys,id',
            ],
            'survey_mode' => ['nullable', Rule::in(array_keys(\App\Services\SurveyAttemptService::MODES))],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:'.\App\Services\SurveyAttemptService::MAX_ATTEMPTS_LIMIT],
            'question_count' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'shuffle_options' => ['sometimes', 'boolean'],
            'show_score' => ['sometimes', 'boolean'],
            'certificate_template_id' => ['nullable', 'exists:certificate_templates,id'],
            'require_all_lessons' => ['sometimes', 'boolean'],
            'prerequisite_survey_id' => ['nullable', 'exists:surveys,id'],
            'passing_grade' => ['nullable', 'integer', 'min:0', 'max:100'],
            'assignment_allow_text' => ['sometimes', 'boolean'],
            'assignment_allow_file' => ['sometimes', 'boolean'],
            'assignment_allow_link' => ['sometimes', 'boolean'],
            'is_preview' => ['sometimes', 'boolean'],
            'is_required' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'judul' => __('Nama'),
            'tipe' => __('Tipe aktivitas'),
            'file_url' => __('Tautan URL'),
            'berkas_file' => __('Berkas'),
            'video_file' => __('Video'),
            'body' => __('Deskripsi'),
            'assignment_allow_text' => __('Uraian jawaban'),
            'assignment_allow_file' => __('Unggah dokumen'),
            'assignment_allow_link' => __('Tautan jawaban'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $berkasMaxMb = round(((int) config('mooc.berkas_max_kb', 10240)) / 1024, 1);
        $penugasanMaxMb = round(((int) config('mooc.penugasan_max_kb', 10240)) / 1024, 1);
        $videoMaxMb = round(((int) config('mooc.video_max_kb', 51200)) / 1024, 1);

        return [
            'file_url.required' => __('Silakan isi tautan URL.'),
            'file_url.url' => __('Format tautan tidak valid. Gunakan http:// atau https://.'),
            'berkas_file.required' => __('Silakan unggah berkas.'),
            'berkas_file.max' => __('Ukuran berkas maksimal :max MB.', [
                'max' => match(ActivityTypes::normalize((string) $this->input('tipe'))) {
                    'penugasan' => $penugasanMaxMb,
                    'h5p' => round(((int) config('mooc.h5p_max_kb', 204800)) / 1024, 1),
                    default => $berkasMaxMb,
                },
            ]),
            'berkas_file.uploaded' => __('Berkas gagal diunggah. Ukurannya kemungkinan melebihi batas upload server (:max). Hubungi admin server untuk menaikkan upload_max_filesize.', ['max' => ini_get('upload_max_filesize')]),
            'video_file.uploaded' => __('Video gagal diunggah. Ukurannya kemungkinan melebihi batas upload server (:max). Hubungi admin server untuk menaikkan upload_max_filesize.', ['max' => ini_get('upload_max_filesize')]),
            'berkas_file.mimes' => __('Format berkas tidak didukung.'),
            'video_file.required' => __('Silakan unggah video.'),
            'video_file.max' => __('Ukuran video maksimal :max MB.', ['max' => $videoMaxMb]),
            'video_file.mimes' => __('Format video tidak didukung. Gunakan MP4, WebM, MOV, AVI, atau MKV.'),
            'video_file.mimetypes' => __('Format video tidak didukung. Gunakan MP4, WebM, MOV, AVI, atau MKV.'),
            'assignment_allow_text.required' => __('Pilih minimal satu kebutuhan pengumpulan peserta untuk penugasan.'),
        ];
    }

    /** Jumlah soal tidak boleh melebihi isi bank soal yang dipilih. */
    private function validateQuestionCount($validator): void
    {
        if (ActivityTypes::normalize((string) $this->input('tipe')) !== 'survey'
            || ! filled($this->input('question_count'))
            || $validator->errors()->hasAny(['question_count', 'survey_id'])) {
            return;
        }

        $bank = \App\Models\SurveyQuestion::query()->where('survey_id', (string) $this->input('survey_id'))->count();
        if ((int) $this->input('question_count') > $bank) {
            $validator->errors()->add('question_count', __('Jumlah soal maksimal :n, sesuai isi bank soal yang dipilih.', ['n' => $bank]));
        }
    }

    /** File yang dipilih dari File Manager harus cocok dengan jenis aktivitas. */
    private function validateLibraryPick($validator): void
    {
        $id = (string) $this->input('media_file_id');
        if ($id === '' || $validator->errors()->has('media_file_id')) {
            return;
        }

        $tipe = ActivityTypes::normalize((string) $this->input('tipe'));
        $media = \App\Models\MediaFile::query()->find($id);
        if (! $media) {
            return;
        }

        $allowed = match ($tipe) {
            'video' => (array) config('mooc.video_mimes', ['mp4', 'webm']),
            'penugasan' => (array) config('mooc.penugasan_mimes', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip']),
            'berkas' => (array) config('mooc.berkas_mimes', ['pdf']),
            default => [],
        };

        if (! in_array(strtolower($media->extension), $allowed, true)) {
            $validator->errors()->add('media_file_id', __('File ":name" (:ext) tidak bisa dipakai untuk aktivitas ini.', [
                'name' => $media->title,
                'ext' => strtoupper($media->extension),
            ]));
        }
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $this->validateLibraryPick($validator);
            $this->validateQuestionCount($validator);

            if (ActivityTypes::normalize((string) $this->input('tipe')) !== 'penugasan') {
                return;
            }

            if (! $this->boolean('assignment_allow_text')
                && ! $this->boolean('assignment_allow_file')
                && ! $this->boolean('assignment_allow_link')) {
                $validator->errors()->add('assignment_allow_text', __('Pilih minimal satu kebutuhan pengumpulan peserta untuk penugasan.'));
            }
        });
    }
}
