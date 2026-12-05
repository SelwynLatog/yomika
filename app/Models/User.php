<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'avatar_path',
        'bio',
        'is_suspended',
        'last_login_at',
        'notification_preferences',
    ];

    /** Neutral silhouette shown until a user uploads an avatar. */
    private const DEFAULT_AVATAR = 'data:image/svg+xml,'
        .'%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128"%3E%3Cdefs%3E%3CclipPath id="c"%3E%3Ccircle cx="64" cy="64" r="64"/%3E%3C/clipPath%3E%3C/defs%3E'
        .'%3Cg clip-path="url(%23c)"%3E%3Crect width="128" height="128" fill="%238b95a5"/%3E%3Ccircle cx="64" cy="46" r="22" fill="%23e5e9f0"/%3E'
        .'%3Cpath d="M20 124c0-25 20-42 44-42s44 17 44 42" fill="%23e5e9f0"/%3E%3C/g%3E%3C/svg%3E';

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_suspended' => 'boolean',
            'last_login_at' => 'datetime',
            'notification_preferences' => 'array',
        ];
    }

    public function libraryEntries(): HasMany
    {
        return $this->hasMany(LibraryEntry::class);
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    public function progressLogs(): HasMany
    {
        return $this->hasMany(ProgressLog::class);
    }

    public function collections(): HasMany
    {
        return $this->hasMany(Collection::class);
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function createdTitles(): HasMany
    {
        return $this->hasMany(Title::class, 'created_by');
    }

    /** Members this user follows. */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'followed_id')->withPivot('created_at');
    }

    /** Members who follow this user. */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'followed_id', 'follower_id')->withPivot('created_at');
    }

    public function isFollowing(User $user): bool
    {
        return $this->following()->whereKey($user->id)->exists();
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * The first admin account cannot be demoted, suspended or deleted. Looked up once per request.
     */
    public function isPrimaryAdmin(): bool
    {
        $primaryAdminId = once(fn () => static::query()->where('role', UserRole::Admin->value)->orderBy('id')->value('id'));

        return $primaryAdminId !== null && $this->id === (int) $primaryAdminId;
    }

    public function wantsNotification(string $key): bool
    {
        $prefs = $this->notification_preferences ?? [];

        return (bool) ($prefs[$key] ?? true);
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->avatar_path && Storage::disk('public')->exists($this->avatar_path)) {
                return asset('storage/'.$this->avatar_path);
            }

            return self::DEFAULT_AVATAR;
        });
    }
}
