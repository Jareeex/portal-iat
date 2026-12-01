<?php

namespace App\Modules\ItSubscription\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItSubscriptionRenewal extends Model
{
    protected $fillable = [
        'subscription_id',
        'previous_end_date',
        'new_end_date',
        'cost',
        'note',
        'user_id',
    ];

    protected $casts = [
        'previous_end_date' => 'date:Y-m-d',
        'new_end_date' => 'date:Y-m-d',
        'cost' => 'decimal:2',
    ];

    /** @return BelongsTo<ItSubscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ItSubscription::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
