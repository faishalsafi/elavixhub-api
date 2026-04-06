<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $projects = Project::with(['creator', 'tasks'])
            ->when(! $request->user()->isManager(), function ($q) use ($request) {
                // Members only see projects that have tasks assigned to them
                $q->whereHas('tasks', fn($t) => $t->where('assigned_to', $request->user()->id));
            })
            ->latest()
            ->get()
            ->map(function ($p) {
                $p->task_counts = $p->task_counts;
                return $p;
            });

        return response()->json($projects);
    }

    public function store(Request $request)
    {
        $this->authorizeManager($request);

        $data = $request->validate([
            'name'        => 'required|string|max:150',
            'description' => 'nullable|string',
            'status'      => 'in:active,completed,on_hold',
            'color'       => 'nullable|string|max:7',
            'deadline'    => 'nullable|date',
        ]);

        $project = Project::create([...$data, 'created_by' => $request->user()->id]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action'  => 'created project',
            'subject' => $project->name,
        ]);

        return response()->json($project->load('creator'), 201);
    }

    public function show(Project $project)
    {
        return response()->json($project->load(['creator', 'tasks.assignee']));
    }

    public function update(Request $request, Project $project)
    {
        $this->authorizeManager($request);

        $data = $request->validate([
            'name'        => 'sometimes|string|max:150',
            'description' => 'nullable|string',
            'status'      => 'in:active,completed,on_hold',
            'color'       => 'nullable|string|max:7',
            'deadline'    => 'nullable|date',
        ]);

        $project->update($data);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action'  => 'updated project',
            'subject' => $project->name,
        ]);

        return response()->json($project);
    }

    public function destroy(Request $request, Project $project)
    {
        $this->authorizeManager($request);
        $name = $project->name;
        $project->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action'  => 'deleted project',
            'subject' => $name,
        ]);

        return response()->json(['message' => 'Project deleted.']);
    }

    private function authorizeManager(Request $request)
    {
        abort_if(! $request->user()->isManager(), 403, 'Only managers can perform this action.');
    }
}
