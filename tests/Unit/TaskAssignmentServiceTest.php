<?php

namespace Tests\Unit;

use App\Models\Task;
use App\Models\User;
use App\Services\TaskAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TaskAssignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private TaskAssignmentService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TaskAssignmentService();
    }

    public function test_can_assign_task_to_valid_user(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $task = Task::factory()->create();

        $result = $this->service->assignTask($task, $user->id);

        $this->assertEquals($user->id, $result->assigned_to);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assigned_to' => $user->id
        ]);
    }

    public function test_can_assign_task_to_manager(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $task = Task::factory()->create();

        $result = $this->service->assignTask($task, $manager->id);

        $this->assertEquals($manager->id, $result->assigned_to);
    }

    public function test_cannot_assign_task_to_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $task = Task::factory()->create();

        $this->expectException(ValidationException::class);
        $this->service->assignTask($task, $admin->id);
    }

    public function test_cannot_assign_task_to_nonexistent_user(): void
    {
        $task = Task::factory()->create();

        $this->expectException(ValidationException::class);
        $this->service->assignTask($task, 99999);
    }

    public function test_cannot_assign_task_when_user_has_max_pending_tasks(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        
        // Create 10 pending tasks for the user
        Task::factory(10)->create([
            'assigned_to' => $user->id,
            'status' => 'pending'
        ]);

        $newTask = Task::factory()->create();

        $this->expectException(ValidationException::class);
        $this->service->assignTask($newTask, $user->id);
    }

    public function test_can_reassign_task(): void
    {
        $user1 = User::factory()->create(['role' => 'user']);
        $user2 = User::factory()->create(['role' => 'user']);
        $task = Task::factory()->create(['assigned_to' => $user1->id]);

        $result = $this->service->reassignTask($task, $user2->id);

        $this->assertEquals($user2->id, $result->assigned_to);
    }

    public function test_get_user_task_stats(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        
        Task::factory(2)->create(['assigned_to' => $user->id, 'status' => 'pending']);
        Task::factory(1)->create(['assigned_to' => $user->id, 'status' => 'in-progress']);
        Task::factory(3)->create(['assigned_to' => $user->id, 'status' => 'done']);

        $stats = $this->service->getUserTaskStats($user->id);

        $this->assertEquals(6, $stats['total_tasks']);
        $this->assertEquals(2, $stats['pending_tasks']);
        $this->assertEquals(1, $stats['in_progress_tasks']);
        $this->assertEquals(3, $stats['completed_tasks']);
        $this->assertEquals($user->id, $stats['user']->id);
    }
}
