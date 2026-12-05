<?php

namespace App\Http\Controllers;

use App\Models\LearningCategory;
use App\Models\MediaFile;
use App\Services\MediaLibrary;
use App\Support\Roles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * File Manager: satu tempat untuk berkas & video materi. File diunggah sekali lalu dipilih
 * ulang oleh kursus lain, sehingga file yang isinya sama tidak menumpuk di storage.
 */
class FileManagerController extends Controller implements HasMiddleware
{
    public const SORTS = [
        'terbaru' => 'Terbaru',
        'nama' => 'Nama A–Z',
        'terbesar' => 'Ukuran terbesar',
        'terpakai' => 'Paling banyak dipakai',
    ];

    public static function middleware(): array
    {
        return [
            new Middleware('role:'.Roles::SUPER_ADMIN),
            new Middleware('permission:course edit'),
        ];
    }

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $files = $this->query($filters)
            ->with('uploader:id,name')
            ->paginate(24)
            ->withQueryString();

        $usages = $this->usagePreview($files->getCollection()->pluck('path')->all());

        return view('file-manager.index', [
            'files' => $files,
            'usages' => $usages,
            'filters' => $filters,
            'stats' => $this->stats(),
            'kindCounts' => MediaFile::query()->select('kind', DB::raw('count(*) as total'))->groupBy('kind')->pluck('total', 'kind'),
            'categories' => LearningCategory::query()->orderBy('name')->pluck('name'),
            'sorts' => self::SORTS,
            'uploadLimits' => $this->uploadLimits(),
        ]);
    }

    /** JSON untuk pemilih file di form aktivitas kursus. */
    public function search(Request $request): JsonResponse
    {
        $filters = $this->filters($request);
        $exts = collect(explode(',', (string) $request->query('ext')))
            ->map(fn ($e) => strtolower(trim($e)))
            ->filter(fn ($e) => preg_match('/^[a-z0-9]{1,10}$/', $e))
            ->values()->all();

        $query = $this->query($filters);
        if ($exts !== []) {
            $query->whereIn('extension', $exts);
        }

        $files = $query->limit(30)->get();
        $usages = $this->usagePreview($files->pluck('path')->all());

        return response()->json([
            'data' => $files->map(fn (MediaFile $f) => $this->present($f, $usages[$f->path] ?? []))->values(),
        ]);
    }

    public function show(MediaFile $mediaFile): JsonResponse
    {
        $usages = $mediaFile->usages();
        $mediaFile->setAttribute('usage_count', $usages->count());

        return response()->json([
            'file' => $this->present($mediaFile, []),
            'usages' => $usages->map(fn ($u) => [
                'course' => $u->course_judul,
                'lesson' => $u->lesson_judul,
                'kategori' => $u->kategori,
                'url' => route('courses.show', [$u->course_id, 'tab' => 'modules']),
            ])->values(),
        ]);
    }

    public function store(Request $request, MediaLibrary $library): JsonResponse|RedirectResponse
    {
        $limits = $this->uploadLimits();

        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['file', 'mimes:'.implode(',', $limits['mimes']), 'max:'.$limits['max_kb']],
            'kategori' => ['nullable', 'string', 'max:120', Rule::exists('learning_categories', 'name')],
        ], [
            'files.required' => __('Pilih minimal satu file.'),
            'files.*.mimes' => __('Format file tidak didukung.'),
            'files.*.max' => __('Ukuran file melebihi batas :max MB.', ['max' => round($limits['max_kb'] / 1024)]),
            'files.*.uploaded' => __('File gagal diunggah. Ukurannya kemungkinan melebihi batas upload server (:max).', ['max' => ini_get('upload_max_filesize')]),
        ]);

        $results = [];
        foreach ($validated['files'] as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            if (in_array($ext, (array) config('mooc.video_mimes', []), true) && $file->getSize() > (int) config('mooc.video_max_kb', 512000) * 1024
                || ! in_array($ext, (array) config('mooc.video_mimes', []), true) && $file->getSize() > $limits['doc_max_kb'] * 1024) {
                $results[] = ['name' => $file->getClientOriginalName(), 'status' => 'error', 'message' => __('Ukuran file melebihi batas.')];

                continue;
            }

            [$media, $reused] = $library->store($file, $validated['kategori'] ?? null, $request->user()?->id);
            $results[] = [
                'name' => $file->getClientOriginalName(),
                'status' => $reused ? 'reused' : 'saved',
                'message' => $reused
                    ? __('Isi file sama dengan ":title" yang sudah ada. Tidak disimpan ulang.', ['title' => $media->title])
                    : __('Tersimpan.'),
                'file' => $this->present($media, []),
            ];
        }

        if ($request->expectsJson()) {
            return response()->json(['results' => $results]);
        }

        return redirect()->route('media-files.index')->with('success', __(':n file diproses.', ['n' => count($results)]));
    }

    public function update(Request $request, MediaFile $mediaFile): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'kategori' => ['nullable', 'string', 'max:120', Rule::exists('learning_categories', 'name')],
        ]);

        $mediaFile->update(['title' => trim($data['title']), 'kategori' => $data['kategori'] ?? null]);

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Perubahan disimpan.'), 'file' => $this->present($mediaFile, [])]);
        }

        return back()->with('success', __('Perubahan disimpan.'));
    }

    public function destroy(Request $request, MediaFile $mediaFile): JsonResponse|RedirectResponse
    {
        if ($mediaFile->isUsed()) {
            $message = __('File masih dipakai di :n aktivitas kursus. Ganti dulu file di aktivitas tersebut.', ['n' => $mediaFile->lessonsQuery()->count()]);

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        DB::transaction(function () use ($mediaFile): void {
            $path = $mediaFile->path;
            $mediaFile->delete();
            Storage::disk('public')->delete($path);
        });

        return $request->expectsJson()
            ? response()->json(['message' => __('File dihapus.')])
            : redirect()->route('media-files.index')->with('success', __('File dihapus.'));
    }

    /** @return array{q:string, kind:string, kategori:string, sort:string} */
    private function filters(Request $request): array
    {
        $kind = (string) $request->query('kind');
        $sort = (string) $request->query('sort');

        return [
            'q' => mb_substr(trim((string) $request->query('q')), 0, 100),
            'kind' => array_key_exists($kind, MediaFile::KINDS) ? $kind : '',
            'kategori' => mb_substr(trim((string) $request->query('kategori')), 0, 120),
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : 'terbaru',
        ];
    }

    private function query(array $filters): Builder
    {
        $query = MediaFile::query()->select('media_files.*')->selectSub($this->usageCountSub(), 'usage_count');

        if ($filters['q'] !== '') {
            $query->search($filters['q']);
        }
        if ($filters['kind'] !== '') {
            $query->where('kind', $filters['kind']);
        }
        if ($filters['kategori'] !== '') {
            $query->inKategori($filters['kategori']);
        }

        return match ($filters['sort']) {
            'nama' => $query->orderBy('title'),
            'terbesar' => $query->orderByDesc('size'),
            'terpakai' => $query->orderByDesc('usage_count')->orderByDesc('created_at'),
            default => $query->orderByDesc('created_at'),
        };
    }

    private function usageCountSub()
    {
        return DB::table('course_lessons as cl')
            ->selectRaw('count(*)')
            ->where(fn ($w) => $w->whereColumn('cl.file_url', 'media_files.path')->orWhereColumn('cl.video_url', 'media_files.path'));
    }

    /**
     * Judul kursus yang memakai tiap path (maks 3 per file), satu query untuk satu halaman.
     *
     * @param  list<string>  $paths
     * @return array<string, list<string>>
     */
    private function usagePreview(array $paths): array
    {
        if ($paths === []) {
            return [];
        }

        $rows = DB::table('course_lessons as l')
            ->join('course_modules as m', 'm.id', '=', 'l.course_module_id')
            ->join('courses as c', 'c.id', '=', 'm.course_id')
            ->where(fn ($w) => $w->whereIn('l.file_url', $paths)->orWhereIn('l.video_url', $paths))
            ->distinct()
            ->get(['l.file_url', 'l.video_url', 'c.judul']);

        $out = [];
        foreach ($rows as $row) {
            foreach ([$row->file_url, $row->video_url] as $p) {
                if ($p !== null && in_array($p, $paths, true) && ! in_array($row->judul, $out[$p] ?? [], true)) {
                    $out[$p][] = $row->judul;
                }
            }
        }

        return $out;
    }

    /** @return array{files:int, size:int, shared:int, saved:int} */
    private function stats(): array
    {
        $rows = DB::query()->fromSub(
            MediaFile::query()->select('size')->selectSub($this->usageCountSub(), 'usage_count')->toBase(),
            't'
        )->selectRaw('count(*) as files, coalesce(sum(size),0) as size, sum(case when usage_count > 1 then 1 else 0 end) as shared, coalesce(sum(case when usage_count > 1 then size * (usage_count - 1) else 0 end),0) as saved')
            ->first();

        return [
            'files' => (int) ($rows->files ?? 0),
            'size' => (int) ($rows->size ?? 0),
            'shared' => (int) ($rows->shared ?? 0),
            'saved' => (int) ($rows->saved ?? 0),
        ];
    }

    /** @return array{mimes: list<string>, max_kb:int, doc_max_kb:int, video_max_kb:int} */
    private function uploadLimits(): array
    {
        $video = (array) config('mooc.video_mimes', ['mp4', 'webm']);
        $docs = array_values(array_unique(array_merge(
            (array) config('mooc.berkas_mimes', ['pdf']),
            (array) config('mooc.penugasan_mimes', []),
        )));
        $docMax = max((int) config('mooc.berkas_max_kb', 10240), (int) config('mooc.penugasan_max_kb', 10240));
        $videoMax = (int) config('mooc.video_max_kb', 512000);

        return [
            'mimes' => array_values(array_unique(array_merge($docs, $video))),
            'doc_mimes' => $docs,
            'video_mimes' => $video,
            'max_kb' => max($docMax, $videoMax),
            'doc_max_kb' => $docMax,
            'video_max_kb' => $videoMax,
        ];
    }

    /** @param  list<string>  $courses */
    private function present(MediaFile $f, array $courses): array
    {
        return [
            'id' => $f->id,
            'title' => $f->title,
            'original_name' => $f->original_name,
            'kind' => $f->kind,
            'kind_label' => $f->kindLabel(),
            'icon' => $f->icon(),
            'ext' => $f->extension,
            'size' => $f->size,
            'size_h' => MediaLibrary::humanSize((int) $f->size),
            'kategori' => $f->kategori,
            'url' => $f->url(),
            'usage_count' => (int) ($f->usage_count ?? 0),
            'courses' => array_slice($courses, 0, 3),
            'created_at' => $f->created_at?->translatedFormat('d M Y'),
            'update_url' => route('media-files.update', $f),
            'delete_url' => route('media-files.destroy', $f),
            'show_url' => route('media-files.show', $f),
        ];
    }
}
