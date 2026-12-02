<?php

namespace App\Modules\Hr\Models;

use Database\Factories\AttendanceWorkLocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property float $latitude
 * @property float $longitude
 * @property int $radius_meters
 */
class AttendanceWorkLocation extends Model
{
    /** @use HasFactory<AttendanceWorkLocationFactory> */
    use HasFactory;

    protected $fillable = ['name', 'latitude', 'longitude', 'radius_meters'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meters' => 'integer',
        ];
    }

    protected static function newFactory(): AttendanceWorkLocationFactory
    {
        return AttendanceWorkLocationFactory::new();
    }
}
