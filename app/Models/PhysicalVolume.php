<?php

namespace App\Models;

use App\Enums\LoanStatus;
use App\Enums\VolumeCondition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhysicalVolume extends Model
{
    protected $fillable = [
        'user_id',
        'title_id',
        'volume_number',
        'edition',
        'purchase_date',
        'price',
        'condition',
        'loan_status',
        'counterparty_name',
        'loan_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'condition' => VolumeCondition::class,
            'loan_status' => LoanStatus::class,
            'purchase_date' => 'date',
            'loan_date' => 'date',
            'price' => 'decimal:2',
            'volume_number' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function title(): BelongsTo
    {
        return $this->belongsTo(Title::class);
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }
}
