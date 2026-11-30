<?php

namespace App\Models;

use App\Enums\RelationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TitleRelation extends Model
{
    protected $fillable = [
        'title_id',
        'related_title_id',
        'relation_type',
    ];

    protected function casts(): array
    {
        return [
            'relation_type' => RelationType::class,
        ];
    }

    public function title(): BelongsTo
    {
        return $this->belongsTo(Title::class, 'title_id');
    }

    public function relatedTitle(): BelongsTo
    {
        return $this->belongsTo(Title::class, 'related_title_id');
    }
}
