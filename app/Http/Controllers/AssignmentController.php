<?php

namespace App\Http\Controllers;

use App\Events\AssignmentPublished;
use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AssignmentController extends Controller
{
    public function index(Request $request, Course $course)
    {
        // Validasi apakah user bisa mengakses matkul ini menggunakan Gate
        Gate::authorize('view', $course);

        if ($request->wantsJson()) {
            $query = $course->assignments();
            if ($request->user()?->role === 'mahasiswa') {
                $query->where('status', 'published');
            }

            return response()->json($query->get([
                'id',
                'title',
                'instructions',
                'due_at',
                'max_score',
                'allow_late',
                'status',
            ]));
        }

        $user = $request->user();
        $routePrefix = ($user?->role === 'dosen') ? 'dosen.' : 'mahasiswa.';

        return redirect()->route($routePrefix.'courses.show', $course);
    }

    public function show(Request $request, Assignment $assignment)
    {

        // validasi apakah user bisa mengakses tugas ini menggunakan Gate
        Gate::authorize('view', $assignment);

        $course = $assignment->course;

        if ($request->wantsJson()) {
            return response()->json($assignment->only([
                'id',
                'title',
                'instructions',
                'due_at',
                'max_score',
                'allow_late',
                'status',
            ]));
        }

        return view('assignments.show', compact('course', 'assignment'));
    }

    public function submissions(Request $request, Assignment $assignment)
    {
        Gate::authorize('update', $assignment);

        $assignment->load('course');
        $allStudents = $assignment->course->students()
            ->select('users.id', 'users.name', 'users.nim_nip')
            ->with(['submissions' => fn ($query) => $query
                ->where('assignment_id', $assignment->id)
                ->select('id', 'user_id', 'assignment_id', 'original_name', 'file_size', 'is_late', 'submitted_at')
                ->with(['grade' => fn ($query) => $query
                    ->select('id', 'submission_id', 'score', 'feedback')])])
            ->orderBy('users.name')
            ->get();

        $stats = [
            'total' => $allStudents->count(),
            'submitted' => $allStudents->filter(fn ($s) => $s->submissions->isNotEmpty() && ! $s->submissions->first()->is_late)->count(),
            'late' => $allStudents->filter(fn ($s) => $s->submissions->isNotEmpty() && $s->submissions->first()->is_late)->count(),
            'missing' => $allStudents->filter(fn ($s) => $s->submissions->isEmpty())->count(),
        ];

        $students = $allStudents;

        if ($search = $request->input('search')) {
            $search = strtolower($search);
            $students = $students->filter(fn ($s) => str_contains(strtolower($s->name), $search) ||
                str_contains(strtolower($s->nim_nip ?? ''), $search)
            );
        }

        if ($status = $request->input('status')) {
            if ($status === 'submitted') {
                $students = $students->filter(fn ($s) => $s->submissions->isNotEmpty() && ! $s->submissions->first()->is_late);
            } elseif ($status === 'late') {
                $students = $students->filter(fn ($s) => $s->submissions->isNotEmpty() && $s->submissions->first()->is_late);
            } elseif ($status === 'missing') {
                $students = $students->filter(fn ($s) => $s->submissions->isEmpty());
            }
        }

        $course = $assignment->course;

        return view('assignments.submissions', compact('assignment', 'course', 'students', 'stats'));
    }

    public function create(Request $request, Course $course)
    {
        Gate::authorize('update', $course);

        return view('assignments.create', compact('course'));
    }

    public function store(Request $request, Course $course)
    {
        Gate::authorize('update', $course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'due_at' => ['required', 'date', 'after:now'],
            'max_score' => ['required', 'integer', 'between:1,100'],
            'allow_late' => ['sometimes', 'boolean'],
            'status' => ['required', 'in:draft,published'],
        ], [
            'title.required' => 'Judul tugas wajib diisi.',
            'due_at.required' => 'Batas waktu pengumpulan wajib diisi.',
            'due_at.after' => 'Batas waktu pengumpulan tidak boleh di masa lalu atau hari kemarin.',
            'max_score.required' => 'Nilai maksimal wajib diisi.',
        ]);

        $validated['allow_late'] = $request->has('allow_late')
            ? $request->boolean('allow_late')
            : true;
        $validated['created_by'] = $request->user()->id;

        $assignment = $course->assignments()->create($validated);

        if ($assignment->status === 'published') {
            AssignmentPublished::dispatch($assignment);
        }

        return redirect()
            ->route('dosen.courses.show', $course)
            ->with('success', 'Tugas kuliah berhasil dibuat.');
    }

    public function edit(Request $request, Assignment $assignment)
    {
        Gate::authorize('update', $assignment);
        $course = $assignment->course;

        return view('assignments.edit', compact('course', 'assignment'));
    }

    public function update(Request $request, Assignment $assignment)
    {
        Gate::authorize('update', $assignment);
        $course = $assignment->course;

        $unchangedPastDeadline = $assignment->due_at
            && $assignment->due_at->isPast()
            && $request->input('due_at') === $assignment->due_at->format('Y-m-d\TH:i');

        $dueAtRules = $unchangedPastDeadline
            ? ['required', 'date']
            : ['required', 'date', 'after:now'];

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'due_at' => $dueAtRules,
            'max_score' => ['required', 'integer', 'between:1,100'],
            'allow_late' => ['sometimes', 'boolean'],
            'status' => ['required', 'in:draft,published'],
        ], [
            'title.required' => 'Judul tugas wajib diisi.',
            'due_at.required' => 'Batas waktu pengumpulan wajib diisi.',
            'due_at.after' => 'Batas waktu pengumpulan tidak boleh di masa lalu atau hari kemarin.',
            'max_score.required' => 'Nilai maksimal wajib diisi.',
        ]);

        if ($request->has('allow_late')) {
            $validated['allow_late'] = $request->boolean('allow_late');
        }

        $previousStatus = $assignment->status;
        $updated = $assignment->update($validated);

        if ($updated && $previousStatus !== 'published' && $assignment->status === 'published') {
            AssignmentPublished::dispatch($assignment);
        }

        return redirect()
            ->route('dosen.courses.show', $course)
            ->with('success', 'Tugas kuliah berhasil diperbarui.');
    }

    public function destroy(Request $request, Assignment $assignment)
    {
        Gate::authorize('delete', $assignment);
        $course = $assignment->course;

        DB::transaction(function () use ($assignment) {
            $assignment->delete();
        });

        return redirect()
            ->route('dosen.courses.show', $course)
            ->with('success', 'Tugas kuliah berhasil dihapus.');
    }
}
