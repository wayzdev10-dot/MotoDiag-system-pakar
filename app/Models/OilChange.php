<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OilChange extends Model
{
    use HasFactory;

    protected $fillable = [
        'motorcycle_id',
        'odometer_log_id',
        'brand',
        'product_name',
        'viscosity',
        'volume_ml',
        'price',
        'change_date',
        'odometer_km',
        'next_target_km',
        'next_target_date',
        'oil_photo_path',
        'receipt_path',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'volume_ml' => 'integer',
            'price' => 'decimal:2',
            'change_date' => 'date',
            'odometer_km' => 'integer',
            'next_target_km' => 'integer',
            'next_target_date' => 'date',
        ];
    }

    public function motorcycle(): BelongsTo
    {
        return $this->belongsTo(Motorcycle::class);
    }

    public function odometerLog(): BelongsTo
    {
        return $this->belongsTo(OdometerLog::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    /**
     * Compute real distance traveled since this oil change based on current motorcycle odometer.
     */
    public function distanceUsed(?int $currentOdometerKm = null): int
    {
        $current = $currentOdometerKm ?? ($this->motorcycle?->last_odometer_km ?? $this->odometer_km);

        return max(0, $current - $this->odometer_km);
    }

    /**
     * Compute remaining kilometers until next oil target. Negative means overdue.
     */
    public function remainingKm(?int $currentOdometerKm = null): ?int
    {
        if ($this->next_target_km === null) {
            return null;
        }

        $current = $currentOdometerKm ?? ($this->motorcycle?->last_odometer_km ?? $this->odometer_km);

        return $this->next_target_km - $current;
    }
}
