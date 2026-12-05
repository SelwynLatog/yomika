<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Genre extends Model
{
    use HasUniqueSlug;

    protected $fillable = [
        'name',
        'slug',
    ];

    public function titles(): BelongsToMany
    {
        return $this->belongsToMany(Title::class);
    }
}
