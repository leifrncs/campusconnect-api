<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * Seed the students table using existing student accounts in users.
     */
    public function run(): void
    {
        $academicInfo = [
            'student@university.edu' => ['course' => 'BSIT', 'year_level' => 3],
            'maria@university.edu'   => ['course' => 'BSCS', 'year_level' => 3],
            'pedro@university.edu'   => ['course' => 'BSIT', 'year_level' => 2],
            'ana@university.edu'     => ['course' => 'BSIS', 'year_level' => 4],
            'carlo@university.edu'   => ['course' => 'BSCS', 'year_level' => 2],
        ];

        $studentUsers = User::where('role', 'student')->get();

        if ($studentUsers->isEmpty()) {
            $this->command?->warn('No student users found in users table. Run UserSeeder first.');
            return;
        }

        foreach ($studentUsers as $user) {
            $info = $academicInfo[$user->email] ?? ['course' => 'BSIT', 'year_level' => 1];

            $student = Student::firstOrCreate(
                ['email' => $user->email],
                [
                    'user_id'        => $user->id,
                    'name'           => $user->name,
                    'course'         => $info['course'],
                    'year_level'     => $info['year_level'],
                    'student_number' => $user->student_id,
                ]
            );

            if ($student->user_id === null) {
                $student->update(['user_id' => $user->id]);
            }
        }

        $this->command?->info("✅ Students seeded ({$studentUsers->count()} student records synced from users).");
    }
}
