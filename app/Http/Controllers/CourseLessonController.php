<?php

namespace App\Http\Controllers;

use App\Http\Requests\Courses\StoreCourseLessonRequest;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseModule;
use App\Models\MediaFile;
use App\Services\H5P\H5PPackageException;
use App\Services\H5P\H5PService;
use App\Services\MediaLibrary;
use App\Support\ActivityTypes;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CourseLessonController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('role:'.Roles::SUPER_ADMIN),
            new Middleware('permission:course edit'),
        ];
    }

    public function store(StoreCourseLessonRequest $request, Course $course, CourseModule $module): RedirectResponse
    {
        $this->authorize('update', $course);
        $this->assertModuleBelongsToCourse($module, $course);

        try {
            $this->createLesson($request, $module);
        } catch (H5PPackageException $e) {
            return back()->withInput()->withErrors(['berkas_file' => $e->getMessage()]);
        }

        return redirect()
            ->route('courses.show', [$course, 'tab' => 'modules'])
            ->with('success', __('Aktivitas berhasil ditambahkan.'));
    }

    private function createLesson(StoreCourseLessonRequest $request, CourseModule $module): void
    {
        DB::transaction(function () use ($request, $module): void {
            $nextUrutan = (int) $module->lessons()->max('urutan') + 1;
            $data = $request->safe()->except(['berkas_file', 'video_file', 'deskripsi']);
            $body = $request->input('body') ?? $request->input('deskripsi');
            $tipe = ActivityTypes::normalize((string) $data['tipe']);

            $fileUrl = null;
            $videoUrl = null;

            if ($tipe === 'berkas' || $tipe === 'penugasan') {
                $fileUrl = $this->resolveMedia($request, 'berkas_file', $module);
            } elseif ($tipe === 'video') {
                $videoUrl = $this->resolveMedia($request, 'video_file', $module);
            } elseif ($tipe === 'url') {
                $fileUrl = $data['file_url'] ?? null;
            }

            $lesson = $module->lessons()->create([
                'urutan' => max(1, $nextUrutan),
                'judul' => $data['judul'],
                'tipe' => $tipe,
                'durasi_menit' => $data['durasi_menit'] ?? 0,
                'video_url' => $videoUrl,
                'file_url' => $fileUrl,
                'survey_id' => $tipe === 'survey' ? ($data['survey_id'] ?? null) : null,
                ...$this->attemptSettings($request, $tipe),
                'certificate_template_id' => $tipe === 'sertifikat' && !empty($request->input('certificate_template_id')) ? (string) $request->input('certificate_template_id') : null,
                'require_all_lessons' => $tipe === 'sertifikat' ? $request->boolean('require_all_lessons', true) : true,
                'prerequisite_survey_id' => $tipe === 'sertifikat' && !empty($request->input('prerequisite_survey_id')) ? (string) $request->input('prerequisite_survey_id') : null,
                'passing_grade' => $tipe === 'sertifikat' ? (int) $request->input('passing_grade', 0) : 0,
                'assignment_allow_text' => $tipe === 'penugasan' ? $request->boolean('assignment_allow_text') : false,
                'assignment_allow_file' => $tipe === 'penugasan' ? $request->boolean('assignment_allow_file', true) : false,
                'assignment_allow_link' => $tipe === 'penugasan' ? $request->boolean('assignment_allow_link') : false,
                'body' => $body,
                'show_description' => true,
                'is_preview' => $request->boolean('is_preview'),
                'is_required' => $request->boolean('is_required', true),
            ]);

            if ($tipe === 'h5p' && $request->hasFile('berkas_file')) {
                $lesson->update([
                    'file_url' => $this->processH5P($request, $lesson),
                ]);
            }
        });
    }

    /**
     * @throws H5PPackageException
     */
    private function processH5P(StoreCourseLessonRequest $request, CourseLesson $lesson): string
    {
        try {
            return app(H5PService::class)->processPackage($request->file('berkas_file'), $lesson);
        } catch (\Exception $e) {
            report($e);
            throw new H5PPackageException($e->getMessage(), 0, $e);
        }
    }

    public function update(StoreCourseLessonRequest $request, Course $course, CourseModule $module, CourseLesson $lesson): RedirectResponse
    {
        $this->authorize('update', $course);
        $this->assertModuleBelongsToCourse($module, $course);
        $this->assertLessonBelongsToModule($lesson, $module);

        $data = $request->safe()->except(['berkas_file', 'video_file', 'deskripsi']);
        $body = $request->input('body') ?? $request->input('deskripsi') ?? $lesson->body;
        $tipe = ActivityTypes::normalize((string) ($data['tipe'] ?? $lesson->tipe));

        $payload = [
            'judul' => $data['judul'],
            'tipe' => $tipe,
            'durasi_menit' => $data['durasi_menit'] ?? 0,
            'survey_id' => $tipe === 'survey' ? ($data['survey_id'] ?? null) : null,
            ...$this->attemptSettings($request, $tipe),
            'certificate_template_id' => $tipe === 'sertifikat' && !empty($request->input('certificate_template_id')) ? (string) $request->input('certificate_template_id') : null,
            'require_all_lessons' => $tipe === 'sertifikat' ? $request->boolean('require_all_lessons', true) : true,
            'prerequisite_survey_id' => $tipe === 'sertifikat' && !empty($request->input('prerequisite_survey_id')) ? (string) $request->input('prerequisite_survey_id') : null,
            'passing_grade' => $tipe === 'sertifikat' ? (int) $request->input('passing_grade', 0) : 0,
            'assignment_allow_text' => $tipe === 'penugasan' ? $request->boolean('assignment_allow_text') : false,
            'assignment_allow_file' => $tipe === 'penugasan' ? $request->boolean('assignment_allow_file', true) : false,
            'assignment_allow_link' => $tipe === 'penugasan' ? $request->boolean('assignment_allow_link') : false,
            'body' => $body,
            'show_description' => true,
            'is_preview' => $request->boolean('is_preview'),
            'is_required' => $request->boolean('is_required', true),
        ];

        // File lama dilepas setelah update: dihapus hanya bila tidak dipakai aktivitas lain.
        $oldPaths = MediaLibrary::pathsOf([$lesson]);

        if ($tipe === 'video') {
            if ($newVideo = $this->resolveMedia($request, 'video_file', $module)) {
                $payload['video_url'] = $newVideo;
            }
            $payload['file_url'] = null;
        } elseif ($tipe === 'url') {
            $payload['file_url'] = $data['file_url'] ?? $lesson->file_url;
            $payload['video_url'] = null;
        } elseif ($tipe === 'berkas' || $tipe === 'penugasan') {
            if ($newFile = $this->resolveMedia($request, 'berkas_file', $module)) {
                $payload['file_url'] = $newFile;
            }
            $payload['video_url'] = null;
        } elseif ($tipe === 'h5p') {
            if ($request->hasFile('berkas_file')) {
                try {
                    $payload['file_url'] = $this->processH5P($request, $lesson);
                } catch (H5PPackageException $e) {
                    return back()->withInput()->withErrors(['berkas_file' => $e->getMessage()]);
                }
            }
            $payload['video_url'] = null;
        }

        $lesson->fill($payload);
        $setRulesChanged = $lesson->isDirty(['survey_id', 'question_count', 'shuffle_questions', 'shuffle_options']);
        $lesson->save();

        // Aturan soal berubah: set acak yang belum dikerjakan dibuat ulang saat peserta membuka lagi.
        // Set yang sudah dikirim tetap (tersalin di survey_responses).
        if ($setRulesChanged) {
            \App\Services\QuestionSetService::discardUnsubmitted($lesson);
        }

        foreach ($oldPaths as $old) {
            MediaLibrary::releaseIfUnused($old);
        }

        return redirect()
            ->route('courses.show', [$course, 'tab' => 'modules'])
            ->with('success', __('Aktivitas berhasil diperbarui.'));
    }

    public function destroy(Course $course, CourseModule $module, CourseLesson $lesson): RedirectResponse
    {
        $this->authorize('update', $course);
        $this->assertModuleBelongsToCourse($module, $course);
        $this->assertLessonBelongsToModule($lesson, $module);

        $paths = MediaLibrary::pathsOf([$lesson]);

        DB::transaction(function () use ($module, $lesson): void {
            if ($lesson->tipe === 'h5p') {
                app(H5PService::class)->deletePackage($lesson);
            }
            $lesson->delete();

            $module->lessons()
                ->orderBy('urutan')
                ->get()
                ->each(function (CourseLesson $item, int $index): void {
                    $item->update(['urutan' => $index + 1]);
                });
        });

        // Setelah aktivitas terhapus: file dihapus hanya bila tidak dipakai kursus/aktivitas lain.
        foreach ($paths as $path) {
            MediaLibrary::releaseIfUnused($path);
        }

        return redirect()
            ->route('courses.show', [$course, 'tab' => 'modules'])
            ->with('success', __('Aktivitas berhasil dihapus.'));
    }

    /**
     * Path file untuk aktivitas: unggahan baru (masuk File Manager, file yang isinya sama dipakai ulang)
     * atau file yang dipilih dari File Manager. Null bila tidak ada keduanya.
     */
    private function resolveMedia(Request $request, string $field, CourseModule $module): ?string
    {
        if ($request->hasFile($field)) {
            [$media] = app(MediaLibrary::class)->store(
                $request->file($field),
                $module->course?->kategori,
                $request->user()?->id,
            );

            return $media->path;
        }

        $mediaId = (string) $request->input('media_file_id');

        return $mediaId !== '' ? MediaFile::query()->whereKey($mediaId)->value('path') : null;
    }

    private function assertModuleBelongsToCourse(CourseModule $module, Course $course): void
    {
        if ($module->course_id !== $course->id) {
            abort(404);
        }
    }

    private function assertLessonBelongsToModule(CourseLesson $lesson, CourseModule $module): void
    {
        if ($lesson->course_module_id !== $module->id) {
            abort(404);
        }
    }

    /** Jenis, maks percobaan, dan kebijakan nilai untuk materi survey. Pre test selalu 1 kali. */
    private function attemptSettings(\Illuminate\Http\Request $request, string $tipe): array
    {
        if ($tipe !== 'survey') {
            return ['survey_mode' => 'kuesioner', 'max_attempts' => 1, 'attempt_score_policy' => 'highest',
                'question_count' => null, 'shuffle_questions' => false, 'shuffle_options' => false, 'show_score' => true];
        }

        // Soal acak dari bank. Jumlah sama dengan / melebihi isi bank = semua soal (disimpan null).
        $bank = \App\Models\SurveyQuestion::query()->where('survey_id', (string) $request->input('survey_id'))->count();
        $count = (int) $request->input('question_count');
        $random = [
            'question_count' => $count > 0 && $count < $bank ? $count : null,
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options' => $request->boolean('shuffle_options'),
            'show_score' => $request->boolean('show_score', true),
        ];

        $mode = array_key_exists((string) $request->input('survey_mode'), \App\Services\SurveyAttemptService::MODES)
            ? (string) $request->input('survey_mode') : 'kuesioner';
        $max = $mode === 'pre_test' ? 1 : max(1, min(\App\Services\SurveyAttemptService::MAX_ATTEMPTS_LIMIT, (int) $request->input('max_attempts', 1)));

        // Nilai yang dipakai selalu tertinggi (keputusan user); input lama diabaikan.
        return ['survey_mode' => $mode, 'max_attempts' => $max, 'attempt_score_policy' => 'highest', ...$random];
    }
}
