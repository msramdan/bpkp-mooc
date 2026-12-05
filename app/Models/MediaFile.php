<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Berkas di File Manager. Satu file fisik bisa dipakai oleh banyak aktivitas kursus;
 * pemakaian dicocokkan lewat course_lessons.file_url / video_url yang menyimpan path relatif.
 */
class MediaFile extends Model
{
    use Concerns\RecordsActivity, HasUuids;

    public const KINDS = [
        'video' => 'Video',
        'dokumen' => 'Dokumen',
        'gambar' => 'Gambar',
        'arsip' => 'Arsip',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'title', 'original_name', 'path', 'kind', 'extension', 'mime', 'size', 'sha256', 'kategori', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public static function kindForExtension(string $ext): string
    {
        $ext = strtolower($ext);

        return match (true) {
            in_array($ext, (array) config('mooc.video_mimes', ['mp4', 'webm']), true) => 'video',
            in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true) => 'gambar',
            in_array($ext, ['zip', 'rar'], true) => 'arsip',
            in_array($ext, ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt'], true) => 'dokumen',
            default => 'lainnya',
        };
    }

    public function url(): string
    {
        return asset('storage/'.$this->path);
    }

    public function icon(): string
    {
        return match (strtolower($this->extension)) {
            'pdf' => 'ri-file-pdf-2-line',
            'doc', 'docx' => 'ri-file-word-2-line',
            'ppt', 'pptx' => 'ri-file-ppt-2-line',
            'xls', 'xlsx' => 'ri-file-excel-2-line',
            'zip', 'rar' => 'ri-file-zip-line',
            'txt' => 'ri-file-text-line',
            default => match ($this->kind) {
                'video' => 'ri-movie-2-line',
                'gambar' => 'ri-image-line',
                default => 'ri-file-line',
            },
        };
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? ucfirst($this->kind);
    }

    /** Aktivitas kursus yang memakai file ini (path relatif, atau URL lama yang berisi /storage/{path}). */
    public function lessonsQuery(): Builder
    {
        return CourseLesson::query()->where(fn (Builder $q) => self::matchPath($q, $this->path));
    }

    /** @return \Illuminate\Support\Collection<int, object{lesson_id:string, lesson_judul:string, course_id:string, course_judul:string, kategori:?string}> */
    public function usages()
    {
        return DB::table('course_lessons as l')
            ->join('course_modules as m', 'm.id', '=', 'l.course_module_id')
            ->join('courses as c', 'c.id', '=', 'm.course_id')
            ->where(fn (QueryBuilder $q) => self::matchPath($q, $this->path, 'l.'))
            ->orderBy('c.judul')
            ->get(['l.id as lesson_id', 'l.judul as lesson_judul', 'c.id as course_id', 'c.judul as course_judul', 'c.kategori']);
    }

    public function isUsed(): bool
    {
        return $this->lessonsQuery()->exists();
    }

    /** Subquery correlated: aktivitas yang memakai media_files.path. */
    public static function usageSubquery(QueryBuilder $q): void
    {
        $q->select(DB::raw(1))
            ->from('course_lessons as ul')
            ->where(function (QueryBuilder $w): void {
                $w->whereColumn('ul.file_url', 'media_files.path')
                    ->orWhereColumn('ul.video_url', 'media_files.path');
            });
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->where('media_files.title', 'like', $like)
                ->orWhere('media_files.original_name', 'like', $like)
                ->orWhereExists(fn (QueryBuilder $s) => self::courseSubquery($s)->where('uc.judul', 'like', $like));
        });
    }

    /** Kategori file sendiri, atau kategori kursus yang memakainya. */
    public function scopeInKategori(Builder $query, string $kategori): Builder
    {
        return $query->where(function (Builder $q) use ($kategori): void {
            $q->where('media_files.kategori', $kategori)
                ->orWhereExists(fn (QueryBuilder $s) => self::courseSubquery($s)->where('uc.kategori', $kategori));
        });
    }

    private static function courseSubquery(QueryBuilder $s): QueryBuilder
    {
        return $s->select(DB::raw(1))
            ->from('course_lessons as ul')
            ->join('course_modules as um', 'um.id', '=', 'ul.course_module_id')
            ->join('courses as uc', 'uc.id', '=', 'um.course_id')
            ->where(function (QueryBuilder $w): void {
                $w->whereColumn('ul.file_url', 'media_files.path')
                    ->orWhereColumn('ul.video_url', 'media_files.path');
            });
    }

    private static function matchPath($q, string $path, string $prefix = ''): void
    {
        $suffix = '%/storage/'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $path);
        $q->where($prefix.'file_url', $path)
            ->orWhere($prefix.'video_url', $path)
            ->orWhere($prefix.'file_url', 'like', $suffix)
            ->orWhere($prefix.'video_url', 'like', $suffix);
    }
}
