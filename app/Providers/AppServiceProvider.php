<?php

namespace App\Providers;

use App\Enums\LibraryStatus;
use App\Models\LibraryEntry;
use App\Models\Setting;
use App\Models\Title;
use App\Support\Wallpaper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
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
        View::composer('layouts.guest', function ($view): void {
            $view->with('authCovers', $this->authCovers());
        });

        View::composer(['layouts.app', 'layouts.guest', 'errors.*'], function ($view): void {
            $siteName = 'YOMIKA';
            $announcement = null;
            $registrationOpen = true;
            $wallpaperUrl = null;
            $wallpapers = [];

            try {
                $settings = Setting::allKeyed();
                $siteName = ($settings['site_name'] ?? 'YOMIKA') ?: 'YOMIKA';
                $announcement = $settings['announcement_banner'] ?? null;
                $registrationOpen = (bool) ((int) ($settings['registration_open'] ?? '1'));
                $wallpapers = Wallpaper::all();
                $wallpaperUrl = Wallpaper::currentUrl();
            } catch (\Throwable) {
                // Allow rendering error views even if database is unavailable.
            }

            $continueEntry = null;
            $unreadNotifications = collect();
            $unreadCount = 0;

            try {
                $user = Auth::user();
                if ($user) {
                    $continueEntry = LibraryEntry::query()
                        ->forUser($user)
                        ->whereIn('status', [LibraryStatus::Watching->value, LibraryStatus::Reading->value])
                        ->with('title')
                        ->orderByDesc('last_progress_at')
                        ->orderByDesc('updated_at')
                        ->first();

                    $unreadNotifications = $user->unreadNotifications()->latest()->limit(10)->get();
                    $unreadCount = $unreadNotifications->count() >= 10
                        ? $user->unreadNotifications()->count()
                        : $unreadNotifications->count();
                    $unreadNotifications = $unreadNotifications->take(6);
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

    /**
     * Covers for the sign-in artwork wall: random catalog art with a real file, minus genres
     * whose covers do not belong on a front door. Empty when there are too few to fill the wall.
     *
     * @return Collection<int, string>
     */
    private function authCovers(): Collection
    {
        $covers = Title::query()
            ->whereNotNull('cover_path')
            ->whereDoesntHave('genres', fn ($query) => $query->whereIn('slug', ['ecchi', 'horror']))
            ->inRandomOrder()
            ->limit(40)
            ->pluck('cover_path')
            ->filter(fn (string $path) => Storage::disk('public')->exists($path))
            ->take(20)
            ->map(fn (string $path) => asset('storage/'.$path))
            ->values();

        return $covers->count() >= 15 ? $covers : collect();
    }
}
