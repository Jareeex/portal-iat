<?php

use App\Models\Department;
use App\Models\Page;
use App\Models\User;
use App\Modules\Hr\Models\Attendance;
use App\Modules\Hr\Models\AttendanceWorkLocation;
use App\Services\AccessService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/**
 * @return array{
 *     photo: UploadedFile,
 *     latitude: float,
 *     longitude: float,
 *     reason?: string,
 *     reason_details?: string
 * }
 */
function hrAttendancePayload(
    string $photoName,
    float $latitude = -6.267306,
    float $longitude = 106.896514,
    ?string $reason = null,
    ?string $reasonDetails = null,
): array {
    $payload = [
        'photo' => UploadedFile::fake()->image($photoName),
        'latitude' => $latitude,
        'longitude' => $longitude,
    ];

    if ($reason !== null) {
        $payload['reason'] = $reason;
    }

    if ($reasonDetails !== null) {
        $payload['reason_details'] = $reasonDetails;
    }

    return $payload;
}

test('users clock in and out with a new photo and server-recorded time', function () {
    Storage::fake('local');
    $user = User::factory()->create(['is_active' => true]);
    $this->travelTo(Carbon::parse('2026-11-16 08:15:00', 'Asia/Jakarta'));
    Sanctum::actingAs($user);

    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload('clock-in.jpg'), ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.attendance_date', '2026-11-16')
        ->assertJsonPath('data.clock_in_photo_available', true)
        ->assertJsonPath('data.clock_in_is_offsite', false)
        ->assertJsonPath('data.clock_in_distance_meters', 0)
        ->assertJsonPath('data.clock_out_at', null);

    $attendance = Attendance::query()->firstOrFail();
    expect($attendance->clock_in_at->copy()->setTimezone('Asia/Jakarta')->format('H:i'))
        ->toBe('08:15');
    Storage::disk('local')->assertExists($attendance->clock_in_photo_path);

    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload('duplicate.jpg'), ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('attendance');

    $this->travelTo(Carbon::parse('2026-11-16 17:05:00', 'Asia/Jakarta'));
    $this->post('/api/hr/attendance/clock-out', hrAttendancePayload('clock-out.jpg'), ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.clock_out_photo_available', true)
        ->assertJsonPath('data.clock_out_is_offsite', false);

    $attendance->refresh();
    expect($attendance->clock_out_at?->copy()->setTimezone('Asia/Jakarta')->format('H:i'))
        ->toBe('17:05');
    Storage::disk('local')->assertExists($attendance->clock_out_photo_path);

    $this->getJson('/api/hr/attendance?date=2026-11-16')
        ->assertOk()
        ->assertJsonPath('records.total', 1)
        ->assertJsonPath('records.data.0.id', $attendance->id)
        ->assertJsonPath('geofence.latitude', -6.267306)
        ->assertJsonPath('geofence.longitude', 106.896514)
        ->assertJsonPath('geofence.radius_meters', 300)
        ->assertJsonPath('geofence.late_tolerance_minutes', 15)
        ->assertJsonPath('geofence.on_leave_enabled', false)
        ->assertJsonMissingPath('records.data.0.clock_in_photo_path');

    $this->get("/api/hr/attendance/{$attendance->id}/photo/clock-in")
        ->assertOk()
        ->assertHeader('cache-control', 'no-store, private');
});

test('users cannot clock out before clocking in or access another users photo', function () {
    Storage::fake('local');
    $owner = User::factory()->create(['is_active' => true]);
    $otherUser = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($owner);

    $this->post('/api/hr/attendance/clock-out', hrAttendancePayload('clock-out.jpg'), ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('attendance');

    $this->travelTo(Carbon::parse('2026-11-16 08:15:00', 'Asia/Jakarta'));
    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload('clock-in.jpg'), ['Accept' => 'application/json'])
        ->assertCreated();
    $attendance = Attendance::query()->firstOrFail();

    Sanctum::actingAs($otherUser);
    $this->get("/api/hr/attendance/{$attendance->id}/photo/clock-in")->assertForbidden();
    $this->getJson('/api/hr/attendance?date=2026-11-16')
        ->assertOk()
        ->assertJsonCount(0, 'records.data');
});

test('master and employee page editors can correct attendance times', function () {
    Storage::fake('local');
    $department = Department::create([
        'name' => 'Human Resources',
        'code' => 'HR',
        'has_full_access' => false,
    ]);
    $page = Page::create([
        'department_id' => $department->id,
        'key' => 'hr-employees',
        'name' => 'Employees',
        'route' => '/hr/employees',
        'is_active' => true,
    ]);
    $employee = User::factory()->create(['is_active' => true]);
    $editor = User::factory()->create([
        'department_id' => $department->id,
        'is_active' => true,
    ]);
    app(AccessService::class)->sync($editor, [$page->id], [$page->id]);
    $this->travelTo(Carbon::parse('2026-11-16 08:15:00', 'Asia/Jakarta'));

    Sanctum::actingAs($employee);
    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload('clock-in.jpg'), ['Accept' => 'application/json'])
        ->assertCreated();
    $attendance = Attendance::query()->firstOrFail();

    Sanctum::actingAs($editor);
    $this->getJson('/api/hr/attendance?date=2026-11-16')
        ->assertOk()
        ->assertJsonPath('records.total', 1);
    $this->putJson("/api/hr/attendance/{$attendance->id}", [
        'user_id' => $employee->id,
        'attendance_date' => '2026-11-16',
        'clock_in_time' => '08:30',
        'clock_out_time' => '17:00',
        'clock_in_location_label' => 'Kantor pusat',
        'clock_out_location_label' => 'Kantor cabang',
    ])->assertOk()
        ->assertJsonPath('data.clock_in_at', '2026-11-16T01:30:00+00:00')
        ->assertJsonPath('data.clock_out_at', '2026-11-16T10:00:00+00:00')
        ->assertJsonPath('data.clock_in_location_label', 'Kantor pusat')
        ->assertJsonPath('data.clock_out_location_label', 'Kantor cabang');

    $viewer = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($viewer);
    $this->putJson("/api/hr/attendance/{$attendance->id}", [
        'user_id' => $employee->id,
        'attendance_date' => '2026-11-16',
        'clock_in_time' => '08:30',
        'clock_out_time' => '17:00',
    ])->assertForbidden();

    $master = User::factory()->create([
        'role' => User::ROLE_MASTER,
        'is_active' => true,
    ]);
    Sanctum::actingAs($master);
    $this->putJson("/api/hr/attendance/{$attendance->id}", [
        'user_id' => $employee->id,
        'attendance_date' => '2026-11-16',
        'clock_in_time' => '08:45',
        'clock_out_time' => '17:15',
    ])->assertOk();
});

