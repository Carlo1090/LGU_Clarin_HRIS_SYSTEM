<?php

use App\Models\Employee;
use App\Models\EmployeePrivacyNoticeVersion;
use App\Models\EmployeeProfileDraft;
use App\Models\EmployeeProfileRevision;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('cancelling a profile change discards only the selected draft field and its detail', function () {
    $employee = Employee::factory()->create(['profile_review_status' => 'approved', 'pwd' => 'no']);
    $owner = User::factory()->for($employee)->create(['role_id' => Role::query()->where('name', 'Employee')->value('id')]);
    $employee->forceFill(['user_id' => $owner->id])->save();
    $this->actingAs($owner)->patchJson(route('hris.my-profile.draft'), [
        'pwd' => 'yes',
        'pwd_id_number' => 'SYNTHETIC-PWD',
        'date_regularized' => '2020-01-01',
    ])->assertNoContent();

    $discard = route('hris.my-profile.draft.discard', ['field' => 'pwd']);
    $this->deleteJson($discard)->assertNoContent();
    $this->deleteJson($discard)->assertNoContent();
    expect(EmployeeProfileDraft::query()->findOrFail($employee->id)->values)
        ->toBe(['date_regularized' => '2020-01-01']);
    expect($employee->fresh()->pwd)->toBe('no');

    $employee->forceFill(['profile_review_status' => 'submitted'])->save();
    $this->deleteJson($discard)->assertConflict();
});

