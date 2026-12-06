<?php

namespace App\Http\Requests;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $studentParam = $this->route('student');
        $studentModel = $studentParam instanceof Student
            ? $studentParam
            : ($studentParam !== null ? Student::find($studentParam) : null);

        $studentId = $studentModel?->id;
        $linkedUserId = $studentModel?->user_id
            ?? ($studentModel ? User::where('email', $studentModel->email)->value('id') : null);

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('students', 'email')->ignore($studentId),
                function (string $attribute, mixed $value, \Closure $fail) use ($studentModel, $linkedUserId): void {
                    $existingUser = User::where('email', $value)->first();
                    if (!$existingUser) {
                        return;
                    }
                    // Allow keeping/linking the same student user account.
                    if ($studentModel && $linkedUserId === $existingUser->id) {
                        return;
                    }
                    if (!$studentModel && $existingUser->isStudent() && !$existingUser->student()->exists()) {
                        return;
                    }
                    $fail('This email is already registered.');
                },
            ],
            'course' => ['required', 'string', 'max:100'],
            'year_level' => ['required', 'integer', 'min:1', 'max:5'],
            'student_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('students', 'student_number')->ignore($studentId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email is already registered.',
            'student_number.unique' => 'This student number is already in use.',
        ];
    }
}
