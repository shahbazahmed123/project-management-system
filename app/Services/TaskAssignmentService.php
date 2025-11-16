<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class TaskAssignmentService
{
    /**
     * Assign a task to a user with validation
     */
    public function assignTask(Task $task, int $userId): Task
    {
        $user = User::find($userId);
        
        if (!$user) {
            throw ValidationException::withMessages([
                'assigned_to' => ['The selected user does not exist.'],
            ]);
        }

        // Validate that the user can be assigned tasks
        if (!in_array($user->role, ['manager', 'user'])) {
            throw ValidationException::withMessages([
                'assigned_to' => ['Only managers and users can be assigned tasks.'],
            ]);
        }

        // Check if user already has too many pending tasks (max 10)
        $pendingTasksCount = Task::where('assigned_to', $userId)
            ->where('status', 'pending')
            ->count();

        if ($pendingTasksCount >= 10) {
            throw ValidationException::withMessages([
                'assigned_to' => ['User already has maximum number of pending tasks (10).'],
            ]);
        }

        $task->assigned_to = $userId;
        $task->save();

        return $task->load('assignedUser');
    }

    /**
     * Reassign a task to another user
     */
    public function reassignTask(Task $task, int $newUserId): Task
    {
        return $this->assignTask($task, $newUserId);
    }

    /**
     * Get user's task statistics
     */
    public function getUserTaskStats(int $userId): array
    {
        $user = User::findOrFail($userId);
        
        return [
            'user' => $user,
            'total_tasks' => Task::where('assigned_to', $userId)->count(),
            'pending_tasks' => Task::where('assigned_to', $userId)->where('status', 'pending')->count(),
            'in_progress_tasks' => Task::where('assigned_to', $userId)->where('status', 'in-progress')->count(),
            'completed_tasks' => Task::where('assigned_to', $userId)->where('status', 'done')->count(),
        ];
    }
}
