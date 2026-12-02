<?php

namespace App\Modules\Hr\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property float $latitude
 * @property float $longitude
 * @property int $radius_meters
 * @property int $late_tolerance_minutes
 */
class AttendanceSetting extends Model
{
    protected $fillable = ['latitude', 'longitude', 'radius_meters', 'late_tolerance_minutes'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meters' => 'integer',
            'late_tolerance_minutes' => 'integer',
        ];
    }
}
