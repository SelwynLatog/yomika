<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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

    public function physicalVolumes(): HasMany
    {
        return $this->hasMany(PhysicalVolume::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function resolvedReports(): HasMany
    {
        return $this->hasMany(Report::class, 'resolved_by');
    }

    public function createdTitles(): HasMany
    {
        return $this->hasMany(Title::class, 'created_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isPrimaryAdmin(): bool
    {
        static $firstAdminId = false;

        if ($firstAdminId === false) {
            $firstAdminId = static::query()
                ->where('role', UserRole::Admin->value)
                ->orderBy('id')
                ->value('id');
        }

        return $firstAdminId !== null && (int) $this->id === (int) $firstAdminId;
    }

    public function wantsNotification(string $key): bool
    {
        $prefs = $this->notification_preferences ?? [];

        return (bool) ($prefs[$key] ?? true);
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(function (): string {
            static $defaultSvg = null;
            static $existsMemo = [];

            if ($this->avatar_path) {
                $rel = ltrim($this->avatar_path, '/');
                if (! array_key_exists($rel, $existsMemo)) {
                    $existsMemo[$rel] = app()->runningUnitTests()
                        ? Storage::disk('public')->exists($rel)
                        : is_file(storage_path('app/public/' . $rel));
                }

                if ($existsMemo[$rel]) {
                    return asset('storage/' . $rel);
                }
            }

            if ($defaultSvg === null) {
                // Classic neutral silhouette default avatar
                $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128">'
                    . '<defs><clipPath id="c"><circle cx="64" cy="64" r="64"/></clipPath></defs>'
                    . '<g clip-path="url(#c)">'
                    . '<rect width="128" height="128" fill="#8b95a5"/>'
                    . '<circle cx="64" cy="46" r="22" fill="#e5e9f0"/>'
                    . '<path d="M20 124c0-25 20-42 44-42s44 17 44 42" fill="#e5e9f0"/>'
                    . '</g>'
                    . '</svg>';

                $defaultSvg = 'data:image/svg+xml;base64,' . base64_encode($svg);
            }

            return $defaultSvg;
        });
    }
}
