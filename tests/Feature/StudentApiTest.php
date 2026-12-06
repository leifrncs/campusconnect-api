<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_index_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/students');

        $response->assertStatus(401);
    }

    public function test_students_crud_and_search_work_when_authenticated(): void
    {
        Sanctum::actingAs(User::factory()->create());

        // Create students
        $createResponse = $this->postJson('/api/v1/students', [
            'student_number' => '2026-0001',
            'name' => 'Alice Reyes',
            'email' => 'alice@university.edu',
            'course' => 'BS Computer Science',
            'year_level' => 3,
        ]);

        $createResponse
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.student_number', '2026-0001')
            ->assertJsonPath('data.name', 'Alice Reyes')
            ->assertJsonPath('data.status', 'active');

        $studentId = $createResponse->json('data.id');

        $this->postJson('/api/v1/students', [
            'student_number' => '2026-0002',
            'name' => 'Bob Santos',
            'email' => 'bob@university.edu',
            'course' => 'BS Information Technology',
            'year_level' => 2,
        ])->assertStatus(201);

        // Validation check on duplicate email / student_number
        $this->postJson('/api/v1/students', [
            'student_number' => '2026-0001',
            'name' => 'Duplicate Student',
            'email' => 'alice@university.edu',
            'course' => 'BSCS',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['student_number', 'email']);

        // Paginated index
        $indexResponse = $this->getJson('/api/v1/students?per_page=1');
        $indexResponse
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2);

        // Search by name, email, course, and student_number
        $this->getJson('/api/v1/students?search=Alice')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Alice Reyes');

        $this->getJson('/api/v1/students?search=bob@university.edu')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.student_number', '2026-0002');

        $this->getJson('/api/v1/students?search=Computer+Science')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $studentId);

        $this->getJson('/api/v1/students?search=2026-0002')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bob Santos');

        // Show
        $this->getJson("/api/v1/students/{$studentId}")
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'alice@university.edu');

        // Update (allows keeping same unique values)
        $this->putJson("/api/v1/students/{$studentId}", [
            'student_number' => '2026-0001',
            'name' => 'Alice Reyes-Cruz',
            'email' => 'alice@university.edu',
            'year_level' => 4,
            'status' => 'graduated',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Alice Reyes-Cruz')
            ->assertJsonPath('data.year_level', 4)
            ->assertJsonPath('data.status', 'graduated');

        // Delete
        $this->deleteJson("/api/v1/students/{$studentId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('students', ['id' => $studentId]);
        $this->getJson("/api/v1/students/{$studentId}")->assertStatus(404);
    }

    public function test_existing_auth_routes_still_work(): void
    {
        $registerResponse = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'testuser@university.edu',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'student_id' => '2026-9999',
        ]);

        $registerResponse
            ->assertStatus(201)
            ->assertJsonStructure(['success', 'message', 'data' => ['user', 'token', 'token_type']]);

        $token = $registerResponse->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'testuser@university.edu');

        $this->withToken($token)
            ->getJson('/api/v1/students')
            ->assertStatus(200);
    }
}
