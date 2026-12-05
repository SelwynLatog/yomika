<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

trait HasUniqueSlug
{
    /**
     * Slug for the given text that no other row uses (archived rows included), suffixed -2, -3, ... when taken.
     */
    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = mb_substr(Str::slug($source) ?: Str::kebab(class_basename(static::class)), 0, 180);
        $slug = $base;

        for ($suffix = 2; static::slugIsTaken($slug, $ignoreId); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }

    private static function slugIsTaken(string $slug, ?int $ignoreId): bool
    {
        $query = in_array(SoftDeletes::class, class_uses_recursive(static::class), true)
            ? static::withTrashed()
            : static::query();

        return $query->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }
}
