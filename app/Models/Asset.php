<?php

namespace App\Models;

use App\Observers\AssetObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ObservedBy([AssetObserver::class])]
class Asset extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'record_type',
        'item_name',
        'quantity',
        'unit_price',
        'total_value',
        'recorded_date',
        'budget_source',
        'usage_purpose',
        'recipient_unit',
        'giver_id',
        'receiver_id',
        'created_by',
        'data_status',
        'handover_status',
        'verification_notes',
        'verified_by',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'total_value' => 'decimal:2',
            'recorded_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Asset $asset) {
            $asset->total_value = $asset->quantity * $asset->unit_price;
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('data_status', 'disetujui_publik');
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'giver_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function media(): HasMany
    {
        return $this->hasMany(AssetMedia::class);
    }

    public function handover(): HasOne
    {
        return $this->hasOne(Handover::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class)->latest('created_at');
    }
}