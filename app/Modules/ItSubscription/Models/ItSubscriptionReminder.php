<?php

namespace App\Modules\ItSubscription\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItSubscriptionReminder extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'subscription_id',
        'end_date',
        'stage',
        'recipients',
        'sent_at',
    ];

    protected $casts = [
        'end_date' => 'date:Y-m-d',
        'sent_at' => 'datetime',
    ];

    /** @return BelongsTo<ItSubscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ItSubscription::class);
    }
}
