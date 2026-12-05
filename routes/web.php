<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Admin\CreatorController as AdminCreatorController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GenreController as AdminGenreController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\TitleController as AdminTitleController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BacklogController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShelfController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

// Public discovery & catalog routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalog/suggest', [CatalogController::class, 'suggest'])->name('catalog.suggest');
Route::get('/catalog/{title:slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/genres/{genre:slug}', [CatalogController::class, 'genre'])->name('genres.show');
Route::get('/creators/{creator:slug}', [CatalogController::class, 'creator'])->name('creators.show');
Route::get('/c/{collection:slug}', [CollectionController::class, 'publicShow'])->name('collections.public');
Route::get('/reviews', [JournalController::class, 'publicReviews'])->name('reviews.public');
Route::get('/u/{user:username}', [UserProfileController::class, 'show'])->name('users.show');

// Guest authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'store'])->middleware('throttle:6,1')->name('password.store');
});

// Authenticated user routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Personal Library & Progress
    Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
    Route::post('/library', [LibraryController::class, 'store'])->name('library.store');
    Route::patch('/library/{libraryEntry}', [LibraryController::class, 'update'])->name('library.update');
    Route::delete('/library/{libraryEntry}', [LibraryController::class, 'destroy'])->name('library.destroy');
    Route::post('/library/{libraryEntry}/favorite', [LibraryController::class, 'toggleFavorite'])->name('library.favorite');
    Route::post('/library/{libraryEntry}/progress', [LibraryController::class, 'updateProgress'])->name('library.progress');
    Route::get('/progress-history', [LibraryController::class, 'history'])->name('progress.history');

    // Backlog
    Route::get('/backlog', [BacklogController::class, 'index'])->name('backlog.index');
    Route::post('/backlog/{libraryEntry}/start', [BacklogController::class, 'start'])->name('backlog.start');
    Route::get('/backlog/surprise', [BacklogController::class, 'surprise'])->name('backlog.surprise');

    // Collections
    Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');
    Route::get('/collections/create', [CollectionController::class, 'create'])->name('collections.create');
    Route::post('/collections', [CollectionController::class, 'store'])->name('collections.store');
    Route::get('/collections/{collection}', [CollectionController::class, 'show'])->name('collections.show');
    Route::get('/collections/{collection}/edit', [CollectionController::class, 'edit'])->name('collections.edit');
    Route::put('/collections/{collection}', [CollectionController::class, 'update'])->name('collections.update');
    Route::delete('/collections/{collection}', [CollectionController::class, 'destroy'])->name('collections.destroy');
    Route::post('/collections/{collection}/titles', [CollectionController::class, 'addTitle'])->name('collections.titles.add');
    Route::delete('/collections/{collection}/titles/{title}', [CollectionController::class, 'removeTitle'])->name('collections.titles.remove');
    Route::post('/collections/{collection}/reorder', [CollectionController::class, 'reorder'])->name('collections.reorder');

    // Journal & Reviews
    Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
    Route::get('/journal/create', [JournalController::class, 'create'])->name('journal.create');
    Route::post('/journal', [JournalController::class, 'store'])->name('journal.store');
    Route::get('/journal/{journalEntry}/edit', [JournalController::class, 'edit'])->name('journal.edit');
    Route::put('/journal/{journalEntry}', [JournalController::class, 'update'])->name('journal.update');
    Route::delete('/journal/{journalEntry}', [JournalController::class, 'destroy'])->name('journal.destroy');

    // Physical Manga Shelf
    Route::get('/shelf', [ShelfController::class, 'index'])->name('shelf.index');
    Route::post('/shelf', [ShelfController::class, 'store'])->name('shelf.store');
    Route::put('/shelf/{physicalVolume}', [ShelfController::class, 'update'])->name('shelf.update');
    Route::delete('/shelf/{physicalVolume}', [ShelfController::class, 'destroy'])->name('shelf.destroy');

    // Stats & Yearbook
    Route::get('/stats', [StatsController::class, 'index'])->name('stats.index');
    Route::get('/yearbook', [StatsController::class, 'currentYearbook'])->name('yearbook.current');
    Route::get('/yearbook/{year}', [StatsController::class, 'yearbook'])->whereNumber('year')->name('yearbook.show');

    // Notifications & Activity
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::get('/activity', [NotificationController::class, 'activity'])->name('activity.index');

    // Reports
    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');

    // Following
    Route::post('/u/{user:username}/follow', [FollowController::class, 'store'])->name('users.follow');
    Route::delete('/u/{user:username}/follow', [FollowController::class, 'destroy'])->name('users.unfollow');

    // Account, Profile & Settings
    Route::get('/profile', [AccountController::class, 'profile'])->name('profile.show');
    Route::get('/settings', [AccountController::class, 'settings'])->name('settings.edit');
    Route::put('/settings/profile', [AccountController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings/password', [AccountController::class, 'updatePassword'])->name('settings.password.update');
    Route::put('/settings/notifications', [AccountController::class, 'updateNotifications'])->name('settings.notifications.update');
});

// Admin Panel
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
    Route::post('/users/{user}/suspend', [AdminUserController::class, 'toggleSuspend'])->name('users.suspend');
    Route::post('/users/{user}/password-reset', [AdminUserController::class, 'createPasswordResetLink'])->name('users.password-reset');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    Route::get('/titles', [AdminTitleController::class, 'index'])->name('titles.index');
    Route::get('/titles/create', [AdminTitleController::class, 'create'])->name('titles.create');
    Route::post('/titles', [AdminTitleController::class, 'store'])->name('titles.store');
    Route::get('/titles/{title}/edit', [AdminTitleController::class, 'edit'])->name('titles.edit');
    Route::put('/titles/{title}', [AdminTitleController::class, 'update'])->name('titles.update');
    Route::delete('/titles/{title}', [AdminTitleController::class, 'destroy'])->name('titles.destroy');
    Route::post('/titles/{title}/restore', [AdminTitleController::class, 'restore'])->withTrashed()->name('titles.restore');
    Route::post('/titles/{title}/relations', [AdminTitleController::class, 'storeRelation'])->name('titles.relations.store');
    Route::delete('/titles/{title}/relations/{titleRelation}', [AdminTitleController::class, 'destroyRelation'])->name('titles.relations.destroy');

    Route::get('/genres', [AdminGenreController::class, 'index'])->name('genres.index');
    Route::post('/genres', [AdminGenreController::class, 'store'])->name('genres.store');
    Route::put('/genres/{genre}', [AdminGenreController::class, 'update'])->name('genres.update');
    Route::delete('/genres/{genre}', [AdminGenreController::class, 'destroy'])->name('genres.destroy');

    Route::get('/creators', [AdminCreatorController::class, 'index'])->name('creators.index');
    Route::post('/creators', [AdminCreatorController::class, 'store'])->name('creators.store');
    Route::put('/creators/{creator}', [AdminCreatorController::class, 'update'])->name('creators.update');
    Route::delete('/creators/{creator}', [AdminCreatorController::class, 'destroy'])->name('creators.destroy');

    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::patch('/reports/{report}', [AdminReportController::class, 'resolve'])->name('reports.resolve');

    Route::get('/activity', [AdminActivityController::class, 'index'])->name('activity.index');

    Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
    Route::post('/announcements', [AdminSettingController::class, 'broadcastAnnouncement'])->name('announcements.store');
});
