<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\YomikaNotification;
use App\Services\ActivityLogger;
use App\Support\Wallpaper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = [
            'site_name' => Setting::getValue('site_name', 'YOMIKA'),
            'registration_open' => (bool) ((int) Setting::getValue('registration_open', '1')),
            'items_per_page' => (int) Setting::getValue('items_per_page', '24'),
            'announcement_banner' => Setting::getValue('announcement_banner'),
            'background_image' => Setting::getValue('background_image'),
        ];

        $wallpapers = Wallpaper::all();

        return view('admin.settings.index', compact('settings', 'wallpapers'));
    }

    public function update(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:80'],
            'registration_open' => ['nullable', 'boolean'],
            'items_per_page' => ['required', 'integer', 'min:12', 'max:60'],
            'announcement_banner' => ['nullable', 'string', 'max:500'],
            'background_image' => ['nullable', 'string', 'max:255'],
        ]);

        $bg = $validated['background_image'] ?? null;
        if ($bg !== null && $bg !== '') {
            $available = collect(Wallpaper::all())->pluck('filename')->all();
            if (! in_array($bg, $available, true)) {
                return back()->withErrors(['background_image' => 'Selected wallpaper file was not found in public/images/bg.']);
            }
        } else {
            $bg = null;
        }

        Setting::setValue('site_name', trim($validated['site_name']));
        Setting::setValue('registration_open', $request->boolean('registration_open'));
        Setting::setValue('items_per_page', (int) $validated['items_per_page']);
        Setting::setValue('announcement_banner', $validated['announcement_banner'] ?: null);
        Setting::setValue('background_image', $bg);

        $activityLogger->log($request->user(), 'admin_settings_updated', 'Updated system settings.');

        return back()->with('toast', ['type' => 'success', 'message' => 'System settings saved.']);
    }

    public function broadcastAnnouncement(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:500'],
            'pin_banner' => ['nullable', 'boolean'],
        ]);

        $title = trim($validated['title']);
        $message = trim($validated['message']);

        if ($request->boolean('pin_banner')) {
            Setting::setValue('announcement_banner', $message);
        }

        $recipients = User::query()
            ->where('is_suspended', false)
            ->get()
            ->filter(fn (User $u) => $u->wantsNotification('announcements'));

        Notification::send($recipients, new YomikaNotification(
            title: $title,
            message: $message,
            category: 'announcements',
            actionUrl: route('notifications.index'),
        ));

        $activityLogger->log(
            $request->user(),
            'admin_announcement_broadcast',
            "Broadcast announcement \"{$title}\" to {$recipients->count()} user(s)."
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Announcement sent to {$recipients->count()} user(s).",
        ]);
    }
}
