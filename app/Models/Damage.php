<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Damage extends Model
{
    use HasFactory;

    public const SEVERITY_LOW = 'low';

    public const SEVERITY_MEDIUM = 'medium';

    public const SEVERITY_HIGH = 'high';

    public const SEVERITY_CRITICAL = 'critical';

    protected $fillable = [
        'code',
        'name',
        'system_category',
        'description',
        'causes',
        'recommended_action',
        'severity',
        'safety_warning',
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

    public function rules(): HasMany
    {
        return $this->hasMany(Rule::class);
    }

    public function diagnosisResults(): HasMany
    {
        return $this->hasMany(DiagnosisResult::class);
    }

    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }

    public function isHighSafetyRisk(): bool
    {
        if (in_array($this->severity, [self::SEVERITY_HIGH, self::SEVERITY_CRITICAL], true) && ! empty($this->safety_warning)) {
            return true;
        }

        $category = strtolower((string) $this->system_category);
        foreach (config('motordiag.high_risk_categories', []) as $keyword) {
            if (str_contains($category, strtolower($keyword))) {
                return true;
            }
        }

        return false;
    }
}
