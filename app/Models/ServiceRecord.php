<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRecord extends Model
{
    use HasFactory;

    public const STATUS_PLANNED = 'planned';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const VERIFICATION_UNVERIFIED = 'unverified';

    public const VERIFICATION_MECHANIC_CONFIRMED = 'mechanic_confirmed';

    protected $fillable = [
        'motorcycle_id',
        'diagnosis_id',
        'damage_id',
        'service_type',
        'component_name',
        'description',
        'service_date',
        'odometer_km',
        'cost',
        'status',
        'verification_status',
        'proof_photo_path',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'odometer_km' => 'integer',
            'cost' => 'decimal:2',
        ];
    }

    public function motorcycle(): BelongsTo
    {
        return $this->belongsTo(Motorcycle::class);
    }

    public function diagnosis(): BelongsTo
    {
        return $this->belongsTo(Diagnosis::class);
    }

    public function damage(): BelongsTo
    {
        return $this->belongsTo(Damage::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }
}
