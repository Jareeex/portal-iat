<?php

use App\Models\User;
use App\Modules\Allowance\Models\AllowanceItem;
use App\Modules\Hr\Models\Attendance;
use Laravel\Sanctum\Sanctum;

it('calculates allowance from an inclusive date range and exposes the finalized item to its owner', function () {
    $manager = User::factory()->create([
        'role' => User::ROLE_MASTER,
        'is_active' => true,
    ]);
    $employeeUser = User::factory()->create(['is_active' => true]);
    $employee = $employeeUser->employee()->firstOrFail();

    foreach (['2026-11-09', '2026-11-10', '2026-11-30', '2026-12-10', '2026-12-11'] as $date) {
        Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => $date,
            'clock_in_at' => "{$date} 08:00:00",
            'clock_in_photo_path' => 'clock-in.jpg',
        ]);
    }

    Sanctum::actingAs($manager);

    $this->postJson('/api/allowances/rates', [
        'employee_id' => $employee->id,
        'meal_rate' => 200,
        'transport_rate' => 50,
        'effective_from' => '2026-12-01',
    ])->assertCreated();

    $rateData = $this->getJson('/api/allowances/rates')
        ->assertOk()
        ->assertJsonPath('rates.0.employee_id', $employee->id);
    expect(array_column($rateData->json('employees'), 'id'))->toContain($employee->id);

    $this->postJson('/api/allowances/periods', [
        'start_date' => '2026-12-10',
        'end_date' => '2026-11-10',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['end_date']);

    $periodResponse = $this->postJson('/api/allowances/periods', [
        'start_date' => '2026-11-10',
        'end_date' => '2026-12-10',
    ])->assertCreated()
        ->assertJsonPath('message', 'Dihitung: 1 karyawan.')
        ->assertJsonPath('period.start_date', '2026-11-10')
        ->assertJsonPath('period.end_date', '2026-12-10')
        ->assertJsonPath('period.label', '10 Nov 2026 - 10 Des 2026');

    $periodId = $periodResponse->json('period.id');
    $item = AllowanceItem::query()->sole();

    expect($item->attendance_days)->toBe(3)
        ->and($item->meal_total)->toBe('600.00')
        ->and($item->transport_total)->toBe('150.00')
        ->and($item->total)->toBe('750.00');

    $this->getJson("/api/allowances/periods/{$periodId}")
        ->assertOk()
        ->assertJsonPath('items.0.employee.user.name', $employeeUser->name)
        ->assertJsonMissingPath('items.0.employee.ktp_number');

    $this->postJson("/api/allowances/periods/{$periodId}/finalize")
        ->assertOk();

    Sanctum::actingAs($employeeUser);

    $this->getJson('/api/allowances/me')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.attendance_days', 3)
        ->assertJsonPath('0.total', '750.00');

    $this->getJson('/api/allowances/periods')->assertForbidden();
});
