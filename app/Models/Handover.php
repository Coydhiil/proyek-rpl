<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Handover extends Model
{
    protected $fillable = [
        'asset_id',
        'giver_confirmed_at',
        'giver_notes',
        'receiver_confirmed_at',
        'item_condition',
        'receiver_notes',
        'bast_number',
        'bast_generated_at',
    ];

    protected function casts(): array
    {
        return [
            'giver_confirmed_at' => 'datetime',
            'receiver_confirmed_at' => 'datetime',
            'bast_generated_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}