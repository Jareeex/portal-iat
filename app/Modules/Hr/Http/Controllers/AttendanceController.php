<?php

namespace App\Modules\Hr\Http\Controllers;

use App\Models\User;
use App\Modules\Hr\Http\Requests\StoreAttendancePhotoRequest;
use App\Modules\Hr\Http\Requests\StoreManualAttendanceRequest;
use App\Modules\Hr\Http\Requests\UpdateAttendanceRequest;
use App\Modules\Hr\Http\Requests\UpdateAttendanceSettingsRequest;
use App\Modules\Hr\Models\Attendance;
use App\Modules\Hr\Models\AttendanceSetting;
use App\Modules\Hr\Models\AttendanceWorkLocation;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Support\AttendanceGeofenceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceGeofenceService $geofence) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $canManage = Gate::allows('hr.manage');
        $employee = Employee::forUser($user);
        $timezone = (string) config('hr.attendance.timezone');
        $today = now($timezone)->toDateString();
        $date = $filters['date'] ?? $today;
        $settings = AttendanceSetting::query()->findOrFail(1);
        $workLocations = AttendanceWorkLocation::query()->orderBy('id')->get();
        $primaryWorkLocation = $workLocations->first();
        if (! $primaryWorkLocation instanceof AttendanceWorkLocation) {
            throw new RuntimeException('At least one attendance work location must be configured.');
        }

        $records = Attendance::query()
            ->with(['employee.user.department'])
            ->whereDate('attendance_date', $date)
            ->when(! $canManage, fn (Builder $query) => $query->where('employee_id', $employee->id))
            ->when($canManage && isset($filters['q']), function (Builder $query) use ($filters): void {
                $term = $filters['q'];
                $query->whereHas('employee', function (Builder $employeeQuery) use ($term): void {
                    $employeeQuery
                        ->where('name', 'like', "%{$term}%")
                        ->orWhere('employee_number', 'like', "%{$term}%")
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$term}%"));
                });
            })
            ->orderBy('clock_in_at')
            ->paginate(config('hr.per_page'))
            ->withQueryString();

        $todayRecord = Attendance::query()
            ->with(['employee.user.department'])
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->first();

        return response()->json([
            'today' => $todayRecord ? $this->attendanceData($todayRecord, $settings) : null,
            'timezone' => $timezone,
            'geofence' => [
                'latitude' => $primaryWorkLocation->latitude,
                'longitude' => $primaryWorkLocation->longitude,
                'radius_meters' => $primaryWorkLocation->radius_meters,
                'work_locations' => $workLocations->map(
                    fn (AttendanceWorkLocation $workLocation): array => [
                        'id' => $workLocation->id,
                        'name' => $workLocation->name,
                        'latitude' => $workLocation->latitude,
                        'longitude' => $workLocation->longitude,
                        'radius_meters' => $workLocation->radius_meters,
                    ],
                )->values(),
                'late_tolerance_minutes' => $settings->late_tolerance_minutes,
                'offsite_reasons' => config('hr.attendance.offsite_reasons'),
                'on_leave_enabled' => $user->on_leave_enabled,
            ],
            'records' => [
                'data' => $records->getCollection()->map(
                    fn (Attendance $attendance): array => $this->attendanceData($attendance, $settings),
                )->values(),
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'total' => $records->total(),
                'per_page' => $records->perPage(),
            ],
            'users' => $canManage
                ? User::query()
                    ->whereHas('employee')
                    ->with('employee:id,user_id,employee_number')
                    ->orderBy('name')
                    ->get(['id', 'name'])
                    ->map(fn (User $option): array => [
                        'id' => $option->id,
                        'name' => $option->name,
                        'employee_number' => $option->employee?->employee_number,
                    ])
                    ->values()
                : [],
        ]);
    }

    public function report(Request $request): JsonResponse
    {
        $filters = $this->attendanceReportFilters($request);
        $records = $this->attendanceReportRecords($filters);
        $settings = AttendanceSetting::query()->findOrFail(1);

        return response()->json([
            'data' => $records->map(
                fn (Attendance $attendance): array => $this->attendanceData($attendance, $settings),
            )->values(),
        ]);
    }

    public function reportPdf(Request $request): Response
    {
        $filters = $this->attendanceReportFilters($request);
        $records = $this->attendanceReportRecords($filters);
        $timezone = (string) config('hr.attendance.timezone');
        $settings = AttendanceSetting::query()->findOrFail(1);

        return Pdf::loadView('pdf.attendance-report', [
            'employeeGroups' => $records->groupBy('employee_id'),
            'attendanceStatuses' => $records->mapWithKeys(
                fn (Attendance $attendance): array => [
                    $attendance->id => $this->attendanceStatuses($attendance, $settings),
                ],
            ),
            'from' => $filters['from'],
            'to' => $filters['to'],
            'name' => $filters['name'] ?? null,
            'timezone' => $timezone,
            'offsiteReasons' => config('hr.attendance.offsite_reasons'),
            'generatedAt' => now($timezone),
        ])
            ->setPaper('a4', 'landscape')
            ->download("attendance-report-{$filters['from']}-{$filters['to']}.pdf");
    }

    public function storeManual(StoreManualAttendanceRequest $request): JsonResponse
    {
        $data = $request->validated();
        $selectedUser = User::query()->findOrFail($data['user_id']);
        $employee = Employee::forUser($selectedUser);
        $date = $data['attendance_date'];
        $timezone = (string) config('hr.attendance.timezone');
        $clockIn = Carbon::parse("{$date} {$data['clock_in_time']}", $timezone)->utc();
        $clockOut = isset($data['clock_out_time']) && $data['clock_out_time'] !== ''
            ? Carbon::parse("{$date} {$data['clock_out_time']}", $timezone)->utc()
            : null;
        $editorId = $request->user()->getAuthIdentifier();

        $attendance = DB::transaction(function () use (
            $employee,
            $date,
            $clockIn,
            $clockOut,
            $editorId,
        ): Attendance {
            Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

            if (Attendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $date)
                ->exists()) {
                throw ValidationException::withMessages([
                    'attendance_date' => 'Karyawan sudah memiliki absensi pada tanggal tersebut.',
                ]);
            }

            return Attendance::query()->create([
                'employee_id' => $employee->id,
                'attendance_date' => $date,
                'clock_in_at' => $clockIn,
                'clock_in_photo_path' => null,
                'clock_in_is_offsite' => false,
                'clock_out_at' => $clockOut,
                'clock_out_is_offsite' => false,
                'edited_by' => $editorId,
            ])->load(['employee.user.department']);
        });

        return response()->json(['data' => $this->attendanceData($attendance)], 201);
    }

    public function updateSettings(UpdateAttendanceSettingsRequest $request): JsonResponse
    {
        $settings = AttendanceSetting::query()->findOrFail(1);
        $settings->update($request->validated());

        return response()->json([
            'data' => [
                'late_tolerance_minutes' => $settings->late_tolerance_minutes,
            ],
        ]);
    }

    public function clockIn(StoreAttendancePhotoRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $employee = Employee::forUser($user);
        $localNow = now((string) config('hr.attendance.timezone'));
        $photo = $request->file('photo');
        if (! $photo instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'photo' => 'Foto clock-in wajib diunggah.',
            ]);
        }
        $data = $request->validated();
        $location = $this->geofence->evaluate(
            $user,
            (float) $data['latitude'],
            (float) $data['longitude'],
            isset($data['reason']) ? (string) $data['reason'] : null,
            isset($data['reason_details']) ? (string) $data['reason_details'] : null,
        );

        $attendance = DB::transaction(function () use ($employee, $localNow, $photo, $location): Attendance {
            Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

            $existing = Attendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $localNow->toDateString())
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'attendance' => 'Clock-in hari ini sudah tercatat.',
                ]);
            }

            $photoPath = $photo->store(
                'hr/attendance',
                config('hr.attendance.disk'),
            );
            if ($photoPath === false) {
                throw new RuntimeException('Foto clock-in gagal disimpan.');
            }

            return Attendance::query()->create([
                'employee_id' => $employee->id,
                'attendance_date' => $localNow->toDateString(),
                'clock_in_at' => $localNow->clone()->utc(),
                'clock_in_photo_path' => $photoPath,
                'clock_in_latitude' => $location['latitude'],
                'clock_in_longitude' => $location['longitude'],
                'clock_in_distance_meters' => $location['distance_meters'],
                'clock_in_location_label' => $location['location_label'],
                'clock_in_is_offsite' => $location['is_offsite'],
                'clock_in_reason' => $location['reason'],
                'clock_in_reason_details' => $location['reason_details'],
            ])->load(['employee.user.department']);
        });

        return response()->json(['data' => $this->attendanceData($attendance)], 201);
    }

    public function clockOut(StoreAttendancePhotoRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $employee = Employee::forUser($user);
        $localNow = now((string) config('hr.attendance.timezone'));
        $photo = $request->file('photo');
        if (! $photo instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'photo' => 'Foto clock-out wajib diunggah.',
            ]);
        }
        $data = $request->validated();
        $location = $this->geofence->evaluate(
            $user,
            (float) $data['latitude'],
            (float) $data['longitude'],
            isset($data['reason']) ? (string) $data['reason'] : null,
            isset($data['reason_details']) ? (string) $data['reason_details'] : null,
        );

        $attendance = DB::transaction(function () use ($employee, $localNow, $photo, $location): Attendance {
            Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

            $attendance = Attendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $localNow->toDateString())
                ->lockForUpdate()
                ->first();

            if (! $attendance) {
                throw ValidationException::withMessages([
                    'attendance' => 'Clock-in harus dilakukan sebelum clock-out.',
                ]);
            }

            if ($attendance->clock_out_at !== null) {
                throw ValidationException::withMessages([
                    'attendance' => 'Clock-out hari ini sudah tercatat.',
                ]);
            }

            $photoPath = $photo->store(
                'hr/attendance',
                config('hr.attendance.disk'),
            );
            if ($photoPath === false) {
                throw new RuntimeException('Foto clock-out gagal disimpan.');
            }

            $attendance->forceFill([
                'clock_out_at' => $localNow->clone()->utc(),
                'clock_out_photo_path' => $photoPath,
                'clock_out_latitude' => $location['latitude'],
                'clock_out_longitude' => $location['longitude'],
                'clock_out_distance_meters' => $location['distance_meters'],
                'clock_out_location_label' => $location['location_label'],
                'clock_out_is_offsite' => $location['is_offsite'],
                'clock_out_reason' => $location['reason'],
                'clock_out_reason_details' => $location['reason_details'],
            ])->save();

            return $attendance->load(['employee.user.department']);
        });

        return response()->json(['data' => $this->attendanceData($attendance)]);
    }

    public function update(UpdateAttendanceRequest $request, Attendance $attendance): JsonResponse
    {
        $data = $request->validated();
        $selectedUser = User::query()->findOrFail($data['user_id']);
        $employee = Employee::forUser($selectedUser);
        $date = $data['attendance_date'];
        $timezone = (string) config('hr.attendance.timezone');
        $clockIn = Carbon::parse("{$date} {$data['clock_in_time']}", $timezone)->utc();
        $clockOut = isset($data['clock_out_time']) && $data['clock_out_time'] !== ''
            ? Carbon::parse("{$date} {$data['clock_out_time']}", $timezone)->utc()
            : null;
        $hasClockInLocationLabel = array_key_exists('clock_in_location_label', $data);
        $hasClockOutLocationLabel = array_key_exists('clock_out_location_label', $data);
        $clockInLocationLabel = $data['clock_in_location_label'] ?? null;
        $clockOutLocationLabel = $data['clock_out_location_label'] ?? null;
        $editorId = $request->user()->getAuthIdentifier();

        $attendance = DB::transaction(function () use (
            $attendance,
            $employee,
            $date,
            $clockIn,
            $clockOut,
            $hasClockInLocationLabel,
            $hasClockOutLocationLabel,
            $clockInLocationLabel,
            $clockOutLocationLabel,
            $editorId,
        ): Attendance {
            $attendance = Attendance::query()->whereKey($attendance->id)->lockForUpdate()->firstOrFail();
            Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

            $duplicate = Attendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $date)
                ->where('id', '<>', $attendance->id)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'attendance_date' => 'Karyawan sudah memiliki absensi pada tanggal tersebut.',
                ]);
            }

            $attendanceData = [
                'employee_id' => $employee->id,
                'attendance_date' => $date,
                'clock_in_at' => $clockIn,
                'clock_out_at' => $clockOut,
                'edited_by' => $editorId,
            ];
            if ($hasClockInLocationLabel) {
                $attendanceData['clock_in_location_label'] = $clockInLocationLabel;
            }
            if ($hasClockOutLocationLabel) {
                $attendanceData['clock_out_location_label'] = $clockOutLocationLabel;
            }

            $attendance->forceFill($attendanceData)->save();

            return $attendance->load(['employee.user.department']);
        });

        return response()->json([
            'data' => $this->attendanceData($attendance),
        ]);
    }

    public function destroy(Request $request, Attendance $attendance): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && Gate::allows('hr.manage'), 403);

        $paths = array_values(array_filter([
            $attendance->clock_in_photo_path,
            $attendance->clock_out_photo_path,
        ], fn (?string $path): bool => $path !== null && $path !== ''));

        if ($paths !== [] && ! Storage::disk(config('hr.attendance.disk'))->delete($paths)) {
            throw new RuntimeException('Foto attendance gagal dihapus.');
        }

        $attendance->delete();

        return response()->json(['message' => 'Data attendance berhasil dihapus.']);
    }

    public function photo(Request $request, Attendance $attendance, string $type): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if (! Gate::allows('hr.manage') && $attendance->employee->user_id !== $user->getKey()) {
            abort(403);
        }

        $path = match ($type) {
            'clock-in' => $attendance->clock_in_photo_path,
            'clock-out' => $attendance->clock_out_photo_path,
            default => null,
        };
        abort_if($path === null || ! Storage::disk(config('hr.attendance.disk'))->exists($path), 404);

        return Storage::disk(config('hr.attendance.disk'))->response(
            $path,
            headers: ['Cache-Control' => 'private, no-store'],
        );
    }

    /**
     * @return array{
     *     id: int,
     *     attendance_date: string,
     *     clock_in_at: string,
     *     clock_out_at: string|null,
     *     clock_in_location_label: string|null,
     *     clock_out_location_label: string|null,
     *     clock_in_status: string,
     *     clock_out_status: string|null,
     *     clock_in_photo_available: bool,
     *     clock_out_photo_available: bool,
     *     clock_in_latitude: float|null,
     *     clock_in_longitude: float|null,
     *     clock_in_distance_meters: int|null,
     *     clock_in_is_offsite: bool,
     *     clock_in_reason: string|null,
     *     clock_in_reason_details: string|null,
     *     clock_out_latitude: float|null,
     *     clock_out_longitude: float|null,
     *     clock_out_distance_meters: int|null,
     *     clock_out_is_offsite: bool,
     *     clock_out_reason: string|null,
     *     clock_out_reason_details: string|null,
     *     employee: array{id: int, user_id: int|null, name: string, employee_number: string|null, department: string|null}
     * }
     */
    private function attendanceData(
        Attendance $attendance,
        ?AttendanceSetting $settings = null,
    ): array {
        $settings ??= AttendanceSetting::query()->findOrFail(1);
        $statuses = $this->attendanceStatuses($attendance, $settings);
        $employee = $attendance->employee;

        return [
            'id' => $attendance->id,
            'attendance_date' => $attendance->attendance_date->toDateString(),
            'clock_in_at' => $attendance->clock_in_at->toIso8601String(),
            'clock_out_at' => $attendance->clock_out_at?->toIso8601String(),
            'clock_in_location_label' => $attendance->clock_in_location_label,
            'clock_out_location_label' => $attendance->clock_out_location_label,
            ...$statuses,
            'clock_in_photo_available' => $attendance->clock_in_photo_path !== null
                && $attendance->clock_in_photo_path !== '',
            'clock_out_photo_available' => $attendance->clock_out_photo_path !== null,
            'clock_in_latitude' => $attendance->clock_in_latitude,
            'clock_in_longitude' => $attendance->clock_in_longitude,
            'clock_in_distance_meters' => $attendance->clock_in_distance_meters,
            'clock_in_is_offsite' => $attendance->clock_in_is_offsite,
            'clock_in_reason' => $attendance->clock_in_reason,
            'clock_in_reason_details' => $attendance->clock_in_reason_details,
            'clock_out_latitude' => $attendance->clock_out_latitude,
            'clock_out_longitude' => $attendance->clock_out_longitude,
            'clock_out_distance_meters' => $attendance->clock_out_distance_meters,
            'clock_out_is_offsite' => $attendance->clock_out_is_offsite,
            'clock_out_reason' => $attendance->clock_out_reason,
            'clock_out_reason_details' => $attendance->clock_out_reason_details,
            'employee' => [
                'id' => $employee->id,
                'user_id' => $employee->user_id,
                'name' => $employee->user_id === null
                    ? ($employee->name ?? 'Employee')
                    : $employee->user->name,
                'employee_number' => $employee->employee_number,
                'department' => $employee->user_id === null
                    ? null
                    : $employee->user->department?->name,
            ],
        ];
    }

    /**
     * @return array{clock_in_status: string, clock_out_status: string|null}
     */
    private function attendanceStatuses(Attendance $attendance, AttendanceSetting $settings): array
    {
        $timezone = (string) config('hr.attendance.timezone');
        $date = $attendance->attendance_date->toDateString();
        $clockInDeadline = Carbon::parse("{$date} 08:00", $timezone)
            ->addMinutes($settings->late_tolerance_minutes);
        $clockIn = $attendance->clock_in_at->copy()->setTimezone($timezone);
        $clockOutStatus = null;

        if ($attendance->clock_out_at !== null) {
            $clockOut = $attendance->clock_out_at->copy()->setTimezone($timezone);
            $workEnd = Carbon::parse("{$date} 17:00", $timezone);
            $overtimeStart = Carbon::parse("{$date} 18:00", $timezone);

            $clockOutStatus = match (true) {
                $clockOut->lessThan($workEnd) => 'Early checkout',
                $clockOut->greaterThan($overtimeStart) => 'Overtime',
                default => 'On time',
            };
        }

        return [
            'clock_in_status' => $clockIn->greaterThan($clockInDeadline) ? 'Late' : 'On time',
            'clock_out_status' => $clockOutStatus,
        ];
    }

    /**
     * @return array{from: string, to: string, name?: string}
     */
    private function attendanceReportFilters(Request $request): array
    {
        $user = $request->user();
        abort_unless($user instanceof User && Gate::allows('hr.manage'), 403);

        $filters = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        if (isset($filters['name'])) {
            $filters['name'] = trim($filters['name']);
        }

        return $filters;
    }

    /**
     * @param  array{from: string, to: string, name?: string}  $filters
     * @return EloquentCollection<int, Attendance>
     */
    private function attendanceReportRecords(array $filters): EloquentCollection
    {
        return Attendance::query()
            ->with(['employee.user.department'])
            ->whereDate('attendance_date', '>=', $filters['from'])
            ->whereDate('attendance_date', '<=', $filters['to'])
            ->when(isset($filters['name']) && $filters['name'] !== '', function (Builder $query) use ($filters): void {
                $name = $filters['name'];
                $query->whereHas('employee', function (Builder $employeeQuery) use ($name): void {
                    $employeeQuery
                        ->where('name', 'like', "%{$name}%")
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery
                            ->where('name', 'like', "%{$name}%"));
                });
            })
            ->orderBy('employee_id')
            ->orderBy('attendance_date')
            ->get();
    }
}