test('employee submits encrypted revisions and only HRMO Head can resolve conflicts or return fields', function () {
    $this->withoutVite();
    $employee = Employee::factory()->create(['tin' => '123443219', 'employment_status' => 'active', 'birth_date' => null]);
    $owner = User::factory()->for($employee)->create(['role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id]);
    $head = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id]);
    $officer = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $settings = route('hris.profile-review.settings');
    $this->actingAs($officer)->put($settings, ['na_fields' => []])->assertForbidden();
    $this->actingAs($head)->put($settings, ['na_fields' => ['active' => ['tin']]])->assertSessionHasErrors('na_fields.active.0');
    $this->put($settings, [
        'na_fields' => ['active' => ['gsis_bp_number']],
        'eligibilities' => [...config('employee_eligibilities'), 'Reviewed eligibility'],
        'privacy_notice' => 'HRMO personnel notice.',
    ])->assertSessionHasNoErrors();
    $notice = EmployeePrivacyNoticeVersion::query()->sole();
    $draft = [
        'birth_date' => '1990-01-02', 'tin' => '535313535', 'gsis_bp_number' => 'not_applicable',
        'pwd' => 'no', 'indigenous_people' => 'no', 'solo_parent' => 'no',
        'civil_service_eligibility' => 'Other', 'eligibility_other' => 'Reviewed eligibility',
        'date_regularized' => '2020-01-01', 'date_of_original_appointment' => '2020-01-01',
        'date_of_last_promotion_appointment' => '2024-01-01',
    ];

    $submit = route('hris.my-profile.submit');
    $acceptNotice = route('hris.my-profile.privacy-notice');
    $save = route('hris.my-profile.draft');
    $queue = route('hris.profile-review.index');
    $this->actingAs($owner)->patchJson($save, $draft)->assertNoContent();
    $this->post($acceptNotice, ['privacy_notice_version_id' => $notice->id])
        ->assertRedirect(route('hris.my-profile'));
    $this->post($submit, ['privacy_notice_version_id' => $notice->id])->assertRedirect(route('hris.my-profile'));
    $this->assertDatabaseHas('employee_privacy_notice_acceptances', [
        'employee_id' => $employee->id,
        'notice_version_id' => $notice->id,
    ]);
    expect($employee->fresh()->birth_date)->toBeNull()
        ->and(DB::table('employee_profile_revisions')->where('field', 'tin')->value('submitted'))->not->toContain('535313535');
    $this->assertDatabaseCount('employee_profile_revisions', 10);
    $this->actingAs($officer)->get($queue)->assertForbidden();
    $this->actingAs($head);
    $readQueue = function () use ($employee): array {
        $records = [];
        $this->get(route('hris.profile-review.index', ['employee_id' => $employee->id]))
            ->assertOk()->assertInertia(function (AssertableInertia $page) use (&$records): void {
                $records = collect($page->toArray()['props']['records'])->keyBy('field')->all();
            });

        return $records;
    };
    $records = $readQueue();
    expect($records['tin']['submitted'])->toBe('••••3535')->and($records['tin']['conflict'])->toBeTrue();
    $reveal = route('hris.profile-review.reveal', $records['tin']['id']);
    $this->actingAs($officer)->postJson($reveal, ['password' => 'password'])->assertForbidden();
    $this->actingAs($head)->postJson($reveal, ['password' => 'password'])->assertOk()->assertJsonPath('value', '535313535');
    $this->get($queue)->assertInertia(fn (AssertableInertia $page) => $page
        ->where('audit.data.0.action', 'employee.identifier_revealed')
        ->where('audit.data.0.details.revision_id', $records['tin']['id'])
        ->missing('audit.data.0.details.value'));
    $decide = fn (array $record, string $decision, array $extra = []) => $this->post(route('hris.profile-review.decide', $record['id']),
        $extra + ['decision' => $decision, 'password' => 'password', 'version' => $record['version']]);

    $decide($records['tin'], 'keep_existing', ['password' => 'wrong'])->assertSessionHasErrors('password');
    $raw = $employee->fresh()->getRawOriginal('tin');
    $decide($records['tin'], 'keep_existing')->assertSessionHasNoErrors()->assertRedirect($queue);
    expect($employee->fresh()->getRawOriginal('tin'))->toBe($raw);
    $this->assertDatabaseHas('employee_profile_revisions', ['field' => 'tin', 'status' => 'superseded']);
    $decide($records['birth_date'], 'return', ['reason' => 'Check the day.'])->assertSessionHasNoErrors();
    $this->actingAs($owner)->get(route('hris.my-profile'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('reviewFields.birth_date.reason', 'Check the day.')
            ->where('privacyNotice.content', 'HRMO personnel notice.')
            ->where('notifications.items.0.title', 'Profile changes returned')
            ->where('notifications.items.0.message', 'HR returned one or more fields. Open My HR Profile to review the requested changes.'));
    $returned = $owner->notifications()->where('title', 'Profile changes returned')->sole();
    $this->post(route('notifications.read', $returned))->assertStatus(303);
    expect($returned->fresh()->is_read)->toBeTrue();
    $this->patchJson($save, ['birth_date' => '1990-01-03'])->assertNoContent();
    $this->post($submit, ['privacy_notice_version_id' => $notice->id])->assertSessionHasNoErrors();
    $this->actingAs($head);
    foreach ($readQueue() as $record) {
        $decide($record, 'use_submitted')->assertSessionHasNoErrors()->assertRedirect($queue);
    }
    expect($employee->fresh()->birth_date->toDateString())->toBe('1990-01-03')
        ->and($employee->fresh()->civil_service_eligibility)->toBe('Reviewed eligibility')
        ->and($employee->fresh()->gsis_bp_number)->toBeNull();
    $this->assertDatabaseHas('audit_logs', ['action' => 'employee.profile_approved', 'model_id' => $employee->id]);
    expect(EmployeeProfileRevision::query()->where('field', 'gsis_bp_number')->sole()->resolved['not_applicable'])->toBeTrue();
});

test('HRMO Head can save multiple profile review decisions together', function () {
    $this->withoutVite();
    $employee = Employee::factory()->create(['birth_date' => null, 'tin' => null]);
    $owner = User::factory()->for($employee)->create([
        'role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id,
    ]);
    $head = User::factory()->create([
        'role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id,
    ]);
    $birthDate = EmployeeProfileRevision::query()->create([
        'employee_id' => $employee->id,
        'field' => 'birth_date',
        'status' => 'submitted',
        'submitted' => ['value' => '1990-04-03', 'detail' => null, 'not_applicable' => false],
        'submitted_by' => $owner->id,
    ]);
    $tin = EmployeeProfileRevision::query()->create([
        'employee_id' => $employee->id,
        'field' => 'tin',
        'status' => 'submitted',
        'submitted' => ['value' => '123456789', 'detail' => null, 'not_applicable' => false],
        'submitted_by' => $owner->id,
    ]);
    $records = [];
    $this->actingAs($head)->get(route('hris.profile-review.index', ['employee_id' => $employee->id]))
        ->assertOk()->assertInertia(function (AssertableInertia $page) use (&$records, $employee): void {
            $page->where('selectedEmployee.id', $employee->id)
                ->where('employees.data.0.pendingCount', 2);
            $records = collect($page->toArray()['props']['records'])->keyBy('id')->all();
        });

    $decisions = [
        ['revision_id' => $birthDate->id, 'decision' => 'use_submitted', 'version' => $records[$birthDate->id]['version']],
        ['revision_id' => $tin->id, 'decision' => 'use_submitted', 'version' => str_repeat('0', 64)],
    ];
    $batch = route('hris.profile-review.batch');
    $this->post($batch, ['decisions' => $decisions, 'password' => 'password'])->assertStatus(409);
    expect($birthDate->fresh()->status)->toBe('submitted')
        ->and($tin->fresh()->status)->toBe('submitted');

    $decisions[1]['version'] = $records[$tin->id]['version'];
    $this->post($batch, ['decisions' => $decisions, 'password' => 'password'])
        ->assertRedirect(route('hris.profile-review.index'));
    expect($birthDate->fresh()->status)->toBe('approved')
        ->and($tin->fresh()->status)->toBe('approved')
        ->and($employee->fresh()->birth_date->toDateString())->toBe('1990-04-03')
        ->and($employee->fresh()->tin)->toBe('123456789');
});

test('profile review lists employees and keeps every employee field together across pagination', function () {
    $this->withoutVite();
    $head = User::factory()->create([
        'role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id,
    ]);

    for ($index = 0; $index < 21; $index++) {
        $employee = Employee::factory()->create(['employee_number' => sprintf('REVIEW-%02d', $index)]);
        $owner = User::factory()->for($employee)->create([
            'role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id,
        ]);
        foreach ($index === 0 ? ['birth_date', 'tin'] : ['birth_date'] as $field) {
            EmployeeProfileRevision::query()->create([
                'employee_id' => $employee->id,
                'field' => $field,
                'status' => 'submitted',
                'submitted' => ['value' => $field === 'birth_date' ? '1990-04-03' : '123456789', 'detail' => null, 'not_applicable' => false],
                'submitted_by' => $owner->id,
            ]);
        }
    }

    $index = route('hris.profile-review.index');
    $this->actingAs($head)->get($index)->assertOk()->assertInertia(function (AssertableInertia $page): void {
        $page->where('selectedEmployee', null)
            ->has('employees.data', 20)
            ->where('employees.data', fn ($employees) => collect($employees)->contains('pendingCount', 2))
            ->where('employees.next_page_url', fn ($url) => is_string($url))
            ->where('records', []);
    });
    $this->get(route('hris.profile-review.index', ['page' => 2]))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->has('employees.data', 1));
});

