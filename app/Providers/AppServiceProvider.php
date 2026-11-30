<?php

namespace App\Providers;

use App\Enums\LibraryStatus;
use App\Models\Collection;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\PhysicalVolume;
use App\Models\Report;
use App\Models\Setting;
use App\Models\Title;
use App\Policies\CollectionPolicy;
use App\Policies\JournalEntryPolicy;
use App\Policies\LibraryEntryPolicy;
use App\Policies\PhysicalVolumePolicy;
use App\Policies\ReportPolicy;
use App\Policies\TitlePolicy;
use App\Support\Wallpaper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(LibraryEntry::class, LibraryEntryPolicy::class);
        Gate::policy(Collection::class, CollectionPolicy::class);
        Gate::policy(JournalEntry::class, JournalEntryPolicy::class);
        Gate::policy(PhysicalVolume::class, PhysicalVolumePolicy::class);
        Gate::policy(Title::class, TitlePolicy::class);
        Gate::policy(Report::class, ReportPolicy::class);

        View::composer(['layouts.*', 'errors.*', 'settings.*'], function ($view): void {
            $siteName = 'YOMIKA';
            $announcement = null;
            $registrationOpen = true;
            $wallpaperUrl = null;
            $wallpapers = [];

            try {
                $siteName = Setting::getValue('site_name', 'YOMIKA') ?: 'YOMIKA';
                $announcement = Setting::getValue('announcement_banner');
                $registrationOpen = (bool) ((int) Setting::getValue('registration_open', '1'));
                $wallpaperUrl = Wallpaper::currentUrl();
                $wallpapers = Wallpaper::all();
            } catch (\Throwable) {
                // Allow rendering error views even if database is unavailable.
            }

            $continueEntry = null;
            $unreadNotifications = collect();
            $unreadCount = 0;

            try {
                $user = Auth::user();
                if ($user && Schema::hasTable('library_entries')) {
                    $continueEntry = LibraryEntry::query()
                        ->forUser($user)
                        ->whereIn('status', [LibraryStatus::Watching->value, LibraryStatus::Reading->value])
                        ->with('title')
                        ->orderByDesc('last_progress_at')
                        ->orderByDesc('updated_at')
                        ->first();
                }
                if ($user && Schema::hasTable('notifications')) {
                    $unreadCount = $user->unreadNotifications()->count();
                    $unreadNotifications = $user->unreadNotifications()->latest()->limit(6)->get();
                }
            } catch (\Throwable) {
                // Safe fallback for error views.
            }

            $view->with([
                'appSiteName' => $siteName,
                'appAnnouncement' => $announcement,
                'appRegistrationOpen' => $registrationOpen,
                'appWallpaperUrl' => $wallpaperUrl,
                'appWallpapers' => $wallpapers,
                'appContinueEntry' => $continueEntry,
                'appUnreadNotifications' => $unreadNotifications,
                'appUnreadCount' => $unreadCount,
            ]);
        });
    }
}
