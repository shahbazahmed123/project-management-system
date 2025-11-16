<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\Project;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * Display tasks for a specific project.
     */
    public function indexByProject(string $projectId)
    {
        $project = Project::findOrFail($projectId);
        $tasks = $project->tasks()->with(['assignedUser', 'project'])->get();

        return response()->json([
            'tasks' => $tasks,
        ], 200);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $task = Task::with(['project', 'assignedUser', 'comments.user'])->findOrFail($id);

        return response()->json([
            'task' => $task,
        ], 200);
    }

    /**
     * Store a newly created task for a project.
     */
    public function store(Request $request, string $projectId)
    {
        $project = Project::findOrFail($projectId);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:pending,in-progress,done',
            'due_date' => 'required|date',
            'assigned_to' => 'required|exists:users,id',
        ]);

        $task = Task::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'] ?? 'pending',
            'due_date' => $validated['due_date'],
            'project_id' => $project->id,
            'assigned_to' => $validated['assigned_to'],
        ]);

        // Send notification to assigned user
        $assignedUser = User::find($validated['assigned_to']);
        if ($assignedUser) {
            $assignedUser->notify(new TaskAssigned($task->load('project')));
        }

        return response()->json([
            'message' => 'Task created successfully',
            'task' => $task->load(['project', 'assignedUser']),
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $task = Task::findOrFail($id);

        // Check if user is manager or assigned user
        $user = $request->user();
        if ($user->role !== 'manager' && $task->assigned_to !== $user->id) {
            return response()->json([
                'message' => 'Unauthorized. You can only update tasks assigned to you or if you are a manager.',
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'sometimes|required|in:pending,in-progress,done',
            'due_date' => 'sometimes|required|date',
            'assigned_to' => 'sometimes|required|exists:users,id',
        ]);

        $task->update($validated);

        return response()->json([
            'message' => 'Task updated successfully',
            'task' => $task->load(['project', 'assignedUser']),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $task = Task::findOrFail($id);
        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully',
        ], 200);
    }
}
