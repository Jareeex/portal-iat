<?php

use App\Models\Department;
use App\Models\Page;
use App\Models\User;
use App\Services\AccessService;
use Laravel\Sanctum\Sanctum;

test('dashboard shows only pages explicitly granted by Master alongside fixed shortcuts', function () {
    $department = Department::create([
        'name' => 'Operations',
        'code' => 'OPS',
        'has_full_access' => false,
    ]);
    $otherDepartment = Department::create([
        'name' => 'Finance',
        'code' => 'FIN',
        'has_full_access' => false,
    ]);
    $departmentPage = Page::create([
        'department_id' => $department->id,
        'key' => 'department-page',
        'name' => 'Department Page',
        'route' => '/department-page',
        'is_active' => true,
    ]);
    $sharedPage = Page::create([
        'department_id' => null,
        'key' => 'shared-page',
        'name' => 'Shared Page',
        'route' => '/shared-page',
        'is_active' => true,
    ]);
    $grantedPage = Page::create([
        'department_id' => $otherDepartment->id,
        'key' => 'granted-page',
        'name' => 'Granted Page',
        'route' => '/granted-page',
        'is_active' => true,
    ]);
    $user = User::factory()->create([
        'department_id' => $department->id,
        'is_active' => true,
    ]);
    app(AccessService::class)->sync($user, [$sharedPage->id, $grantedPage->id]);
    Sanctum::actingAs($user);

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonCount(1, 'pages')
        ->assertJsonPath('pages.0.key', 'granted-page')
        ->assertJsonMissing(['key' => 'department-page'])
        ->assertJsonMissing(['key' => 'shared-page']);
});

    test('public dashboard links directly to external weather and NOTAM services', function () {
        $this->get('/')
        ->assertOk()
        ->assertSee('href="https://inderaja.bmkg.go.id/IMAGE/HIMA/H08_EH_Indonesia.png"', false)
        ->assertSee('href="https://stamet-beringin.bmkg.go.id/prakiraan-angin"', false)
        ->assertSee('href="https://web-aviation.bmkg.go.id/web/vis-metar?s=visibility_map_06-00.png"', false)
        ->assertSee('href="https://aviation.bmkg.go.id/web/taf.php?lang=en"', false)
        ->assertSee('href="https://notams.aim.faa.gov/notamSearch/nsapp.html#/"', false)
        ->assertSee('href="/fuel-weight-converter"', false)
        ->assertSee('href="/tkc"', false)
        ->assertSee('Technical Knowledge Check')
        ->assertDontSee('Speed Calculator');

        $this->get('/tkc')
        ->assertOk()
        ->assertSee('TECHNICAL KNOWLEDGE CHECK');
    });

    test('fuel weight converter is available as a public page', function () {
        $this->get('/fuel-weight-converter')
        ->assertOk()
        ->assertSee('Fuel Weight Converter')
        ->assertSee('LITRES')
        ->assertSee('US GALS');
    });
