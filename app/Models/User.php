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
        $firstAdminId = static::query()
            ->where('role', UserRole::Admin->value)
            ->orderBy('id')
            ->value('id');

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
            if ($this->avatar_path && Storage::disk('public')->exists($this->avatar_path)) {
                return asset('storage/' . ltrim($this->avatar_path, '/'));
            }

            $initials = collect(preg_split('/\s+/', trim($this->name ?: $this->username)))
                ->filter()
                ->take(2)
                ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');

            $initials = $initials ?: 'Y';
            $hue = abs(crc32($this->username ?: $this->name ?: 'yomika')) % 360;
            $hue2 = ($hue + 48) % 360;

            $svg = sprintf(
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0%%" stop-color="hsl(%d,72%%,55%%)"/><stop offset="100%%" stop-color="hsl(%d,74%%,42%%)"/></linearGradient></defs><rect width="128" height="128" rx="64" fill="url(#g)"/><text x="50%%" y="54%%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="system-ui,-apple-system,sans-serif" font-size="48" font-weight="700">%s</text></svg>',
                $hue,
                $hue2,
                htmlspecialchars($initials, ENT_XML1 | ENT_QUOTES, 'UTF-8')
            );

            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        });
    }
}
