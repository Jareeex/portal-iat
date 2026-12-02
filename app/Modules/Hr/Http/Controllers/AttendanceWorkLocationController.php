<?php

namespace App\Modules\Hr\Http\Controllers;

use App\Models\User;
use App\Modules\Hr\Models\Attendance;
use App\Modules\Hr\Models\AttendanceWorkLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceWorkLocationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $this->authorizeMaster($request);
        $workLocation = AttendanceWorkLocation::query()->create($this->validatedData($request));

        return response()->json(['data' => $workLocation], 201);
    }

    public function update(Request $request, AttendanceWorkLocation $workLocation): JsonResponse
    {
        $this->authorizeMaster($request);
        $data = $this->validatedData($request, $workLocation);
        $previousName = $workLocation->name;

        DB::transaction(function () use ($data, $previousName, $workLocation): void {
            $workLocation->update($data);

            if ($previousName !== $data['name']) {
                Attendance::query()
                    ->where('clock_in_location_label', $previousName)
                    ->update(['clock_in_location_label' => $data['name']]);
                Attendance::query()
                    ->where('clock_out_location_label', $previousName)
                    ->update(['clock_out_location_label' => $data['name']]);
            }
        });

        return response()->json(['data' => $workLocation->refresh()]);
    }

    public function destroy(Request $request, AttendanceWorkLocation $workLocation): JsonResponse
    {
        $this->authorizeMaster($request);

        DB::transaction(function () use ($workLocation): void {
            $locations = AttendanceWorkLocation::query()
                ->lockForUpdate()
                ->get(['id']);

            if ($locations->count() <= 1) {
                throw ValidationException::withMessages([
                    'work_location' => 'Minimal satu lokasi kerja harus tetap tersedia.',
                ]);
            }

            AttendanceWorkLocation::query()->whereKey($workLocation->id)->delete();
        });

        return response()->json(['message' => 'Lokasi kerja berhasil dihapus.']);
    }

    private function authorizeMaster(Request $request): void
    {
        abort_unless($request->user() instanceof User && $request->user()->isMaster(), 403);
    }

    /**
     * @return array{name: string, latitude: float, longitude: float, radius_meters: int}
     */
    private function validatedData(
        Request $request,
        ?AttendanceWorkLocation $workLocation = null,
    ): array {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('attendance_work_locations', 'name')->ignore($workLocation?->id),
            ],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        return [
            'name' => $data['name'],
            'latitude' => (float) $data['latitude'],
            'longitude' => (float) $data['longitude'],
            'radius_meters' => (int) $data['radius_meters'],
        ];
    }
}
