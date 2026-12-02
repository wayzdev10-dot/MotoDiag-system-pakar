<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OdometerLog extends Model
{
    use HasFactory;

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_PHOTO_CONFIRMED = 'photo_confirmed';

    protected $fillable = [
        'motorcycle_id',
        'reading_km',
        'recorded_at',
        'photo_path',
        'input_source',
        'is_correction',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'reading_km' => 'integer',
            'recorded_at' => 'datetime',
            'is_correction' => 'boolean',
        ];
    }

    public function motorcycle(): BelongsTo
    {
        return $this->belongsTo(Motorcycle::class);
    }

    public function oilChanges(): HasMany
    {
        return $this->hasMany(OilChange::class);
    }
}
