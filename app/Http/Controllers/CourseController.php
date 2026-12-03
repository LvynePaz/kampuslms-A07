<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    // Menampilkan daftar mata kuliah dengan pencarian, filter status, dan pagination
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Course::query()
            ->with('lecturer')
            ->withCount(['students', 'assignments'])
            ->when($user?->role === 'dosen', fn ($query) => $query->where('lecturer_id', $user->id))
            ->when($user?->role === 'mahasiswa', fn ($query) => $query->whereHas('students', fn ($students) => $students->whereKey($user->id)))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($sub) => $sub->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('code', 'like', '%'.$request->q.'%')
            ))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->latest();

        $courses = $query
            ->paginate(15)
            ->withQueryString();
        // filter tetap bertahan saat berpindah halaman

        $routePrefix = explode('.', $request->route()->getName())[0].'.';
        $userRole = $user?->role ?? 'admin';

        return view('courses.index', compact('courses', 'routePrefix', 'userRole'));
    }

    // Menampilkan form tambah mata kuliah
    public function create()
    {
        $lecturers = User::where('role', 'dosen')->select('id', 'name', 'email')->orderBy('name')->get();
        $students = User::where('role', 'mahasiswa')->select('id', 'name', 'nim_nip', 'email')->orderBy('name')->get();

        return view('courses.create', compact('lecturers', 'students'));
    }

    // Menyimpan mata kuliah baru beserta pendaftaran mahasiswa
    public function store(StoreCourseRequest $request)
    {
        $validated = $request->validated();
        $studentIds = $validated['student_ids'] ?? [];
        unset($validated['student_ids']);

        try {
            DB::transaction(function () use ($validated, $studentIds) {
                $course = Course::create($validated);

                if (! empty($studentIds)) {
                    $course->students()->attach($studentIds, ['enrolled_at' => now()]);
                }
            });
        } catch (QueryException $e) {
            if ($e->getCode() == 23000 || str_contains($e->getMessage(), 'Duplicate')) {
                return back()
                    ->withInput()
                    ->withErrors(['student_ids' => 'Data mahasiswa duplikat']);
            }
            throw $e;
        }

        return redirect()
            ->route('admin.courses.index')
            ->with('success', 'Mata kuliah dan pendaftaran mahasiswa berhasil disimpan.');
    }

    // Menampilkan detail satu mata kuliah beserta relasinya
    public function show(Course $course)
    {
        // coursepolicy method view
        Gate::authorize('view', $course);
        $user = request()->user();
        $course->load([
            'lecturer',
            'materials.uploader',
            'materials.course',
            'assignments' => function ($query) use ($user) {
                $query->with(['course', 'submissions' => function ($subQuery) use ($user) {
                    if ($user?->role === 'mahasiswa') {
                        $subQuery->where('user_id', $user->id)->with('grade');
                    } else {
                        $subQuery->with(['student', 'grade']);
                    }
                }]);
                if ($user?->role === 'mahasiswa') {
                    $query->where('status', 'published');
                }
                $query->orderBy('id');
            },
            'students',
        ]);
        $routePrefix = explode('.', request()->route()->getName())[0].'.';
        $userRole = $user?->role ?? 'admin';
        $availableStudents = $userRole === 'dosen'
            ? User::where('role', 'mahasiswa')
                ->whereNotIn('id', $course->students->pluck('id'))
                ->select('id', 'name', 'nim_nip', 'email')
                ->orderBy('name')
                ->get()
            : collect();

        return view('courses.show', compact('course', 'routePrefix', 'userRole', 'availableStudents'));
    }

    // Menampilkan form edit mata kuliah
    public function edit(Course $course)
    {
        // coursepolicy method update
        Gate::authorize('update', $course);
        $lecturers = User::where('role', 'dosen')->select('id', 'name', 'email')->orderBy('name')->get();
        $students = User::where('role', 'mahasiswa')->select('id', 'name', 'nim_nip', 'email')->orderBy('name')->get();
        $course->load('students:id');

        return view('courses.edit', compact('course', 'lecturers', 'students'));
    }

    // Memperbarui data mata kuliah beserta pendaftaran mahasiswa
    public function update(UpdateCourseRequest $request, Course $course)
    {
        // coursepolicy method update
        Gate::authorize('update', $course);
        $validated = $request->validated();
        $studentIds = array_unique($validated['student_ids'] ?? []);
        unset($validated['student_ids']);

        DB::transaction(function () use ($course, $validated, $studentIds) {
            $course->update($validated);
            $course->students()->syncWithPivotValues($studentIds, ['enrolled_at' => now()]);
        });

        return redirect()
            ->route('admin.courses.index')
            ->with('success', 'Mata kuliah dan daftar mahasiswa berhasil diperbarui.');
    }

    // Menghapus mata kuliah
    public function destroy(Course $course)
    {
        // coursepolicy method delete
        Gate::authorize('delete', $course);

        DB::transaction(function () use ($course) {
            $course->assignments()->get()->each->delete();

            $course->delete();
        });

        return redirect()
            ->route('admin.courses.index')
            ->with('success', 'Mata kuliah berhasil dihapus.');
    }

    // Dosen menambahkan mahasiswa ke mata kuliah yang diampu
    public function enrollStudent(Request $request, Course $course)
    {
        Gate::authorize('update', $course);

        $validated = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'mahasiswa')],
        ], [
            'student_id.required' => 'Pilih mahasiswa yang akan ditambahkan.',
            'student_id.exists' => 'Mahasiswa yang dipilih tidak valid.',
        ]);

        $course->students()->syncWithoutDetaching([
            $validated['student_id'] => ['enrolled_at' => now()],
        ]);

        if ($student = User::find($validated['student_id'])) {
            DashboardController::invalidateUserStats($student);
        }

        return redirect()
            ->to(route('dosen.courses.show', $course).'#peserta')
            ->with('success', 'Mahasiswa berhasil ditambahkan ke mata kuliah.');
    }

    // Dosen mengeluarkan mahasiswa dari mata kuliah yang diampu
    public function removeStudent(Course $course, User $student)
    {
        Gate::authorize('update', $course);

        $course->students()->detach($student->id);
        DashboardController::invalidateUserStats($student);

        return redirect()
            ->to(route('dosen.courses.show', $course).'#peserta')
            ->with('success', 'Mahasiswa berhasil dikeluarkan dari mata kuliah.');
    }
}
