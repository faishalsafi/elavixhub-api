<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        abort_if(! $request->user()->isManager(), 403, 'Only managers can view team.');

        return response()->json(
            User::where('role', 'member')
                ->withCount([
                    'assignedTasks as total_tasks',
                    'assignedTasks as pending_tasks' => fn($q) => $q->whereIn('status', ['todo', 'in_progress']),
                    'assignedTasks as done_tasks'    => fn($q) => $q->where('status', 'done'),
                ])
                ->get()
        );
    }

    public function members()
    {
        return response()->json(
            User::where('role', 'member')->select('id', 'name', 'email')->get()
        );
    }
}
