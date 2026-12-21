<?php

namespace App\Http\Controllers;

use App\Generators\Services\ImageServiceV2;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller implements HasMiddleware
{
    public function __construct(public ImageServiceV2 $imageServiceV2, public string $avatarPath = 'avatars', public string $disk = 'storage.public')
    {
        //
    }

    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            new Middleware(middleware: 'permission:user view', only: ['index', 'show', 'courses']),
            new Middleware(middleware: 'permission:user create', only: ['create', 'store']),
            new Middleware(middleware: 'permission:user edit', only: ['edit', 'update']),
            new Middleware(middleware: 'permission:user delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $courseId = trim((string) $request->input('course_id', ''));
            $letter = strtoupper(trim((string) $request->input('letter', '')));
            if (! preg_match('/^[A-Z]$/', $letter)) {
                $letter = '';
            }

            $query = User::query()
                ->with(['roles:id,name'])
                ->withCount('courseEnrollments')
                ->when($courseId !== '', function ($q) use ($courseId) {
                    $q->whereExists(function ($exists) use ($courseId) {
                        $exists->select(DB::raw(1))
                            ->from('course_enrollments')
                            ->whereColumn('course_enrollments.user_id', 'users.id')
                            ->where('course_enrollments.course_id', $courseId);
                    });
                })
                ->when(in_array($request->input('tipe'), [User::TIPE_INTERNAL, User::TIPE_EKSTERNAL], true), fn ($q) => $q->where('tipe_peserta', $request->input('tipe')))
                ->when($letter !== '', function ($q) use ($letter) {
                    $q->whereRaw('UPPER(LEFT(TRIM(name), 1)) = ?', [$letter]);
                });

            return DataTables::eloquent($query)
                ->addColumn('role', function (User $user) {
                    $names = $user->getRoleNames();

                    return $names->isNotEmpty() ? e($names->first()) : '—';
                })
                ->addColumn('tipe', fn (User $user) => '<span class="badge '.($user->isEksternal() ? 'bg-warning-transparent' : 'bg-primary-transparent').'">'.e($user->tipePesertaLabel()).'</span>')
                ->addColumn('courses_count', function (User $user) {
                    $count = (int) $user->course_enrollments_count;
                    if ($count <= 0) {
                        return '<span class="text-muted fs-13">0 '.__('kursus').'</span>';
                    }

                    return view('users.partials.course-count-button', [
                        'user' => $user,
                        'count' => $count,
                    ])->render();
                })
                ->addColumn('action', fn (User $user) => view('users.include.action', ['model' => $user])->render())
                ->removeColumn('created_at')
                ->removeColumn('updated_at')
                ->rawColumns(['action', 'courses_count', 'tipe'])
                ->toJson();
        }

        return view('users.index', [
            'courses' => $this->filterCourses(),
            'alphabet' => range('A', 'Z'),
        ]);
    }

    /**
     * Lazy-load courses for one user (modal).
     */
    public function courses(User $user): JsonResponse
    {
        $items = $user->courseEnrollments()
            ->select(['id', 'user_id', 'course_id', 'progress', 'status', 'enrolled_at'])
            ->with(['course:id,judul,kode,kategori,slug'])
            ->latest('enrolled_at')
            ->get()
            ->map(function (CourseEnrollment $enrollment) {
                $course = $enrollment->course;
                if (! $course) {
                    return null;
                }

                return [
                    'title' => $course->judul,
                    'code' => $course->kode,
                    'category' => $course->kategori,
                    'status' => $enrollment->status ? __($enrollment->status) : '—',
                    'progress' => (int) $enrollment->progress,
                    'url' => route('courses.show', [$course, 'tab' => 'peserta']),
                ];
            })
            ->filter()
            ->values();

        return response()->json([
            'name' => $user->name,
            'email' => $user->email,
            'courses' => $items,
        ]);
    }

    public static function forgetCachedLists(): void
    {
        Cache::forget('admin.users.filter-courses');
        Cache::forget('admin.participants.filter-courses');
    }

    /** @return \Illuminate\Support\Collection<int, Course> */
    private function filterCourses()
    {
        return Cache::remember('admin.users.filter-courses', now()->addMinutes(5), function () {
            return Course::query()
                ->select(['id', 'judul', 'kode'])
                ->whereExists(function ($exists) {
                    $exists->select(DB::raw(1))
                        ->from('course_enrollments')
                        ->whereColumn('course_enrollments.course_id', 'courses.id');
                })
                ->orderBy('judul')
                ->get();
        });
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('users.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        return DB::transaction(function () use ($request): RedirectResponse {
            $validated = $request->validated();
            $validated['avatar'] = $this->imageServiceV2->upload(name: 'avatar', path: $this->avatarPath);
            $validated['password'] = bcrypt(value: $request->password);

            $user = User::create(attributes: $validated);
            $user->forceFill(['tipe_peserta' => $validated['tipe_peserta']])->save();

            $role = Role::select(columns: ['id', 'name'])->find(id: $request->role);

            $user->assignRole(roles: $role->name);

            return to_route(route: 'users.index')->with(key: 'success', value: __('The user was created successfully.'));
        });
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $user->load(relations: ['roles:id,name']);

        if ($request->expectsJson()) {
            return response()->json([
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'role' => $user->getRoleNames()->isNotEmpty() ? $user->getRoleNames()->first() : null,
                'email_verified_at' => $user->email_verified_at?->format('Y-m-d H:i'),
                'created_at' => $user->created_at?->format('Y-m-d H:i'),
                'updated_at' => $user->updated_at?->format('Y-m-d H:i'),
                'edit_url' => $request->user()->can('user edit') ? route('users.edit', $user) : null,
            ]);
        }

        return to_route('users.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): View
    {
        $user->load(relations: ['roles:id,name']);

        return view(view: 'users.edit', data: compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        return DB::transaction(function () use ($request, $user): RedirectResponse {
            $validated = $request->validated();
            $validated['avatar'] = $this->imageServiceV2->upload(name: 'avatar', path: $this->avatarPath, defaultImage: $user?->avatar);

            if (! $request->password) {
                unset($validated['password']);
            } else {
                $validated['password'] = bcrypt(value: $request->password);
            }

            $user->update(attributes: $validated);
            $user->forceFill(['tipe_peserta' => $validated['tipe_peserta']])->save();

            $role = Role::select(columns: ['id', 'name'])->find(id: $request->role);

            $user->syncRoles(roles: $role->name);

            return to_route(route: 'users.index')->with(key: 'success', value: __('The user was updated successfully.'));
        });
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        try {
            return DB::transaction(function () use ($user): RedirectResponse {
                $avatar = $user->avatar;

                $user->delete();

                $this->imageServiceV2->delete(path: $this->avatarPath, image: $avatar, disk: $this->disk);

                return to_route(route: 'users.index')->with(key: 'success', value: __('The user was deleted successfully.'));
            });
        } catch (\Exception $e) {
            return to_route(route: 'users.index')->with(key: 'error', value: __("The user can't be deleted because it's related to another table."));
        }
    }
}
