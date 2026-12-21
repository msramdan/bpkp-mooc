<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Services\CourseDuplicator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Duplikasi kursus menjadi batch baru (materi ikut, peserta & nilai tidak). */
class CourseDuplicationController extends Controller
{
    public function store(Request $request, Course $course, CourseDuplicator $duplicator): RedirectResponse
    {
        $this->authorize('create', Course::class);

        $usedBatches = $course->batchFamily()->map(fn (Course $c) => (int) ($c->batch ?? 1))->all();

        $data = $request->validateWithBag('duplicateCourse', [
            'judul' => ['required', 'string', 'max:255'],
            'batch' => ['required', 'integer', 'min:1', 'max:999', function ($attribute, $value, $fail) use ($usedBatches) {
                if (in_array((int) $value, $usedBatches, true)) {
                    $fail(__('Batch :n sudah ada untuk kursus ini.', ['n' => (int) $value]));
                }
            }],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'copy_price' => ['nullable', 'boolean'],
        ], [], [
            'judul' => __('judul kursus'),
            'starts_at' => __('tanggal mulai'),
            'ends_at' => __('tanggal selesai'),
        ]);

        $copy = $duplicator->duplicate($course, [
            'judul' => trim($data['judul']),
            'batch' => (int) $data['batch'],
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'copy_price' => $request->boolean('copy_price'),
        ], $request->user());

        return to_route('courses.show', [$copy, 'tab' => 'modules'])->with('success', __(
            'Kursus berhasil diduplikasi sebagai Batch :n (Draft). Periksa materi dan jadwalnya, lalu publikasikan bila sudah siap.',
            ['n' => $copy->batch]
        ));
    }
}