test('attendance correction rejects a clock-out time before clock-in', function () {
    Storage::fake('local');
    $user = User::factory()->create(['is_active' => true]);
    $master = User::factory()->create([
        'role' => User::ROLE_MASTER,
        'is_active' => true,
    ]);
    $this->travelTo(Carbon::parse('2026-11-16 08:15:00', 'Asia/Jakarta'));
    Sanctum::actingAs($user);
    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload('clock-in.jpg'), ['Accept' => 'application/json'])
        ->assertCreated();
    $attendance = Attendance::query()->firstOrFail();

    Sanctum::actingAs($master);
    $this->putJson("/api/hr/attendance/{$attendance->id}", [
        'user_id' => $user->id,
        'attendance_date' => '2026-11-16',
        'clock_in_time' => '09:00',
        'clock_out_time' => '08:59',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('clock_out_time');
});

test('HR editors can create, edit, and delete manual attendance records', function () {
    Storage::fake('local');
    $department = Department::create([
        'name' => 'Human Resources',
        'code' => 'HR',
        'has_full_access' => false,
    ]);
    $page = Page::create([
        'department_id' => $department->id,
        'key' => 'hr-employees',
        'name' => 'Employees',
        'route' => '/hr/employees',
        'is_active' => true,
    ]);
    $editor = User::factory()->create([
        'department_id' => $department->id,
        'is_active' => true,
    ]);
    $employee = User::factory()->create(['is_active' => true]);
    $replacementEmployee = User::factory()->create(['is_active' => true]);
    app(AccessService::class)->sync($editor, [$page->id], [$page->id]);
    Sanctum::actingAs($editor);

    $payload = [
        'user_id' => $employee->id,
        'attendance_date' => '2026-11-16',
        'clock_in_time' => '08:15',
        'clock_out_time' => '17:00',
    ];

    $this->postJson('/api/hr/attendance', [
        ...$payload,
        'clock_out_time' => '08:14',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('clock_out_time');

    $this->postJson('/api/hr/attendance', $payload)
        ->assertCreated()
        ->assertJsonPath('data.attendance_date', '2026-11-16')
        ->assertJsonPath('data.clock_in_photo_available', false)
        ->assertJsonPath('data.clock_in_at', '2026-11-16T01:15:00+00:00')
        ->assertJsonPath('data.employee.user_id', $employee->id);

    $attendance = Attendance::query()->firstOrFail();
    expect($attendance->clock_in_photo_path)->toBeNull();

    $this->postJson('/api/hr/attendance', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('attendance_date');

    $this->putJson("/api/hr/attendance/{$attendance->id}", [
        'user_id' => $replacementEmployee->id,
        'attendance_date' => '2026-11-17',
        'clock_in_time' => '09:00',
        'clock_out_time' => '17:30',
    ])->assertOk()
        ->assertJsonPath('data.attendance_date', '2026-11-17')
        ->assertJsonPath('data.employee.user_id', $replacementEmployee->id)
        ->assertJsonPath('data.clock_in_at', '2026-11-17T02:00:00+00:00');

    Storage::disk('local')->put('hr/attendance/manual-clock-in.jpg', 'photo');
    Storage::disk('local')->put('hr/attendance/manual-clock-out.jpg', 'photo');
    $attendance->refresh()->forceFill([
        'clock_in_photo_path' => 'hr/attendance/manual-clock-in.jpg',
        'clock_out_photo_path' => 'hr/attendance/manual-clock-out.jpg',
    ])->save();

    $viewer = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($viewer);
    $this->deleteJson("/api/hr/attendance/{$attendance->id}")->assertForbidden();
    $this->postJson('/api/hr/attendance', $payload)->assertForbidden();

    Sanctum::actingAs($editor);
    $this->deleteJson("/api/hr/attendance/{$attendance->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Data attendance berhasil dihapus.');

    $this->assertDatabaseMissing('attendances', ['id' => $attendance->id]);
    Storage::disk('local')->assertMissing('hr/attendance/manual-clock-in.jpg');
    Storage::disk('local')->assertMissing('hr/attendance/manual-clock-out.jpg');

    $master = User::factory()->create([
        'role' => User::ROLE_MASTER,
        'is_active' => true,
    ]);
    Sanctum::actingAs($master);
    $this->postJson('/api/hr/attendance', [
        ...$payload,
        'user_id' => $employee->id,
        'attendance_date' => '2026-11-18',
    ])->assertCreated();
    $masterAttendance = Attendance::query()->whereDate('attendance_date', '2026-11-18')->firstOrFail();
    $this->deleteJson("/api/hr/attendance/{$masterAttendance->id}")->assertOk();
});

test('HR editors can filter attendance by employee and inclusive date range and export a PDF', function () {
    $department = Department::create([
        'name' => 'Human Resources',
        'code' => 'HR',
        'has_full_access' => false,
    ]);
    $page = Page::create([
        'department_id' => $department->id,
        'key' => 'hr-employees',
        'name' => 'Employees',
        'route' => '/hr/employees',
        'is_active' => true,
    ]);
    $editor = User::factory()->create([
        'department_id' => $department->id,
        'is_active' => true,
    ]);
    $employee = User::factory()->create([
        'name' => 'Alice Example',
        'is_active' => true,
    ]);
    $otherEmployee = User::factory()->create([
        'name' => 'Bob Example',
        'is_active' => true,
    ]);
    app(AccessService::class)->sync($editor, [$page->id], [$page->id]);
    Sanctum::actingAs($editor);

    foreach (['2026-11-01', '2026-11-15', '2026-11-16'] as $date) {
        $this->postJson('/api/hr/attendance', [
            'user_id' => $employee->id,
            'attendance_date' => $date,
            'clock_in_time' => '08:00',
            'clock_out_time' => '17:00',
        ])->assertCreated();
    }
    $this->postJson('/api/hr/attendance', [
        'user_id' => $otherEmployee->id,
        'attendance_date' => '2026-11-10',
        'clock_in_time' => '09:00',
        'clock_out_time' => '18:00',
    ])->assertCreated();

    $this->getJson('/api/hr/attendance/report?from=2026-11-01&to=2026-11-15&name=Alice')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.employee.name', 'Alice Example')
        ->assertJsonPath('data.0.attendance_date', '2026-11-01')
        ->assertJsonPath('data.1.attendance_date', '2026-11-15');

    $this->get('/api/hr/attendance/report/pdf?from=2026-11-01&to=2026-11-15&name=Alice')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertHeader(
            'content-disposition',
            'attachment; filename=attendance-report-2026-11-01-2026-11-15.pdf',
        );

    $this->getJson('/api/hr/attendance/report?from=2026-11-15&to=2026-11-01')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('to');

    $viewer = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($viewer);
    $this->getJson('/api/hr/attendance/report?from=2026-11-01&to=2026-11-15')
        ->assertForbidden();
});

test('master can enable or disable On Leave for an individual account', function () {
    $master = User::factory()->create([
        'role' => User::ROLE_MASTER,
        'is_active' => true,
    ]);
    $user = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($master);

    $this->patchJson("/api/master/users/{$user->id}/on-leave", [
        'on_leave_enabled' => true,
    ])->assertOk()
        ->assertJsonPath('on_leave_enabled', true);

    expect($user->fresh()->on_leave_enabled)->toBeTrue();

    Sanctum::actingAs($user);
    $this->patchJson("/api/master/users/{$user->id}/on-leave", [
        'on_leave_enabled' => false,
    ])->assertForbidden();
});

test('Master manages multiple work locations and cannot remove the last location', function () {
    $master = User::factory()->create([
        'role' => User::ROLE_MASTER,
        'is_active' => true,
    ]);
    $viewer = User::factory()->create(['is_active' => true]);

    Sanctum::actingAs($viewer);
    $this->postJson('/api/hr/attendance/work-locations', [
        'name' => 'Lokasi Terlarang',
        'latitude' => -6.280000,
        'longitude' => 106.896514,
        'radius_meters' => 150,
    ])->assertForbidden();

    Sanctum::actingAs($master);
    $this->getJson('/api/hr/attendance?date=2026-11-16')
        ->assertOk()
        ->assertJsonPath('geofence.work_locations.0.name', 'Lokasi Kerja')
        ->assertJsonPath('geofence.work_locations.0.radius_meters', 300);

    $this->postJson('/api/hr/attendance/work-locations', [
        'name' => 'Kantor Cabang',
        'latitude' => -6.280000,
        'longitude' => 106.896514,
        'radius_meters' => 150,
    ])->assertCreated()
        ->assertJsonPath('data.name', 'Kantor Cabang')
        ->assertJsonPath('data.radius_meters', 150);

    $workLocation = AttendanceWorkLocation::query()
        ->where('name', 'Kantor Cabang')
        ->firstOrFail();
    $this->putJson("/api/hr/attendance/work-locations/{$workLocation->id}", [
        'name' => 'Kantor Cabang Barat',
        'latitude' => -6.280000,
        'longitude' => 106.896514,
        'radius_meters' => 250,
    ])->assertOk()
        ->assertJsonPath('data.name', 'Kantor Cabang Barat')
        ->assertJsonPath('data.radius_meters', 250);

    $this->deleteJson("/api/hr/attendance/work-locations/{$workLocation->id}")
        ->assertOk();

    $onlyLocation = AttendanceWorkLocation::query()->firstOrFail();
    $this->deleteJson("/api/hr/attendance/work-locations/{$onlyLocation->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('work_location');
});

test('clock-in accepts any configured location using that location radius', function () {
    Storage::fake('local');
    $branch = AttendanceWorkLocation::query()->create([
        'name' => 'Kantor Cabang',
        'latitude' => -6.280000,
        'longitude' => 106.896514,
        'radius_meters' => 150,
    ]);

    $nearbyUser = User::factory()->create(['is_active' => true]);
    $distantUser = User::factory()->create(['is_active' => true]);

    Sanctum::actingAs($nearbyUser);
    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload(
        'branch-nearby.jpg',
        -6.280000,
        106.896514,
    ), ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.clock_in_location_label', 'Kantor Cabang')
        ->assertJsonPath('data.clock_in_distance_meters', 0);

    $master = User::factory()->create([
        'role' => User::ROLE_MASTER,
        'is_active' => true,
    ]);
    Sanctum::actingAs($master);
    $this->putJson("/api/hr/attendance/work-locations/{$branch->id}", [
        'name' => 'Office A',
        'latitude' => -6.280000,
        'longitude' => 106.896514,
        'radius_meters' => 150,
    ])->assertOk();
    $this->getJson('/api/hr/attendance?date='.now('Asia/Jakarta')->toDateString())
        ->assertOk()
        ->assertJsonPath('records.data.0.clock_in_location_label', 'Office A');

    Sanctum::actingAs($distantUser);
    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload(
        'branch-outside.jpg',
        -6.281800,
        106.896514,
    ), ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('latitude');
});

test('attendance status uses configurable late tolerance and checkout boundaries', function () {
    $master = User::factory()->create([
        'role' => User::ROLE_MASTER,
        'is_active' => true,
    ]);
    Sanctum::actingAs($master);

    $this->putJson('/api/hr/attendance/settings', [
        'late_tolerance_minutes' => 10,
    ])->assertOk()
        ->assertJsonPath('data.late_tolerance_minutes', 10);

    $cases = [
        ['08:10', '16:59', 'On time', 'Early checkout'],
        ['08:11', '17:00', 'Late', 'On time'],
        ['08:00', '18:00', 'On time', 'On time'],
        ['08:00', '18:01', 'On time', 'Overtime'],
    ];

    foreach ($cases as [$clockInTime, $clockOutTime, $clockInStatus, $clockOutStatus]) {
        $user = User::factory()->create(['is_active' => true]);
        $this->postJson('/api/hr/attendance', [
            'user_id' => $user->id,
            'attendance_date' => '2026-11-16',
            'clock_in_time' => $clockInTime,
            'clock_out_time' => $clockOutTime,
        ])->assertCreated()
            ->assertJsonPath('data.clock_in_status', $clockInStatus)
            ->assertJsonPath('data.clock_out_status', $clockOutStatus);
    }
});

test('attendance requires valid location coordinates', function () {
    Storage::fake('local');
    $user = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($user);

    $this->post('/api/hr/attendance/clock-in', [
        'photo' => UploadedFile::fake()->image('clock-in.jpg'),
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['latitude', 'longitude']);

    expect(Attendance::query()->count())->toBe(0);
});

test('the 300 meter geofence accepts nearby check-ins and rejects distant ones', function () {
    Storage::fake('local');
    $nearbyUser = User::factory()->create(['is_active' => true]);
    $distantUser = User::factory()->create(['is_active' => true]);

    Sanctum::actingAs($nearbyUser);
    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload(
        'nearby.jpg',
        -6.264612,
        106.896514,
    ), ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.clock_in_is_offsite', false)
        ->assertJsonPath('data.clock_in_distance_meters', 300);

    Sanctum::actingAs($distantUser);
    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload(
        'distant.jpg',
        -6.264603,
        106.896514,
    ), ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('latitude');

    expect(Attendance::query()->count())->toBe(1);
});

test('On Leave is set automatically for offsite clock-in and requires a reason', function () {
    Storage::fake('local');
    $user = User::factory()->create([
        'is_active' => true,
        'on_leave_enabled' => true,
    ]);
    Sanctum::actingAs($user);

    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload(
        'missing-reason.jpg',
        -6.267306,
        106.900514,
    ), ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reason');

    expect(Attendance::query()->count())->toBe(0);

    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload(
        'meeting.jpg',
        -6.267306,
        106.900514,
        'meeting',
    ), ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.clock_in_is_offsite', true)
        ->assertJsonPath('data.clock_in_reason', 'meeting');

    expect(Attendance::query()->firstOrFail()->clock_in_is_offsite)->toBeTrue();
});

test('offsite custom reasons require a note', function () {
    Storage::fake('local');
    $user = User::factory()->create([
        'is_active' => true,
        'on_leave_enabled' => true,
    ]);
    Sanctum::actingAs($user);

    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload(
        'other-without-note.jpg',
        -6.267306,
        106.900514,
        'other',
    ), ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reason_details');

    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload(
        'other-with-note.jpg',
        -6.267306,
        106.900514,
        'other',
        'Presentasi vendor',
    ), ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.clock_in_reason_details', 'Presentasi vendor');
});

test('clock-out also checks and records the offsite location', function () {
    Storage::fake('local');
    $user = User::factory()->create([
        'is_active' => true,
        'on_leave_enabled' => true,
    ]);
    $this->travelTo(Carbon::parse('2026-11-16 08:15:00', 'Asia/Jakarta'));
    Sanctum::actingAs($user);

    $this->post('/api/hr/attendance/clock-in', hrAttendancePayload('clock-in.jpg'), [
        'Accept' => 'application/json',
    ])->assertCreated();

    $this->travelTo(Carbon::parse('2026-11-16 17:05:00', 'Asia/Jakarta'));
    $this->post('/api/hr/attendance/clock-out', hrAttendancePayload(
        'clock-out-offsite.jpg',
        -6.267306,
        106.900514,
        'dinas_luar',
    ), ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.clock_out_is_offsite', true)
        ->assertJsonPath('data.clock_out_reason', 'dinas_luar');
});
