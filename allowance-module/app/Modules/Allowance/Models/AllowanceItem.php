<?php

namespace App\Modules\Allowance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllowanceItem extends Model
{
    protected $table = 'allowance_items';

    protected $fillable = [
        'allowance_period_id', 'employee_id', 'attendance_days',
        'meal_rate', 'transport_rate', 'meal_total', 'transport_total', 'total',
    ];

    protected function casts(): array
    {
        return [
            'meal_rate' => 'decimal:2',
            'transport_rate' => 'decimal:2',
            'meal_total' => 'decimal:2',
            'transport_total' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AllowancePeriod::class, 'allowance_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(config('allowance.employee_model'));
    }
}
