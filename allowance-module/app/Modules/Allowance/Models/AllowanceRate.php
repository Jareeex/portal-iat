<?php

namespace App\Modules\Allowance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllowanceRate extends Model
{
    protected $table = 'allowance_rates';

    protected $fillable = ['employee_id', 'meal_rate', 'transport_rate', 'effective_from', 'notes'];

    protected function casts(): array
    {
        return [
            'employee_id' => 'integer',
            'meal_rate' => 'decimal:2',
            'transport_rate' => 'decimal:2',
            'effective_from' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(config('allowance.employee_model'));
    }
}
