<?php

namespace Database\Seeders;

use App\Modules\Hr\Models\AttendanceSetting;
use App\Modules\Hr\Models\AttendanceWorkLocation;
use Illuminate\Database\Seeder;

class AttendanceWorkLocationSeeder extends Seeder
{
    public function run(): void
    {
        if (AttendanceWorkLocation::query()->exists()) {
            return;
        }

        $settings = AttendanceSetting::query()->findOrFail(1);

        AttendanceWorkLocation::query()->create([
            'name' => 'Lokasi Kerja',
            'latitude' => $settings->latitude,
            'longitude' => $settings->longitude,
            'radius_meters' => $settings->radius_meters,
        ]);
    }
}
