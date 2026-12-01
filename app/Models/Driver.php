<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Driver extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'license_number',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    public function car(): HasOne
    {
        return $this->hasOne(Car::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Водители, которые доступны и не заняты активными бронями в указанный период.
     */
    public function scopeAvailableForPeriod(Builder $query, $startTime, $endTime): Builder
    {
        return $query
            ->where('is_available', true)
            ->whereDoesntHave('bookings', fn (Builder $q) => $q->active()->overlapping($startTime, $endTime));
    }

    public function isAvailableForPeriod($startTime, $endTime): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->availableForPeriod($startTime, $endTime)
            ->exists();
    }
}
