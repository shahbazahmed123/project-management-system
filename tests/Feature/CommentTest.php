<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_authenticated_user_can_add_comment(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $commentData = [
            'body' => $this->faker->paragraph,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/tasks/{$task->id}/comments", $commentData);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'message',
                    'comment' => ['id', 'body', 'task_id', 'user_id']
                ]);

        $this->assertDatabaseHas('comments', [
            'body' => $commentData['body'],
            'task_id' => $task->id,
            'user_id' => $user->id
        ]);
    }

    public function test_authenticated_user_can_view_task_comments(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();
        Comment::factory(3)->create(['task_id' => $task->id]);
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/tasks/{$task->id}/comments");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'comments' => [
                        '*' => ['id', 'body', 'task_id', 'user_id']
                    ]
                ]);
    }

    public function test_unauthenticated_user_cannot_add_comment(): void
    {
        $task = Task::factory()->create();

        $commentData = [
            'body' => $this->faker->paragraph,
        ];

        $response = $this->postJson("/api/tasks/{$task->id}/comments", $commentData);

        $response->assertStatus(401);
    }

    public function test_unauthenticated_user_cannot_view_comments(): void
    {
        $task = Task::factory()->create();
        Comment::factory(3)->create(['task_id' => $task->id]);

        $response = $this->getJson("/api/tasks/{$task->id}/comments");

        $response->assertStatus(401);
    }

    public function test_comment_requires_body(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $commentData = []; // Missing body

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/tasks/{$task->id}/comments", $commentData);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['body']);
    }
}
