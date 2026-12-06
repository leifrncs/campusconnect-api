<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    /**
     * GET /api/v1/students?page=1&per_page=10&search=maria
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 50));
        $search = $request->input('search');

        $students = Student::query()
            ->when($search, fn ($q) => $q->where(fn ($inner) =>
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('course', 'like', "%{$search}%")
                    ->orWhere('student_number', 'like', "%{$search}%")
            ))
            ->latest()
            ->paginate($perPage);

        return response()->json(
            StudentResource::collection($students)->response()->getData(true)
        );
    }

    /**
     * POST /api/v1/students
     */
    public function store(StudentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $student = DB::transaction(function () use ($validated) {
            $user = User::where('email', $validated['email'])
                ->where('role', 'student')
                ->first();

            if ($user) {
                $validated['user_id'] = $user->id;
                $user->update([
                    'name' => $validated['name'],
                    'student_id' => $validated['student_number'] ?? $user->student_id,
                ]);
            }

            return Student::create($validated);
        });

        return response()->json(['data' => new StudentResource($student)], 201);
    }

    /**
     * GET /api/v1/students/{student}
     */
    public function show(Student $student): JsonResponse
    {
        return response()->json(new StudentResource($student));
    }

    /**
     * PUT /api/v1/students/{student}
     */
    public function update(StudentRequest $request, Student $student): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($student, $validated) {
            $originalEmail = $student->email;
            $user = $student->user ?? User::where('email', $originalEmail)->first();

            if ($user) {
                $validated['user_id'] = $user->id;
                $user->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'student_id' => $validated['student_number'] ?? null,
                ]);
            }

            $student->update($validated);
        });

        return response()->json(['data' => new StudentResource($student->fresh())]);
    }

    /**
     * DELETE /api/v1/students/{student}
     */
    public function destroy(Student $student): JsonResponse
    {
        $student->delete();

        return response()->json(null, 204);
    }
}
