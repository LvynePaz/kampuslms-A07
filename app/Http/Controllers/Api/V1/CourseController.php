<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\CourseResource;
use App\Http\Resources\MaterialResource;
use App\Models\Course;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Course::query()->with('lecturer')->withCount(['materials', 'assignments']);

        if ($user->role === 'dosen') {
            $query->where('lecturer_id', $user->id);
        } elseif ($user->role === 'mahasiswa') {
            $query->whereHas('students', fn ($students) => $students->whereKey($user->id));
        } else {
            abort(403);
        }

        return ApiResponse::collection($query->orderBy('id')->paginate(15), CourseResource::class);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $course = Course::query()
            ->with('lecturer')
            ->withCount(['materials', 'assignments'])
            ->whereKey($id)
            ->firstOrFail();

        Gate::authorize('view', $course);

        return ApiResponse::item(new CourseResource($course));
    }

    public function materials(Request $request, int $id): JsonResponse
    {
        $course = Course::findOrFail($id);
        Gate::authorize('view', $course);

        $materials = $course->materials()->with('uploader')->orderBy('id')->paginate(15);

        return ApiResponse::collection($materials, MaterialResource::class);
    }

    public function assignments(Request $request, int $id): JsonResponse
    {
        $course = Course::findOrFail($id);
        Gate::authorize('view', $course);
        $filters = $request->validate([
            'status' => ['sometimes', 'in:draft,published'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $query = $course->assignments()->with('course.lecturer');

        if ($user->role === 'mahasiswa') {
            $query->where('status', 'published');
        } elseif (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $assignments = $query->orderByDesc('due_at')->paginate(15);

        return ApiResponse::collection($assignments, AssignmentResource::class);
    }
}
