<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    use HasFactory;

    public const TYPE_DATE = 'date';

    public const TYPE_KILOMETER = 'kilometer';

    public const TYPE_BOTH = 'both';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_UPCOMING = 'upcoming';

    public const STATUS_DUE = 'due';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = [
        'motorcycle_id',
        'oil_change_id',
        'service_record_id',
        'title',
        'reminder_type',
        'target_km',
        'target_date',
        'lead_km',
        'lead_days',
        'status',
        'last_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'target_km' => 'integer',
            'target_date' => 'date',
            'lead_km' => 'integer',
            'lead_days' => 'integer',
            'last_notified_at' => 'datetime',
        ];
    }

    public function motorcycle(): BelongsTo
    {
        return $this->belongsTo(Motorcycle::class);
    }

    public function oilChange(): BelongsTo
    {
        return $this->belongsTo(OilChange::class);
    }

    public function serviceRecord(): BelongsTo
    {
        return $this->belongsTo(ServiceRecord::class);
    }
}
