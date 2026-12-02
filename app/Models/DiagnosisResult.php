<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiagnosisResult extends Model
{
    use HasFactory;

    public const STATUS_POSSIBLE = 'possible';

    public const STATUS_REFER_TO_MECHANIC = 'refer_to_mechanic';

    protected $fillable = [
        'diagnosis_id',
        'damage_id',
        'rule_id',
        'result_rank',
        'evidence_summary',
        'result_status',
    ];

    protected function casts(): array
    {
        return [
            'result_rank' => 'integer',
            'evidence_summary' => 'array',
        ];
    }

    public function diagnosis(): BelongsTo
    {
        return $this->belongsTo(Diagnosis::class);
    }

    public function damage(): BelongsTo
    {
        return $this->belongsTo(Damage::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }
}