test('employees must accept the current privacy notice version and HRMO Head can edit eligibility options', function () {
    $this->withoutVite();
    $employee = Employee::factory()->create();
    $owner = User::factory()->for($employee)->create([
        'role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id,
    ]);
    $head = User::factory()->create([
        'role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id,
    ]);
    $settings = route('hris.profile-review.settings');
    $submit = route('hris.my-profile.submit');
    $acceptNotice = route('hris.my-profile.privacy-notice');
    $base = [
        'na_fields' => [],
        'eligibilities' => ['None', 'Professional', 'Other'],
    ];

    $this->actingAs($head)->put($settings, $base + ['privacy_notice' => 'Notice version one.'])
        ->assertSessionHasNoErrors();
    $first = EmployeePrivacyNoticeVersion::query()->where('version', 1)->firstOrFail();
    $this->actingAs($owner)->post($acceptNotice, ['privacy_notice_version_id' => $first->id])
        ->assertRedirect(route('hris.my-profile'));
    $this->assertDatabaseHas('employee_privacy_notice_acceptances', [
        'employee_id' => $employee->id,
        'notice_version_id' => $first->id,
    ]);

    $this->actingAs($head)->put($settings, $base + ['privacy_notice' => 'Notice version two.'])
        ->assertSessionHasNoErrors();
    $second = EmployeePrivacyNoticeVersion::query()->where('version', 2)->firstOrFail();
    $this->actingAs($owner)->post($submit, ['privacy_notice_version_id' => $first->id])
        ->assertSessionHasErrors('privacy_notice_version_id');
    $this->post($acceptNotice, ['privacy_notice_version_id' => $second->id])
        ->assertRedirect(route('hris.my-profile'));

    $this->assertDatabaseCount('employee_privacy_notice_versions', 2);
    $this->assertDatabaseCount('employee_privacy_notice_acceptances', 2);
    $this->assertDatabaseHas('system_settings', [
        'key' => 'employee_profile.eligibilities',
        'value' => json_encode($base['eligibilities']),
    ]);
});

