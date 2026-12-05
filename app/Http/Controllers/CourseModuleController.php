<?php

namespace App\Http\Controllers;

use App\Http\Requests\Courses\StoreCourseModuleRequest;
use App\Models\Course;
use App\Models\CourseModule;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class CourseModuleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('role:'.Roles::SUPER_ADMIN),
            new Middleware('permission:course edit'),
        ];
    }

    public function store(StoreCourseModuleRequest $request, Course $course): RedirectResponse
    {
        $this->authorize('update', $course);

        DB::transaction(function () use ($request, $course): void {
            $nextUrutan = (int) $course->modules()->max('urutan') + 1;

            $course->modules()->create([
                'urutan' => max(1, $nextUrutan),
                'judul' => $request->validated('judul'),
                'deskripsi' => $request->validated('deskripsi'),
                'durasi_menit' => $request->validated('durasi_menit') ?? 0,
            ]);

            $course->update(['modul_total' => $course->modules()->count()]);
        });

        return redirect()
            ->route('courses.show', [$course, 'tab' => 'modules'])
            ->with('success', __('Topik berhasil ditambahkan.'));
    }

    public function update(StoreCourseModuleRequest $request, Course $course, CourseModule $module): RedirectResponse
    {
        $this->authorize('update', $course);
        $this->assertModuleBelongsToCourse($module, $course);

        $module->update([
            'judul' => $request->validated('judul'),
            'deskripsi' => $request->validated('deskripsi'),
            'durasi_menit' => $request->validated('durasi_menit') ?? 0,
        ]);

        return redirect()
            ->route('courses.show', [$course, 'tab' => 'modules'])
            ->with('success', __('Topik berhasil diperbarui.'));
    }

    public function destroy(Course $course, CourseModule $module): RedirectResponse
    {
        $this->authorize('update', $course);
        $this->assertModuleBelongsToCourse($module, $course);

        $paths = \App\Services\MediaLibrary::pathsOf($module->lessons()->get(['tipe', 'file_url', 'video_url']));

        DB::transaction(function () use ($course, $module): void {
            $module->delete();

            $course->modules()
                ->orderBy('urutan')
                ->get()
                ->each(function (CourseModule $item, int $index): void {
                    $item->update(['urutan' => $index + 1]);
                });

            $course->update(['modul_total' => $course->modules()->count()]);
        });

        foreach ($paths as $path) {
            \App\Services\MediaLibrary::releaseIfUnused($path);
        }

        return redirect()
            ->route('courses.show', [$course, 'tab' => 'modules'])
            ->with('success', __('Topik berhasil dihapus.'));
    }

    public function reorder(\Illuminate\Http\Request $request, Course $course): \Illuminate\Http\JsonResponse
    {
        $this->authorize('update', $course);

        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'uuid'],
        ]);

        $ids = $validated['order'];
        $ownedIds = $course->modules()->whereIn('id', $ids)->pluck('id')->all();

        if (count($ownedIds) !== count($ids) || count(array_unique($ids)) !== $course->modules()->count()) {
            abort(422, __('Urutan topik tidak valid.'));
        }

        DB::transaction(function () use ($course, $ids): void {
            // Unique index (course_id, urutan): geser dulu ke nilai sementara agar tidak bentrok saat ditukar.
            CourseModule::query()
                ->where('course_id', $course->id)
                ->update(['urutan' => DB::raw('urutan + 30000')]);

            foreach ($ids as $index => $id) {
                CourseModule::query()
                    ->where('course_id', $course->id)
                    ->whereKey($id)
                    ->update(['urutan' => $index + 1]);
            }

            $course->update(['modul_total' => $course->modules()->count()]);
        });

        return response()->json(['ok' => true]);
    }

    private function assertModuleBelongsToCourse(CourseModule $module, Course $course): void
    {
        if ($module->course_id !== $course->id) {
            abort(404);
        }
    }
}
