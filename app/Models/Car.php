<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Car extends Model
{
    protected $fillable = [
        'make',
        'model',
        'license_plate',
        'year',
        'comfort_category_id',
        'driver_id',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'year' => 'integer',
    ];

    public function comfortCategory(): BelongsTo
    {
        return $this->belongsTo(ComfortCategory::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Автомобили, свободные в указанный период: сам автомобиль помечен доступным,
     * у него есть доступный водитель, и ни автомобиль, ни водитель не заняты
     * активными бронями на этот период.
     */
    public function scopeAvailableForPeriod(Builder $query, $startTime, $endTime): Builder
    {
        return $query
            ->where('is_available', true)
            ->whereDoesntHave('bookings', fn (Builder $q) => $q->active()->overlapping($startTime, $endTime))
            ->whereHas('driver', fn (Builder $q) => $q->availableForPeriod($startTime, $endTime));
    }

    public function isAvailableForPeriod($startTime, $endTime): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->availableForPeriod($startTime, $endTime)
            ->exists();
    }
}
