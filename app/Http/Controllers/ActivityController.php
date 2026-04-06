<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when(! $request->user()->isManager(), fn($q) => $q->where('user_id', $request->user()->id))
            ->latest()
            ->take(30)
            ->get();

        return response()->json($logs);
    }
}
