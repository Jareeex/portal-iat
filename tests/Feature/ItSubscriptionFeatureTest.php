<?php

use App\Mail\ItSubscriptionReminderMail;
use App\Models\Department;
use App\Models\Page;
use App\Models\User;
use App\Modules\ItSubscription\Models\ItSubscription;
use App\Modules\ItSubscription\Models\ItSubscriptionRenewal;
use Laravel\Sanctum\Sanctum;

function createItSubscriptionPage(): Page
{
    $department = Department::create([
        'name' => 'Information Technology',
        'code' => 'IT',
        'has_full_access' => false,
    ]);

    return Page::create([
        'department_id' => $department->id,
        'key' => 'it-subscriptions',
        'name' => 'IT Subscription',
        'route' => '/it/subscriptions',
        'is_active' => true,
    ]);
}

function itSubscriptionPayload(): array
{
    return [
        'subscription_type' => 'Cloud / VPS',
        'project_name' => 'Flight Operations',
        'vendor' => 'Example Provider',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(20)->toDateString(),
        'cost' => 1200000,
        'currency' => 'IDR',
        'notes' => 'Primary environment',
        'reminders_enabled' => true,
    ];
}

test('master can create filter renew and remove a subscription', function () {
    createItSubscriptionPage();
    $master = User::factory()->create([
        'role' => User::ROLE_MASTER,
        'is_active' => true,
    ]);
    Sanctum::actingAs($master);

    $created = $this->postJson('/api/it-subscriptions', [
        ...itSubscriptionPayload(),
        'created_by' => 999999,
    ])
        ->assertCreated()
        ->assertJsonPath('data.project_name', 'Flight Operations')
        ->json('data');

    $subscription = ItSubscription::findOrFail($created['id']);
    $this->assertDatabaseHas('it_subscriptions', [
        'id' => $subscription->id,
        'created_by' => $master->id,
    ]);

    $this->getJson('/api/it-subscriptions?status=renewal&sort=vendor&dir=desc')
        ->assertOk()
        ->assertJsonPath('subscriptions.data.0.status', 'renewal')
        ->assertJsonPath('filters.sort', 'vendor');

    $this->putJson("/api/it-subscriptions/{$subscription->id}", [
        ...itSubscriptionPayload(),
        'project_name' => 'Updated Flight Operations',
    ])->assertOk()->assertJsonPath('data.project_name', 'Updated Flight Operations');

    $newEndDate = now()->addYear()->toDateString();
    $this->postJson("/api/it-subscriptions/{$subscription->id}/renew", [
        'new_end_date' => $newEndDate,
        'cost' => 1500000,
        'note' => 'Annual renewal',
    ])->assertOk()->assertJsonPath('data.end_date', $newEndDate);

    $this->assertDatabaseHas('it_subscription_renewals', [
        'subscription_id' => $subscription->id,
        'new_end_date' => $newEndDate,
        'user_id' => $master->id,
    ]);

    $this->deleteJson("/api/it-subscriptions/{$subscription->id}")->assertNoContent();

    expect(ItSubscription::find($subscription->id))->toBeNull()
        ->and(ItSubscriptionRenewal::query()->count())->toBe(0);
});

test('users need page access to view and edit subscriptions', function () {
    $page = createItSubscriptionPage();
    $user = User::factory()->create(['is_active' => true]);
    Sanctum::actingAs($user);

    $this->getJson('/api/it-subscriptions')->assertForbidden();

    $user->pages()->attach($page, ['access_level' => 'view']);

    $this->getJson('/api/it-subscriptions')->assertOk();
    $this->postJson('/api/it-subscriptions', itSubscriptionPayload())->assertForbidden();
    expect(ItSubscription::query()->count())->toBe(0);
});

test('subscription endpoints return 401 without authentication', function () {
    $this->getJson('/api/it-subscriptions')->assertUnauthorized();
});

test('subscription endpoints reject invalid filters and missing required fields', function () {
    createItSubscriptionPage();
    $master = User::factory()->create([
        'role' => User::ROLE_MASTER,
        'is_active' => true,
    ]);
    Sanctum::actingAs($master);

    $this->getJson('/api/it-subscriptions?sort=id%20desc')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sort');

    $this->postJson('/api/it-subscriptions', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['subscription_type', 'project_name', 'vendor', 'end_date']);

    expect(ItSubscription::query()->count())->toBe(0);
});

test('subscription reminder email escapes subscription details', function () {
    $html = (new ItSubscriptionReminderMail([
        'd30' => [[
            'type' => '<script>alert(1)</script>',
            'project' => 'Flight <Operations>',
            'vendor' => 'Vendor & Co.',
            'end_date' => '01 Jan 2027',
            'days' => 30,
        ]],
    ]))->render();

    expect($html)
        ->toContain('&lt;script&gt;')
        ->toContain('Vendor &amp; Co.')
        ->not->toContain('<script>alert(1)</script>');
});
