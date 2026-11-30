<?php

namespace App\Models;

use App\Enums\CreatorKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Creator extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'kind',
    ];

    protected function casts(): array
    {
        return [
            'kind' => CreatorKind::class,
        ];
    }

    public function titles(): BelongsToMany
    {
        return $this->belongsToMany(Title::class);
    }
}
