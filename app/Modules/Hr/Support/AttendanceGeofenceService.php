<?php

namespace App\Modules\Hr\Support;

use App\Models\User;
use App\Modules\Hr\Models\AttendanceWorkLocation;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AttendanceGeofenceService
{
    /**
     * @return array{
     *     latitude: float,
     *     longitude: float,
     *     distance_meters: int,
     *     location_label: string|null,
     *     is_offsite: bool,
     *     reason: string|null,
     *     reason_details: string|null
     * }
     */
    public function evaluate(
        User $user,
        float $latitude,
        float $longitude,
        ?string $reason,
        ?string $reasonDetails,
    ): array {
        $workLocations = AttendanceWorkLocation::query()->get();
        if ($workLocations->isEmpty()) {
            throw new RuntimeException('At least one attendance work location must be configured.');
        }

        $nearestDistance = INF;
        $matchedLocation = null;
        foreach ($workLocations as $workLocation) {
            $distance = $this->distanceMeters(
                $latitude,
                $longitude,
                $workLocation->latitude,
                $workLocation->longitude,
            );

            if ($distance < $nearestDistance) {
                $nearestDistance = $distance;
            }

            if ($distance <= $workLocation->radius_meters
                && ($matchedLocation === null || $distance < $matchedLocation['distance'])) {
                $matchedLocation = [
                    'name' => $workLocation->name,
                    'distance' => $distance,
                ];
            }
        }

        $isOffsite = $matchedLocation === null;
        $distanceMeters = $matchedLocation['distance'] ?? $nearestDistance;

        if ($isOffsite && ! $user->on_leave_enabled) {
            throw ValidationException::withMessages([
                'latitude' => 'Lokasi di luar radius seluruh lokasi kerja dan akses On Leave belum diaktifkan.',
            ]);
        }

        if ($isOffsite && $reason === null) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan wajib diisi saat absensi di luar radius lokasi kerja.',
            ]);
        }

        if ($isOffsite && $reason === 'other' && trim($reasonDetails ?? '') === '') {
            throw ValidationException::withMessages([
                'reason_details' => 'Keterangan wajib diisi untuk alasan Lainnya.',
            ]);
        }

        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'distance_meters' => (int) ceil($distanceMeters),
            'location_label' => $matchedLocation['name'] ?? null,
            'is_offsite' => $isOffsite,
            'reason' => $isOffsite ? $reason : null,
            'reason_details' => $isOffsite ? $reasonDetails : null,
        ];
    }

    private function distanceMeters(
        float $latitude,
        float $longitude,
        float $officeLatitude,
        float $officeLongitude,
    ): float {
        $latitudeDelta = deg2rad($officeLatitude - $latitude);
        $longitudeDelta = deg2rad($officeLongitude - $longitude);
        $haversine = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitude))
            * cos(deg2rad($officeLatitude))
            * sin($longitudeDelta / 2) ** 2;

        return 6_371_000 * 2 * asin(min(1, sqrt($haversine)));
    }
}
