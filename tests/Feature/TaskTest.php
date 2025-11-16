<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_manager_can_create_task(): void
    {
        Notification::fake();
        
        $manager = User::factory()->create(['role' => 'manager']);
        $user = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create();
        $token = $manager->createToken('test-token')->plainTextToken;

        $taskData = [
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph,
            'status' => 'pending',
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'assigned_to' => $user->id,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/projects/{$project->id}/tasks", $taskData);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'message',
                    'task' => ['id', 'title', 'description', 'status', 'due_date', 'project_id', 'assigned_to']
                ]);

        $this->assertDatabaseHas('tasks', [
            'title' => $taskData['title'],
            'project_id' => $project->id,
            'assigned_to' => $user->id
        ]);
    }

    public function test_non_manager_cannot_create_task(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $taskData = [
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph,
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'assigned_to' => $user->id,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/projects/{$project->id}/tasks", $taskData);

        $response->assertStatus(403);
    }

    public function test_user_can_update_assigned_task(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $task = Task::factory()->create(['assigned_to' => $user->id]);
        $token = $user->createToken('test-token')->plainTextToken;

        $updateData = [
            'status' => 'in-progress',
            'description' => 'Updated task description',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Task updated successfully'
                ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'in-progress'
        ]);
    }

    public function test_user_cannot_update_task_not_assigned_to_them(): void
    {
        $user1 = User::factory()->create(['role' => 'user']);
        $user2 = User::factory()->create(['role' => 'user']);
        $task = Task::factory()->create(['assigned_to' => $user2->id]);
        $token = $user1->createToken('test-token')->plainTextToken;

        $updateData = [
            'status' => 'in-progress',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(403);
    }

    public function test_manager_can_update_any_task(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $user = User::factory()->create(['role' => 'user']);
        $task = Task::factory()->create(['assigned_to' => $user->id]);
        $token = $manager->createToken('test-token')->plainTextToken;

        $updateData = [
            'status' => 'done',
            'title' => 'Updated Task Title',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Task updated successfully'
                ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'done',
            'title' => 'Updated Task Title'
        ]);
    }

    public function test_authenticated_user_can_view_project_tasks(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        Task::factory(3)->create(['project_id' => $project->id]);
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/projects/{$project->id}/tasks");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'tasks' => [
                        '*' => ['id', 'title', 'status', 'due_date', 'project_id', 'assigned_to']
                    ]
                ]);
    }

    public function test_authenticated_user_can_view_single_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/tasks/{$task->id}");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'task' => ['id', 'title', 'description', 'status', 'due_date']
                ]);
    }
}
