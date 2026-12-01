<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $fillable = [
        'user_id',
        'car_id',
        'driver_id',
        'start_time',
        'end_time',
        'purpose',
        'status',
        'rejection_reason',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public const ACTIVE_STATUSES = ['pending', 'approved'];

    /**
     * Брони, которые занимают автомобиль/водителя (ожидают подтверждения или подтверждены).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /**
     * Брони, пересекающиеся с полуинтервалом [$startTime, $endTime).
     * Брони "встык" (окончание одной = началу другой) пересечением не считаются.
     */
    public function scopeOverlapping(Builder $query, $startTime, $endTime): Builder
    {
        return $query->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);
    }
}
