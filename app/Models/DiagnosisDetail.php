<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiagnosisDetail extends Model
{
    use HasFactory;

    public const ANSWER_YES = 'yes';

    public const ANSWER_NO = 'no';

    public const ANSWER_UNKNOWN = 'unknown';

    protected $fillable = [
        'diagnosis_id',
        'symptom_id',
        'answer',
    ];

    public function diagnosis(): BelongsTo
    {
        return $this->belongsTo(Diagnosis::class);
    }

    public function symptom(): BelongsTo
    {
        return $this->belongsTo(Symptom::class);
    }
}
