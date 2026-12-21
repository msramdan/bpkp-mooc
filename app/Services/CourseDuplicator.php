<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Duplikasi kursus untuk batch berikutnya (mis. kursus yang sama diadakan 3-4 kali setahun).
 *
 * Yang ikut tersalin: info kursus, thumbnail (file disalin), tag, seluruh topik & aktivitas
 * beserta pengaturannya (bank soal, template sertifikat, paket H5P disalin per aktivitas).
 * Yang TIDAK ikut: peserta terdaftar, progres, nilai/jawaban, pengumpulan tugas, sertifikat
 * terbit, pembelian, dan forum. Hasil duplikat selalu berstatus Draft.
 *
 * Batch dikelompokkan lewat parent_course_id (kursus induk / batch 1) dan nomor batch.
 */
class CourseDuplicator
{
    /**
     * @param  array{judul:string, batch:int, starts_at?:?string, ends_at?:?string, copy_price?:bool}  $options
     */
    public function duplicate(Course $source, array $options, ?User $actor = null): Course
    {
        $copiedFiles = [];

        try {
            return DB::transaction(function () use ($source, $options, $actor, &$copiedFiles): Course {
                $root = $source->batchRoot();
                if ($root->batch === null) {
                    $root->forceFill(['batch' => 1])->saveQuietly();
                }

                $copy = $source->replicate(['kode', 'slug', 'parent_course_id', 'batch']);
                $copy->judul = $options['judul'];
                $copy->kode = self::uniqueCode($options['judul']);
                $copy->slug = self::uniqueSlug($options['judul'], $copy->kode);
                $copy->parent_course_id = $root->id;
                $copy->batch = (int) $options['batch'];
                $copy->is_published = false;
                $copy->starts_at = $options['starts_at'] ?? null;
                $copy->ends_at = $options['ends_at'] ?? null;
                $copy->ends_at_enabled = filled($options['ends_at'] ?? null);
                if (! ($options['copy_price'] ?? true)) {
                    $copy->is_paid = false;
                    $copy->price = 0;
                }
                $copy->thumbnail = $this->copyThumbnail($source, $copiedFiles);

                // Ratusan baris tersalin: cukup satu catatan aktivitas ringkas, bukan per baris.
                activity()->disableLogging();
                try {
                    $copy->save();

                    foreach ($source->tags()->pluck('name') as $name) {
                        $copy->tags()->create(['name' => $name]);
                    }

                    $source->loadMissing('modules.lessons');
                    foreach ($source->modules as $module) {
                        $newModule = $module->replicate();
                        $newModule->course_id = $copy->id;
                        $newModule->save();

                        foreach ($module->lessons as $lesson) {
                            $newLesson = $lesson->replicate();
                            $newLesson->course_module_id = $newModule->id;
                            $newLesson->id = (string) Str::uuid7();
                            if ($lesson->tipe === 'h5p') {
                                $newLesson->file_url = $this->copyH5p($lesson, $newLesson->id, $copiedFiles);
                            }
                            $newLesson->save();
                        }
                    }
                } finally {
                    activity()->enableLogging();
                }

                activity('data')
                    ->performedOn($copy)
                    ->causedBy($actor)
                    ->event('duplicated')
                    ->withProperties([
                        'sumber' => ['id' => $source->id, 'kode' => $source->kode, 'judul' => $source->judul],
                        'batch' => $copy->batch,
                        'topik' => $source->modules->count(),
                        'aktivitas' => $source->modules->sum(fn ($m) => $m->lessons->count()),
                    ])
                    ->log('Duplikasi kursus "'.$source->judul.'" menjadi batch '.$copy->batch);

                return $copy;
            });
        } catch (\Throwable $e) {
            // Transaksi batal: buang file yang sudah sempat disalin agar tidak jadi sampah.
            foreach ($copiedFiles as [$disk, $path, $isDir]) {
                $isDir ? Storage::disk($disk)->deleteDirectory($path) : Storage::disk($disk)->delete($path);
            }
            throw $e;
        }
    }

    /** Nomor batch berikutnya dalam satu kelompok batch. */
    public static function nextBatchNumber(Course $course): int
    {
        $root = $course->batchRoot();
        $max = Course::query()
            ->where(fn ($q) => $q->where('id', $root->id)->orWhere('parent_course_id', $root->id))
            ->max('batch');

        return max((int) $max, 1) + 1;
    }

    /** "Pelatihan X - Batch 2" → "Pelatihan X - Batch 3". */
    public static function suggestedTitle(Course $course, int $batch): string
    {
        $base = trim(preg_replace('/\s*[-–|(]?\s*batch\s*\d+\s*\)?\s*$/iu', '', $course->judul)) ?: $course->judul;

        return Str::limit($base, 230, '').' - Batch '.$batch;
    }

    public static function uniqueCode(string $judul): string
    {
        $base = Str::upper(Str::limit(Str::slug($judul, ''), 12, ''));
        if ($base === '') {
            $base = 'KURSUS';
        }

        $code = $base;
        $i = 1;
        while (Course::query()->where('kode', $code)->exists()) {
            $suffix = (string) $i;
            $code = Str::limit($base, 20 - strlen($suffix), '').$suffix;
            $i++;
        }

        return Str::limit($code, 20, '');
    }

    public static function uniqueSlug(string $judul, string $kode, ?string $ignoreId = null): string
    {
        $base = Str::slug($judul);
        if ($base === '') {
            $base = Str::slug($kode) ?: 'kursus';
        }

        $slug = $base;
        $i = 1;
        while (Course::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    /** Thumbnail disalin ke file baru, supaya menghapus satu batch tidak menghapus gambar batch lain. */
    private function copyThumbnail(Course $source, array &$copiedFiles): ?string
    {
        $relative = $source->thumbnailStoragePath();
        if ($relative === null) {
            return $source->thumbnail;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($relative)) {
            return null;
        }

        $target = 'courses/thumbnails/'.Str::uuid7().'.'.(pathinfo($relative, PATHINFO_EXTENSION) ?: 'jpg');
        $disk->copy($relative, $target);
        $copiedFiles[] = ['public', $target, false];

        return $target;
    }

    /** Paket H5P tersimpan per aktivitas (courses/h5p/{lesson_id}), jadi disalin ke folder aktivitas baru. */
    private function copyH5p(CourseLesson $lesson, string $newLessonId, array &$copiedFiles): ?string
    {
        $from = "courses/h5p/{$lesson->id}";
        $to = "courses/h5p/{$newLessonId}";
        $disk = Storage::disk();

        if (! $disk->exists($from)) {
            return $lesson->file_url;
        }

        foreach ($disk->allFiles($from) as $file) {
            $disk->copy($file, $to.substr($file, strlen($from)));
        }
        $copiedFiles[] = [config('filesystems.default'), $to, true];

        return str_replace($from, $to, (string) $lesson->file_url) ?: null;
    }
}
