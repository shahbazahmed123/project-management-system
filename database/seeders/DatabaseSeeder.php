<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use App\Models\Comment;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create 3 admins
        $admins = User::factory(3)->create([
            'role' => 'admin',
        ]);

        // Create 3 managers
        $managers = User::factory(3)->create([
            'role' => 'manager',
        ]);

        // Create 5 regular users
        $users = User::factory(5)->create([
            'role' => 'user',
        ]);

        // Combine all users
        $allUsers = $admins->concat($managers)->concat($users);

        // Create 5 projects (created by admins)
        $projects = collect();
        foreach (range(1, 5) as $index) {
            $projects->push(Project::factory()->create([
                'created_by' => $admins->random()->id,
            ]));
        }

        // Create 10 tasks (assigned to various users)
        $tasks = collect();
        foreach (range(1, 10) as $index) {
            $tasks->push(Task::factory()->create([
                'project_id' => $projects->random()->id,
                'assigned_to' => $allUsers->random()->id,
            ]));
        }

        // Create 10 comments (on various tasks by various users)
        foreach (range(1, 10) as $index) {
            Comment::factory()->create([
                'task_id' => $tasks->random()->id,
                'user_id' => $allUsers->random()->id,
            ]);
        }
    }
}
