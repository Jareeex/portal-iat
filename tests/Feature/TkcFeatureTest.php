<?php

use App\Models\Attempt;
use App\Models\Department;
use App\Models\Package;
use App\Models\Page;
use App\Models\Question;
use App\Models\User;
use App\Services\AccessService;
use Database\Seeders\TkcSeeder;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('a guest must enter biodata before starting the available package 01 test', function () {
    $package = Package::create([
        'code' => '01',
        'name' => 'EC 155 B1_01',
        'is_active' => true,
    ]);
    $laterPackage = Package::create([
        'code' => '02',
        'name' => 'EC 155 B1_02',
        'is_active' => true,
    ]);
    Question::create([
        'package_id' => $package->id,
        'number' => 1,
        'text' => 'Question one?',
        'option_a' => 'A',
        'option_b' => 'B',
        'option_c' => 'C',
        'option_d' => 'D',
        'correct' => 'b',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee(route('tkc.biodata'))
        ->assertSee('target="_blank"', false);

    $this->get(route('tkc.biodata'))
        ->assertOk()
        ->assertSee('Logo-IAT.svg')
        ->assertSee('TECHNICAL KNOWLEDGE CHECK')
        ->assertSee('Full Name')
        ->assertSee('License Number')
        ->assertSee('Continue to package selection');
    $this->get('/tkc/paket')->assertRedirect(route('tkc.biodata'));
    $this->post('/tkc/paket', ['package_id' => $package->id])
        ->assertRedirect(route('tkc.biodata'));

    $this->post('/tkc', [
        'full_name' => 'Pilot One',
        'license_no' => 'LIC-100',
        'position' => 'Instructor',
    ])->assertRedirect(route('tkc.paket'));

    $this->get('/tkc/paket')
        ->assertOk()
        ->assertSee('Technical Knowledge Check EC 155 B1 00 #')
        ->assertSee('Technical Knowledge Check EC 155 B1 01')
        ->assertSee('Technical Knowledge Check EC 155 B1 02 #')
        ->assertSee('Technical Knowledge Check EC 155 B1 03 #')
        ->assertSee('Technical Knowledge Check EC 155 B1 04 #')
        ->assertSee('Technical Knowledge Check EC 155 B1 05 #');
    $this->from('/tkc/paket')->post('/tkc/paket', ['package_id' => $laterPackage->id])
        ->assertRedirect('/tkc/paket')
        ->assertSessionHasErrors('package_id');
    expect(Attempt::query()->count())->toBe(0);

    $this->post('/tkc/paket', ['package_id' => $package->id])->assertRedirect();
    $attempt = Attempt::query()->firstOrFail();

    $this->post('/tkc/tes/'.$attempt->token, ['answers' => [1 => 'b']])
        ->assertRedirect(route('landing'))
        ->assertSessionMissing('tkc.biodata');

    expect($attempt->refresh()->result)->toBe('PASS');
    $this->get('/tkc/selesai')->assertRedirect(route('landing'));
    $this->get(route('tkc.test', $attempt->token))->assertRedirect(route('landing'));
});

test('active TKC packages 02 and 03 render their own question forms', function () {
    $biodata = [
        'full_name' => 'Pilot One',
        'license_no' => 'LIC-100',
        'position' => 'Instructor',
    ];

    foreach (['02', '03'] as $code) {
        $package = Package::create([
            'code' => $code,
            'name' => "EC 155 B1_{$code}",
            'is_active' => true,
        ]);
        Question::create([
            'package_id' => $package->id,
            'number' => 1,
            'text' => "Question for package {$code}?",
            'option_a' => 'A',
            'option_b' => 'B',
            'option_c' => 'C',
            'option_d' => 'D',
            'correct' => 'b',
        ]);
    }

    $this->withSession(['tkc.biodata' => $biodata])
        ->get(route('tkc.paket'))
        ->assertOk()
        ->assertSee('Technical Knowledge Check EC 155 B1 02')
        ->assertSee('Technical Knowledge Check EC 155 B1 03');

    foreach (['02', '03'] as $code) {
        $package = Package::where('code', $code)->firstOrFail();
        $this->post(route('tkc.start'), ['package_id' => $package->id])
            ->assertRedirect();

        $attempt = Attempt::where('package_id', $package->id)->firstOrFail();
        $this->get(route('tkc.test', $attempt->token))
            ->assertOk()
            ->assertSee("Question for package {$code}?");
    }
});

test('the TKC seeder creates all packages and loads every available question bank', function () {
    $this->seed(TkcSeeder::class);

    expect(Package::query()->count())->toBe(6);
    expect(Package::query()->where('code', '01')->firstOrFail()->is_active)->toBeTrue();
    expect(Package::query()->where('code', '01')->firstOrFail()->questions()->count())->toBe(55);
    expect(Package::query()->where('code', '00')->firstOrFail()->is_active)->toBeTrue();
    expect(Package::query()->where('code', '00')->firstOrFail()->questions()->count())->toBe(50);
    expect(Package::query()->where('code', '02')->firstOrFail()->is_active)->toBeTrue();
    expect(Package::query()->where('code', '02')->firstOrFail()->questions()->count())->toBe(55);
    expect(Package::query()->where('code', '03')->firstOrFail()->is_active)->toBeTrue();
    expect(Package::query()->where('code', '03')->firstOrFail()->questions()->count())->toBe(55);
    expect(Package::query()->where('code', '04')->firstOrFail()->is_active)->toBeTrue();
    expect(Package::query()->where('code', '04')->firstOrFail()->questions()->count())->toBe(60);
    expect(Package::query()->where('code', '05')->firstOrFail()->is_active)->toBeTrue();
    expect(Package::query()->where('code', '05')->firstOrFail()->questions()->count())->toBe(60);
    expect(Page::query()->where('key', 'tkc-reports')->exists())->toBeTrue();
    expect(Department::query()->where('code', 'OPS')->exists())->toBeTrue();
    expect(Page::query()->where('key', 'tkc-reports')->firstOrFail()->department->code)->toBe('OPS');
});

test('a guest receives 401 when requesting TKC reports', function () {
    $this->getJson('/api/tkc/reports')->assertUnauthorized();
});

test('TKC reports are available to Operation and other departments need a Master grant', function () {
    $operationDepartment = Department::create([
        'name' => 'Operation',
        'code' => 'OPS',
        'has_full_access' => false,
    ]);
    $bodDepartment = Department::create([
        'name' => 'Board of Directors',
        'code' => 'BOD',
        'has_full_access' => true,
    ]);
    $page = Page::create([
        'department_id' => $operationDepartment->id,
        'key' => 'tkc-reports',
        'name' => 'TKC Reports',
        'route' => '/tkc/reports',
        'is_active' => true,
    ]);
    $bodUser = User::factory()->create([
        'department_id' => $bodDepartment->id,
        'is_active' => true,
    ]);
    $master = User::factory()->create([
        'role' => User::ROLE_MASTER,
        'is_active' => true,
    ]);
    $operationUser = User::factory()->create([
        'department_id' => $operationDepartment->id,
        'is_active' => true,
    ]);

    Sanctum::actingAs($operationUser);
    $this->getJson('/api/tkc/reports')->assertOk()->assertJsonPath('total', 0);
    expect(app(AccessService::class)->canEdit($operationUser, 'tkc-reports'))->toBeTrue();
    expect(app(AccessService::class)->pagesFor($operationUser)
        ->firstWhere('key', 'tkc-reports')?->access_level)->toBe('edit');

    Sanctum::actingAs($bodUser);
    $this->getJson('/api/tkc/reports')->assertForbidden();

    Sanctum::actingAs($master);
    $this->getJson('/api/master/users/'.$bodUser->id.'/access')
        ->assertOk()
        ->assertJsonPath('pages.0.key', 'tkc-reports')
        ->assertJsonPath('pages.0.by_department', false)
        ->assertJsonPath('pages.0.permission', null);
    $this->putJson('/api/master/users/'.$bodUser->id.'/access', [
        'page_ids' => [$page->id],
    ])->assertOk();

    Sanctum::actingAs($bodUser);
    $this->getJson('/api/tkc/reports')
        ->assertOk()
        ->assertJsonPath('total', 0);

    Sanctum::actingAs($master);
    $this->putJson('/api/master/users/'.$bodUser->id.'/access', [
        'page_ids' => [],
    ])->assertOk();
    Sanctum::actingAs($bodUser);
    $this->getJson('/api/tkc/reports')->assertForbidden();
});

test('an authorized user can review, sign, and download a submitted TKC report', function () {
    $tkcDepartment = Department::create([
        'name' => 'Technical Knowledge Check',
        'code' => 'TKC',
        'has_full_access' => false,
    ]);
    $page = Page::create([
        'department_id' => $tkcDepartment->id,
        'key' => 'tkc-reports',
        'name' => 'TKC Reports',
        'route' => '/tkc/reports',
        'is_active' => true,
    ]);
    $user = User::factory()->create(['is_active' => true]);
    app(AccessService::class)->sync($user, [$page->id]);

    $package = Package::create([
        'code' => '01',
        'name' => 'EC 155 B1_01',
        'is_active' => true,
    ]);
    Question::create([
        'package_id' => $package->id,
        'number' => 1,
        'text' => 'First report question?',
        'option_a' => 'Wrong answer',
        'option_b' => 'Correct answer',
        'option_c' => 'Other answer',
        'option_d' => 'Another answer',
        'correct' => 'b',
    ]);
    Question::create([
        'package_id' => $package->id,
        'number' => 2,
        'text' => 'Second report question?',
        'option_a' => 'Other answer',
        'option_b' => 'Another answer',
        'option_c' => 'Correct second answer',
        'option_d' => 'Wrong second answer',
        'correct' => 'c',
    ]);
    $attempt = Attempt::create([
        'token' => (string) Str::uuid(),
        'package_id' => $package->id,
        'full_name' => 'Pilot One',
        'license_no' => 'LIC-100',
        'position' => 'Instructor',
        'answers' => [1 => 'a', 2 => 'c'],
        'total_questions' => 2,
        'correct_count' => 1,
        'score' => 50,
        'result' => 'FAIL',
        'started_at' => now()->subMinute(),
        'submitted_at' => now(),
    ]);
    Sanctum::actingAs($user);

    $this->getJson('/api/tkc/reports?search[]=Pilot')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('search');

    $this->getJson('/api/tkc/reports')
        ->assertOk()
        ->assertJsonPath('data.0.full_name', 'Pilot One')
        ->assertJsonMissingPath('data.0.token')
        ->assertJsonMissingPath('data.0.answers');

    $this->getJson('/api/tkc/reports/'.$attempt->id)
        ->assertOk()
        ->assertJsonPath('license_no', 'LIC-100');

    $this->getJson('/api/tkc/reports/'.$attempt->id.'/pdf')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('signature');

    $this->postJson('/api/tkc/reports/'.$attempt->id.'/signature', [
        'instructor_name' => 'Instructor One',
        'instructor_loa' => 'LOA-200',
        'instructor_signature' => 'data:image/jpeg;base64,aGVsbG8=',
    ])->assertForbidden();

    app(AccessService::class)->sync($user, [$page->id], [$page->id]);

    $this->postJson('/api/tkc/reports/'.$attempt->id.'/signature', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'instructor_name',
            'instructor_loa',
            'instructor_signature',
        ]);

    $this->postJson('/api/tkc/reports/'.$attempt->id.'/signature', [
        'instructor_name' => 'Instructor One',
        'instructor_loa' => 'LOA-200',
        'instructor_signature' => 'data:image/jpeg;base64,aGVsbG8=',
    ])
        ->assertOk()
        ->assertJsonPath('instructor_name', 'Instructor One');

    expect($attempt->refresh()->instructor_loa)->toBe('LOA-200');

    $html = view('tkc.report-pdf', [
        'attempt' => $attempt->load('package'),
        'questions' => $package->questions()->orderBy('number')->get(),
        'passPercent' => 75,
    ])->render();
    expect($html)
        ->toContain('First report question?')
        ->toContain('class="answer-wrong"')
        ->toContain('Correct answer:</strong> B. Correct answer')
        ->toContain('Second report question?')
        ->toContain('Answer:</strong> C. Correct second answer')
        ->toContain('page-break-before: always')
        ->toContain('A. Personnel Data')
        ->toContain('B. Questions and Answers');
    expect(substr_count($html, '<th>Full Name</th>'))->toBe(2);
    expect(substr_count($html, 'B. Test Results'))->toBe(1);
    expect(substr_count($html, 'C. Instructor Endorsement'))->toBe(1);
    expect(substr_count($html, 'TECHNICAL KNOWLEDGE CHECK REPORT'))->toBe(2);
    expect(strpos($html, 'id="question-section"'))
        ->toBeGreaterThan(strpos($html, 'C. Instructor Endorsement'));

    $this->get('/api/tkc/reports/'.$attempt->id.'/pdf')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});
