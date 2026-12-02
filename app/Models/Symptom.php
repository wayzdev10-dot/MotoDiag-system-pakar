<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Symptom extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'question_text',
        'is_active',
        'is_simulation',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_simulation' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function ruleDetails(): HasMany
    {
        return $this->hasMany(RuleDetail::class);
    }

    public function diagnosisDetails(): HasMany
    {
        return $this->hasMany(DiagnosisDetail::class);
    }
}
