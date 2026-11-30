<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        $notification->markAsRead();

        return back()->with('toast', ['type' => 'success', 'message' => 'Notification marked as read.']);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('toast', ['type' => 'success', 'message' => 'All notifications marked as read.']);
    }

    public function activity(Request $request): View
    {
        $logs = ActivityLog::query()
            ->forUser($request->user())
            ->with('subject')
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('notifications.activity', compact('logs'));
    }
}
