<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Diagnosis extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_NO_MATCH = 'no_match';

    public const STATUS_REFERRED = 'referred';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'motorcycle_id',
        'user_id',
        'complaint',
        'diagnosis_date',
        'km_at_diagnosis',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'diagnosis_date' => 'datetime',
            'km_at_diagnosis' => 'integer',
        ];
    }

    public function motorcycle(): BelongsTo
    {
        return $this->belongsTo(Motorcycle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(DiagnosisDetail::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(DiagnosisResult::class);
    }

    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_REFERRED => 'Dirujuk ke Mekanik',
            self::STATUS_NO_MATCH => 'Tidak Ada Kecocokan',
            self::STATUS_FAILED => 'Gagal Diproses',
            self::STATUS_SUBMITTED => 'Sedang Diproses',
            self::STATUS_DRAFT => 'Draf',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }
}
