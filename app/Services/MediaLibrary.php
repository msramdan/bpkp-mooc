<?php

namespace App\Services;

use App\Models\MediaFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Penyimpanan file materi lewat File Manager. Setiap unggahan dicek sidik jarinya (sha256):
 * bila isi file sudah pernah diunggah, file lama dipakai ulang dan unggahan baru tidak disimpan.
 */
class MediaLibrary
{
    public const DIRECTORIES = [
        'video' => 'courses/videos',
        'default' => 'courses/library',
    ];

    /**
     * Simpan file ke pustaka atau pakai ulang file yang isinya sama.
     *
     * @return array{0: MediaFile, 1: bool} [file, true jika memakai file yang sudah ada]
     */
    public function store(UploadedFile $file, ?string $kategori = null, ?int $userId = null, ?string $directory = null, ?string $title = null): array
    {
        $hash = hash_file('sha256', $file->getRealPath());

        $existing = MediaFile::query()->where('sha256', $hash)->first();
        if ($existing && Storage::disk('public')->exists($existing->path)) {
            if ($existing->kategori === null && filled($kategori)) {
                $existing->update(['kategori' => $kategori]);
            }

            return [$existing, true];
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: (string) $file->extension());
        $kind = MediaFile::kindForExtension($ext);
        $directory ??= $kind === 'video' ? self::DIRECTORIES['video'] : self::DIRECTORIES['default'];
        $path = $file->store($directory, 'public');

        $attributes = [
            'title' => $title ?: self::titleFromName($file->getClientOriginalName()),
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'path' => $path,
            'kind' => $kind,
            'extension' => $ext,
            'mime' => $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'kategori' => filled($kategori) ? $kategori : null,
            'uploaded_by' => $userId,
        ];

        // Baris lama yang file fisiknya hilang: perbarui, jangan buat duplikat hash.
        if ($existing) {
            $existing->update($attributes);

            return [$existing, false];
        }

        return [MediaFile::query()->create($attributes + ['sha256' => $hash]), false];
    }

    /** Daftarkan file yang sudah ada di disk public (dipakai perintah indeks file lama). */
    public function register(string $path, ?string $kategori = null, ?string $title = null): ?MediaFile
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return null;
        }

        if ($found = MediaFile::query()->where('path', $path)->first()) {
            return $found;
        }

        $hash = hash_file('sha256', $disk->path($path));
        if ($dupe = MediaFile::query()->where('sha256', $hash)->first()) {
            return $dupe;
        }

        $name = basename($path);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return MediaFile::query()->create([
            // File lama namanya acak; judul aktivitas lebih mudah dicari.
            'title' => filled($title) ? Str::limit(trim($title), 250, '') : self::titleFromName($name),
            'original_name' => $name,
            'path' => $path,
            'kind' => MediaFile::kindForExtension($ext),
            'extension' => $ext,
            'mime' => $disk->mimeType($path) ?: null,
            'size' => (int) $disk->size($path),
            'sha256' => $hash,
            'kategori' => $kategori,
        ]);
    }

    /** Path relatif di disk public dari nilai file_url / video_url (relatif atau URL /storage/...). */
    public static function relativePath(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $pos = strpos($value, '/storage/');
        if ($pos !== false) {
            return ltrim(substr($value, $pos + strlen('/storage/')), '/');
        }

        return preg_match('#^https?://#i', $value) ? null : ltrim($value, '/');
    }

    /**
     * Hapus file bila sudah tidak dipakai aktivitas mana pun (dipanggil SETELAH aktivitas dihapus /
     * diganti filenya). File yang masih dipakai kursus lain dibiarkan. Paket H5P diurus H5PService.
     *
     * @return bool true bila file dihapus
     */
    public static function releaseIfUnused(?string $value): bool
    {
        $path = self::relativePath($value);
        if ($path === null || ! str_starts_with($path, 'courses/') || str_starts_with($path, 'courses/h5p/') || str_contains($path, '..')) {
            return false;
        }

        if (self::isReferenced($path)) {
            return false;
        }

        MediaFile::query()->where('path', $path)->delete();
        $disk = Storage::disk('public');
        if ($disk->exists($path)) {
            $disk->delete($path);
        }

        return true;
    }

    /** Masih ada aktivitas yang memakai path ini (relatif, atau URL lama berisi /storage/{path})? */
    public static function isReferenced(string $path): bool
    {
        $suffix = '%/storage/'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $path);

        return \App\Models\CourseLesson::query()
            ->where(fn ($q) => $q->where('file_url', $path)->orWhere('video_url', $path)
                ->orWhere('file_url', 'like', $suffix)->orWhere('video_url', 'like', $suffix))
            ->exists();
    }

    /**
     * Path file materi (berkas/penugasan/video) milik aktivitas-aktivitas, untuk dilepas setelah dihapus.
     *
     * @param  iterable<\App\Models\CourseLesson>  $lessons
     * @return list<string>
     */
    public static function pathsOf(iterable $lessons): array
    {
        $paths = [];
        foreach ($lessons as $lesson) {
            if ($lesson->tipe === 'h5p') {
                continue;
            }
            foreach ([$lesson->file_url, $lesson->video_url] as $value) {
                if (filled($value)) {
                    $paths[] = (string) $value;
                }
            }
        }

        return array_values(array_unique($paths));
    }

    public static function titleFromName(string $name): string
    {
        $base = pathinfo($name, PATHINFO_FILENAME);
        $base = trim(preg_replace('/[_\-]+/', ' ', $base) ?? $base);

        return Str::limit($base !== '' ? $base : $name, 250, '');
    }

    public static function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $size = (float) $bytes;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return ($i === 0 ? (string) $bytes : number_format($size, $size >= 10 ? 0 : 1, ',', '.')).' '.$units[$i];
    }
}
