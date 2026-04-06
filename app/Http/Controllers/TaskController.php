<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $tasks = Task::with(['project', 'assignee', 'creator'])
            ->when(! $request->user()->isManager(), function ($q) use ($request) {
                $q->where('assigned_to', $request->user()->id);
            })
            ->when($request->project_id, fn($q) => $q->where('project_id', $request->project_id))
            ->when($request->status,     fn($q) => $q->where('status', $request->status))
            ->latest()
            ->get();

        return response()->json($tasks);
    }

    public function store(Request $request)
    {
        abort_if(! $request->user()->isManager(), 403, 'Only managers can create tasks.');

        $data = $request->validate([
            'title'       => 'required|string|max:200',
            'description' => 'nullable|string',
            'status'      => 'in:todo,in_progress,done',
            'priority'    => 'in:low,medium,high',
            'due_date'    => 'nullable|date',
            'project_id'  => 'required|exists:projects,id',
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        $task = Task::create([...$data, 'created_by' => $request->user()->id]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action'  => 'created task',
            'subject' => $task->title,
        ]);

        return response()->json($task->load(['project', 'assignee']), 201);
    }

    public function show(Task $task)
    {
        return response()->json($task->load(['project', 'assignee', 'creator']));
    }

    public function update(Request $request, Task $task)
    {
        $data = $request->validate([
            'title'       => 'sometimes|string|max:200',
            'description' => 'nullable|string',
            'priority'    => 'in:low,medium,high',
            'due_date'    => 'nullable|date',
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        $task->update($data);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action'  => 'updated task',
            'subject' => $task->title,
        ]);

        return response()->json($task->load(['project', 'assignee']));
    }

    public function updateStatus(Request $request, Task $task)
    {
        $request->validate(['status' => 'required|in:todo,in_progress,done']);
        $task->update(['status' => $request->status]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action'  => "moved task to {$request->status}",
            'subject' => $task->title,
        ]);

        return response()->json($task->load(['project', 'assignee']));
    }

    public function destroy(Request $request, Task $task)
    {
        abort_if(! $request->user()->isManager(), 403, 'Only managers can delete tasks.');
        $title = $task->title;
        $task->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action'  => 'deleted task',
            'subject' => $title,
        ]);

        return response()->json(['message' => 'Task deleted.']);
    }
}
