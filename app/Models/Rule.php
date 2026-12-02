<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rule extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_REVIEW = 'review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'damage_id',
        'code',
        'name',
        'logic_operator',
        'priority',
        'approval_status',
        'is_active',
        'expert_reference',
        'approved_at',
        'is_simulation',
    ];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'is_active' => 'boolean',
            'approved_at' => 'datetime',
            'is_simulation' => 'boolean',
        ];
    }

    /**
     * BR-002: Only approved and active rules with an active damage and at least one condition may be used for inference.
     */
    public function scopeInferable(Builder $query): Builder
    {
        return $query
            ->where('approval_status', self::STATUS_APPROVED)
            ->where('is_active', true)
            ->whereHas('damage', fn (Builder $q) => $q->where('is_active', true))
            ->whereHas('ruleDetails');
    }

    public function damage(): BelongsTo
    {
        return $this->belongsTo(Damage::class);
    }

    public function ruleDetails(): HasMany
    {
        return $this->hasMany(RuleDetail::class);
    }

    public function diagnosisResults(): HasMany
    {
        return $this->hasMany(DiagnosisResult::class);
    }
}
