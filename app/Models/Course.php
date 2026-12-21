<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasUuid, Concerns\RecordsActivity;

    protected $fillable = [
        'kode',
        'judul',
        'slug',
        'kategori',
        'id_number',
        'instruktur',
        'thumbnail',
        'durasi_jam',
        'modul_total',
        'level',
        'rating',
        'deskripsi',
        'starts_at',
        'ends_at',
        'ends_at_enabled',
        'instansi',
        'is_forum_open',
        'is_published',
        'is_paid',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_paid' => 'boolean',
            'price' => 'integer',
            'ends_at_enabled' => 'boolean',
            'is_forum_open' => 'boolean',
            'durasi_jam' => 'integer',
            'modul_total' => 'integer',
            'rating' => 'float',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /** Kursus berbayar dengan harga valid. */
    public function requiresPayment(): bool
    {
        return $this->is_paid && (int) $this->price > 0;
    }

    public function priceLabel(): string
    {
        return $this->requiresPayment() ? 'Rp '.number_format((int) $this->price, 0, ',', '.') : __('Gratis');
    }

    public function getTitleAttribute()
    {
        return $this->judul;
    }

    /** Kursus induk (batch 1) dari kelompok batch ini; kursus tanpa induk adalah induknya sendiri. */
    public function batchRoot(): self
    {
        return $this->parent_course_id ? (self::query()->find($this->parent_course_id) ?? $this) : $this;
    }

    /**
     * Semua kursus dalam kelompok batch yang sama (termasuk kursus ini), urut nomor batch.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public function batchFamily(): \Illuminate\Support\Collection
    {
        $rootId = $this->parent_course_id ?: $this->id;

        return self::query()
            ->where(fn ($q) => $q->where('id', $rootId)->orWhere('parent_course_id', $rootId))
            ->orderByRaw('COALESCE(batch, 1)')->orderBy('created_at')
            ->get(['id', 'judul', 'kode', 'batch', 'parent_course_id', 'is_published', 'starts_at']);
    }

    public function batchLabel(): ?string
    {
        return $this->batch ? 'Batch '.$this->batch : null;
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    /** Topics (UI label); stored as course_modules. */
    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('urutan');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function forumThreads(): HasMany
    {
        return $this->hasMany(CourseForumThread::class)->orderByDesc('last_activity_at')->orderByDesc('created_at');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(CourseTag::class)->orderBy('name');
    }

    /**
     * Ganti seluruh tag kursus dengan daftar nama kompetensi yang diberikan.
     *
     * @param  array<int, string>  $names
     */
    public function syncTags(array $names): void
    {
        $names = collect($names)
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values();

        $this->tags()->whereNotIn('name', $names)->delete();

        $existing = $this->tags()->pluck('name');
        $names->diff($existing)->each(fn (string $name) => $this->tags()->create(['name' => $name]));

        $this->unsetRelation('tags');
    }

    public function topicsCount(): int
    {
        if ($this->relationLoaded('modules')) {
            return $this->modules->count();
        }

        return (int) ($this->modules_count ?? $this->modul_total ?? 0);
    }

    public function getThumbnailUrlAttribute(): string
    {
        return $this->thumbnailUrl();
    }

    public function thumbnailUrl(): string
    {
        if ($this->hasUsableThumbnail()) {
            $relative = $this->thumbnailStoragePath();
            if ($relative !== null) {
                return asset('storage/'.$relative);
            }

            $thumbnail = trim((string) $this->thumbnail);
            if (str_starts_with($thumbnail, 'http://') || str_starts_with($thumbnail, 'https://') || str_starts_with($thumbnail, '/')) {
                return $thumbnail;
            }
        }

        return asset((string) config('mooc.course_placeholder', 'images/course-no-image.png'));
    }

    public function hasUsableThumbnail(): bool
    {
        $thumbnail = trim((string) ($this->thumbnail ?? ''));

        if ($thumbnail === '') {
            return false;
        }

        if (str_contains($thumbnail, 'pluginfile.php')) {
            return false;
        }

        if (str_contains($thumbnail, 'images.unsplash.com')) {
            return false;
        }

        return true;
    }

    /**
     * Resolve local public-disk relative path from stored thumbnail value.
     */
    public function thumbnailStoragePath(): ?string
    {
        $thumbnail = trim((string) ($this->thumbnail ?? ''));
        if ($thumbnail === '') {
            return null;
        }

        $prefix = '/storage/';
        $pos = strpos($thumbnail, $prefix);
        if ($pos !== false) {
            $thumbnail = ltrim(substr($thumbnail, $pos + strlen($prefix)), '/');
        }

        if (str_starts_with($thumbnail, 'courses/thumbnails/')) {
            return $thumbnail;
        }

        return null;
    }
}
