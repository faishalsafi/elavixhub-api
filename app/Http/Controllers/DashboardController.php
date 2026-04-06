<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $taskQuery = Task::when(! $user->isManager(), fn($q) => $q->where('assigned_to', $user->id));

        $stats = [
            'total_projects'   => $user->isManager() ? Project::count() : Project::whereHas('tasks', fn($t) => $t->where('assigned_to', $user->id))->count(),
            'total_tasks'      => (clone $taskQuery)->count(),
            'tasks_todo'       => (clone $taskQuery)->where('status', 'todo')->count(),
            'tasks_in_progress'=> (clone $taskQuery)->where('status', 'in_progress')->count(),
            'tasks_done'       => (clone $taskQuery)->where('status', 'done')->count(),
            'team_members'     => $user->isManager() ? User::where('role', 'member')->count() : null,
        ];

        // Weekly task activity (last 7 days)
        $weekly = collect(range(6, 0))->map(function ($daysAgo) use ($taskQuery, $user) {
            $date  = now()->subDays($daysAgo)->toDateString();
            $q     = Task::whereDate('created_at', $date)
                         ->when(! $user->isManager(), fn($q) => $q->where('assigned_to', $user->id));
            return [
                'date'  => now()->subDays($daysAgo)->format('D'),
                'count' => $q->count(),
            ];
        });

        // Recent activity
        $activity = \App\Models\ActivityLog::with('user')
            ->when(! $user->isManager(), fn($q) => $q->where('user_id', $user->id))
            ->latest()
            ->take(8)
            ->get();

        return response()->json(compact('stats', 'weekly', 'activity'));
    }
}


// ─────────────────────────────────────────────────────────────


namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        abort_if(! $request->user()->isManager(), 403);

        $members = User::where('role', 'member')
            ->withCount(['assignedTasks as total_tasks',
                'assignedTasks as pending_tasks' => fn($q) => $q->whereIn('status', ['todo','in_progress']),
                'assignedTasks as done_tasks'    => fn($q) => $q->where('status', 'done'),
            ])
            ->get();

        return response()->json($members);
    }

    public function members(Request $request)
    {
        return response()->json(User::where('role', 'member')->select('id', 'name', 'email')->get());
    }
}
