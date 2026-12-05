<?php

namespace App\Console\Commands;

use App\Models\CourseLesson;
use App\Models\MediaFile;
use App\Services\MediaLibrary;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Masukkan berkas & video materi yang sudah ada ke File Manager agar bisa dipakai ulang.
 * Tanpa --merge tidak ada file yang dihapus. Dengan --merge, aktivitas yang memakai file
 * berisi sama diarahkan ke satu file, lalu salinan yang tidak terpakai lagi dihapus.
 */
class IndexMediaFilesCommand extends Command
{
    protected $signature = 'mooc:media-index {--dry-run : Hanya tampilkan hasil, tidak menyimpan apa pun} {--merge : Gabungkan file yang isinya sama dan hapus salinannya}';

    protected $description = 'Daftarkan file materi kursus yang sudah ada ke File Manager';

    public function handle(MediaLibrary $library): int
    {
        $dry = (bool) $this->option('dry-run');
        $merge = (bool) $this->option('merge');
        $disk = Storage::disk('public');

        $lessons = CourseLesson::query()
            ->with('module.course:id,kategori')
            ->whereIn('tipe', ['berkas', 'penugasan', 'video'])
            ->get(['id', 'course_module_id', 'judul', 'tipe', 'file_url', 'video_url']);

        $registered = 0;
        $alreadyIn = 0;
        $missing = 0;
        $duplicates = 0;
        $freed = 0;

        foreach ($lessons as $lesson) {
            foreach (['file_url', 'video_url'] as $column) {
                $path = MediaLibrary::relativePath($lesson->{$column});
                if ($path === null) {
                    continue;
                }
                if (! $disk->exists($path)) {
                    $missing++;

                    continue;
                }
                if (MediaFile::query()->where('path', $path)->exists()) {
                    $alreadyIn++;

                    continue;
                }

                $hash = hash_file('sha256', $disk->path($path));
                $twin = MediaFile::query()->where('sha256', $hash)->first();

                if ($twin) {
                    $duplicates++;
                    if ($merge && ! $dry) {
                        $size = (int) $disk->size($path);
                        DB::transaction(function () use ($path, $twin): void {
                            CourseLesson::query()->where('file_url', $path)->update(['file_url' => $twin->path]);
                            CourseLesson::query()->where('video_url', $path)->update(['video_url' => $twin->path]);
                        });
                        $disk->delete($path);
                        $freed += $size;
                    }

                    continue;
                }

                $registered++;
                if (! $dry) {
                    $library->register($path, $lesson->module?->course?->kategori, $lesson->judul);
                }
            }
        }

        $this->table(['Hasil', 'Jumlah'], [
            ['Didaftarkan ke File Manager', $registered],
            ['Sudah ada di File Manager', $alreadyIn],
            ['Isi sama dengan file lain', $duplicates],
            ['File fisik tidak ditemukan', $missing],
        ]);

        if ($merge && ! $dry) {
            $this->info('Storage yang dibebaskan: '.MediaLibrary::humanSize($freed));
        } elseif ($duplicates > 0) {
            $this->line('Jalankan dengan --merge untuk menggabungkan file yang isinya sama.');
        }
        if ($dry) {
            $this->warn('Mode --dry-run: tidak ada yang disimpan.');
        }

        return self::SUCCESS;
    }
}
