<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $query = ActivityLog::query()->with(['user', 'subject']);

        if ($action = trim((string) $request->input('action', ''))) {
            $query->where('action', 'like', "%{$action}%");
        }

        if ($q = trim((string) $request->input('q', ''))) {
            $query->where('description', 'like', "%{$q}%");
        }

        $logs = $query->latest('created_at')->paginate(30)->withQueryString();

        return view('admin.activity.index', compact('logs'));
    }
}
