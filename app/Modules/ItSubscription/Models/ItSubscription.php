<?php

namespace App\Modules\ItSubscription\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItSubscription extends Model
{
    public const RENEWAL_DAYS = 30;

    protected $fillable = [
        'subscription_type',
        'project_name',
        'vendor',
        'start_date',
        'end_date',
        'cost',
        'currency',
        'notes',
        'reminders_enabled',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'cost' => 'decimal:2',
        'reminders_enabled' => 'boolean',
    ];

    /** @return HasMany<ItSubscriptionRenewal, $this> */
    public function renewals(): HasMany
    {
        return $this->hasMany(ItSubscriptionRenewal::class, 'subscription_id')->latest('id');
    }

    /** @return HasMany<ItSubscriptionReminder, $this> */
    public function reminders(): HasMany
    {
        return $this->hasMany(ItSubscriptionReminder::class, 'subscription_id');
    }

    public function daysLeft(): int
    {
        return (int) Carbon::today()->diffInDays($this->end_date->copy()->startOfDay(), false);
    }

    public static function statusFor(int $daysLeft): string
    {
        return $daysLeft < 0
            ? 'expired'
            : ($daysLeft <= self::RENEWAL_DAYS ? 'renewal' : 'active');
    }

    public static function stageFor(int $daysLeft): ?string
    {
        return match (true) {
            $daysLeft < 0 => 'expired',
            $daysLeft <= 7 => 'd7',
            $daysLeft <= 14 => 'd14',
            $daysLeft <= 30 => 'd30',
            default => null,
        };
    }
}
