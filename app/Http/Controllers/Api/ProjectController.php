<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Cache project listings for 60 minutes
        $projects = Cache::remember('projects_list', 3600, function () {
            return Project::with(['creator', 'tasks'])->get();
        });

        return response()->json([
            'projects' => $projects,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $project = Project::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'created_by' => $request->user()->id,
        ]);

        // Clear cache when new project is created
        Cache::forget('projects_list');

        return response()->json([
            'message' => 'Project created successfully',
            'project' => $project->load('creator'),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $project = Project::with(['creator', 'tasks.assignedUser'])->findOrFail($id);

        return response()->json([
            'project' => $project,
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $project = Project::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'sometimes|required|date',
            'end_date' => 'sometimes|required|date|after_or_equal:start_date',
        ]);

        $project->update($validated);

        // Clear cache when project is updated
        Cache::forget('projects_list');

        return response()->json([
            'message' => 'Project updated successfully',
            'project' => $project->load('creator'),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $project = Project::findOrFail($id);
        $project->delete();

        // Clear cache when project is deleted
        Cache::forget('projects_list');

        return response()->json([
            'message' => 'Project deleted successfully',
        ], 200);
    }
}
