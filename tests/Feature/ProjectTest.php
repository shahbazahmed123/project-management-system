<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_admin_can_create_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $admin->createToken('test-token')->plainTextToken;

        $projectData = [
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph,
            'start_date' => now()->addDays(1)->format('Y-m-d'),
            'end_date' => now()->addDays(30)->format('Y-m-d'),
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/projects', $projectData);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'message',
                    'project' => ['id', 'title', 'description', 'start_date', 'end_date', 'created_by']
                ]);

        $this->assertDatabaseHas('projects', [
            'title' => $projectData['title'],
            'created_by' => $admin->id
        ]);
    }

    public function test_non_admin_cannot_create_project(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $token = $user->createToken('test-token')->plainTextToken;

        $projectData = [
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph,
            'start_date' => now()->addDays(1)->format('Y-m-d'),
            'end_date' => now()->addDays(30)->format('Y-m-d'),
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/projects', $projectData);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_view_projects(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        Project::factory(3)->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/projects');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'projects' => [
                        '*' => ['id', 'title', 'description', 'start_date', 'end_date']
                    ]
                ]);
    }

    public function test_authenticated_user_can_view_single_project(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $project = Project::factory()->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/projects/{$project->id}");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'project' => ['id', 'title', 'description', 'start_date', 'end_date']
                ]);
    }

    public function test_admin_can_update_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $admin->createToken('test-token')->plainTextToken;

        $project = Project::factory()->create(['created_by' => $admin->id]);

        $updateData = [
            'title' => 'Updated Project Title',
            'description' => 'Updated description',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/projects/{$project->id}", $updateData);

        $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Project updated successfully'
                ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'title' => 'Updated Project Title'
        ]);
    }

    public function test_admin_can_delete_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $admin->createToken('test-token')->plainTextToken;

        $project = Project::factory()->create(['created_by' => $admin->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->deleteJson("/api/projects/{$project->id}");

        $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Project deleted successfully'
                ]);

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id
        ]);
    }
}