test('HRMO Head can publish privacy notice versions from the dedicated settings page', function () {
    $this->withoutVite();
    $head = User::factory()->create([
        'role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id,
    ]);
    $officer = User::factory()->create([
        'role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id,
    ]);
    $page = route('hris.profile-review.privacy-notice');
    $update = route('hris.profile-review.privacy-notice.update');

    $this->actingAs($officer)->get($page)->assertForbidden();
    $this->actingAs($head)->get($page)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('hris/privacy-notice-settings')
        ->where('notice.version', null)
        ->where('allowDevelopmentPlaceholder', true));

    $this->put($update, ['privacy_notice' => 'DPO-approved notice text.'])
        ->assertSessionHasNoErrors()->assertRedirect($page);
    $this->put($update, ['privacy_notice' => 'DPO-approved notice text.'])
        ->assertSessionHasNoErrors()->assertRedirect($page);
    $this->assertDatabaseCount('employee_privacy_notice_versions', 1);
    $this->assertDatabaseHas('employee_privacy_notice_versions', [
        'version' => 1,
        'content' => 'DPO-approved notice text.',
        'created_by' => $head->id,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'employee.privacy_notice_version_created',
        'user_id' => $head->id,
    ]);

    $this->put($update, ['privacy_notice' => 'Updated approved notice text.'])
        ->assertSessionHasNoErrors()->assertRedirect($page);
    $this->assertDatabaseCount('employee_privacy_notice_versions', 2);
});

test('eligibility settings must preserve None and Other and reject duplicate options', function () {
    $head = User::factory()->create([
        'role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id,
    ]);
    $settings = route('hris.profile-review.settings');

    $this->actingAs($head)->put($settings, [
        'na_fields' => [],
        'eligibilities' => ['Professional', 'Other'],
    ])->assertSessionHasErrors('eligibilities');
    $this->put($settings, [
        'na_fields' => [],
        'eligibilities' => ['None', 'Professional', 'professional', 'Other'],
    ])->assertSessionHasErrors('eligibilities');
    $this->put($settings, ['eligibilities' => ['None', ' ', 'Other']])
        ->assertSessionHasErrors('eligibilities.1');
    $this->put($settings, ['na_fields' => ['active' => ['gsis_bp_number']]])
        ->assertSessionHasNoErrors();
    $this->put($settings, ['eligibilities' => ['Other', 'Zulu', 'None', 'alpha']])
        ->assertSessionHasNoErrors();
    $this->get(route('hris.profile-review.index'))->assertInertia(fn ($page) => $page
        ->where('settings.eligibilities', ['None', 'alpha', 'Zulu', 'Other'])
        ->where('settings.na_fields.active', ['gsis_bp_number']));
    $this->put($settings, ['privacy_notice' => 'An updated privacy notice.'])->assertSessionHasNoErrors();
    $this->get(route('hris.profile-review.index', ['audit_filter' => 'versions']))
        ->assertInertia(fn ($page) => $page->where('auditFilter', 'versions')
            ->has('audit.data', 1)
            ->where('audit.data.0.action', 'employee.privacy_notice_version_created')
            ->where('audit.data.0.details.notice_version', 1));
});
