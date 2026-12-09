<?php

use App\Attendance\Models\DepartmentSchedule;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('schedule drafts require independent HRMO Head approval and a current impact preview', function () {
    $this->withoutVite();
    $this->travelTo(now()->setDate(2026, 11, 25));
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $head = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create(['biometric_id' => 15, 'profile_review_status' => 'approved']);
    $worker = User::factory()->for($employee)->create(['role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id]);
    $department = "/hris/attendance/department-schedules/{$employee->department_id}";
    $override = "/hris/attendance/employee-overrides/{$employee->id}";
    $day = "/hris/attendance/employees/{$employee->id}/days/2026-11-24";
    $schedule = [
        'am_in' => '08:00', 'am_out' => '12:00', 'pm_in' => '13:00', 'pm_out' => '17:00',
        'grace_minutes' => 0, 'crosses_midnight' => false, 'effective_from' => '2026-11-24',
    ];

    $this->actingAs($worker)->getJson($department)->assertForbidden();
    $this->postJson($department, $schedule)->assertForbidden();
    $this->actingAs($hr)->post('/hris/attendance/logs', [
        'file' => UploadedFile::fake()->createWithContent('morning.dat', "15\t2026-11-24 08:10:00\t1\t3\t1\t0\n15\t2026-11-24 08:11:00\t1\t0\t1\t0\n"),
    ])->assertRedirect();
    $this->getJson($day)->assertOk()->assertJsonPath('status', 'no_schedule');
    $this->postJson($department, array_replace($schedule, ['pm_out' => '11:00']))->assertUnprocessable();

    $draft = $this->postJson($department, $schedule)->assertCreated()->json('id');
    $path = "$department/drafts/$draft";
    $this->getJson($department)->assertJsonCount(0, 'published')->assertJsonPath('drafts.0.id', $draft);
    $this->getJson($day)->assertJsonPath('status', 'no_schedule');
    $this->actingAs($head)->postJson("$path/publish")->assertUnprocessable();
    $preview = $this->getJson("$path/preview")->assertOk()
        ->assertJsonPath('employees_in_scope', 1)
        ->assertJsonPath('days_changed', 1)
        ->assertJsonPath('examples.0.before.status', 'no_schedule')
        ->assertJsonPath('examples.0.after.am_in_at', '2026-11-24 08:10:00')
        ->assertJsonPath('examples.0.after.late_minutes_am', 10)->json('preview');
    expect(DepartmentSchedule::query()->count())->toBe(0);
    $this->assertDatabaseHas('attendance_daily', ['employee_id' => $employee->id, 'status' => 'no_schedule']);

    $this->actingAs($hr)->postJson("$path/publish", ['preview' => $preview])->assertForbidden();
    $this->post('/hris/attendance/logs', [
        'file' => UploadedFile::fake()->createWithContent('lunch.dat', "15\t2026-11-24 12:00:00\t1\t0\t1\t0\n"),
    ])->assertRedirect();
    $this->actingAs($head)->postJson("$path/publish", ['preview' => $preview])->assertConflict();
    expect(DepartmentSchedule::query()->count())->toBe(0);
    $preview = $this->getJson("$path/preview")->assertOk()->json('preview');
    $this->postJson("$path/publish", ['preview' => $preview])->assertNoContent();
    $this->postJson("$path/publish", ['preview' => $preview])->assertConflict();
    $id = DepartmentSchedule::query()->sole()->id;
    $this->getJson($department)->assertJsonPath('published.0.id', $id)->assertJsonCount(0, 'drafts');
    $this->get('/hris/departments')->assertInertia(fn ($page) => $page
        ->where('canManageSchedules', true)
        ->where('records.data', fn ($rows) => collect($rows)->firstWhere('id', $employee->department_id)['work_schedule'] === '08:00-12:00 / 13:00-17:00'));
    $this->get('/hris/employees')->assertInertia(fn ($page) => $page
        ->where('records.data.0.work_schedule', 'From '.$employee->department->name));
    $this->assertDatabaseHas('attendance_daily', ['employee_id' => $employee->id, 'schedule_id' => $id, 'late_minutes_am' => 10]);
    $this->getJson($day)->assertOk()->assertJsonPath('schedule_source', 'department')
        ->assertJsonPath('punches.0.raw_status', 3)->assertJsonPath('punches.0.slot', 'am_in')
        ->assertJsonPath('punches.1.merged_duplicate', true)->assertJsonPath('punches.1.slot', null);

    $publish = function (string $base, int $draftId) use ($head, $hr): void {
        $path = "$base/drafts/$draftId";
        $preview = $this->actingAs($head)->getJson("$path/preview")->assertOk()->json('preview');
        $this->postJson("$path/publish", ['preview' => $preview])->assertNoContent();
        $this->actingAs($hr);
    };
    $draft = $this->actingAs($hr)->postJson($override, $schedule + ['reason' => 'Temporary schedule'])->assertCreated()->json('id');
    $publish($override, $draft);
    $oid = $this->getJson($override)->json('published.0.id');
    $stale = $this->deleteJson("$override/$oid")->assertCreated()->json('id');
    $draft = $this->putJson("$override/$oid", array_replace($schedule, ['grace_minutes' => 10, 'reason' => 'Approved grace']))->assertCreated()->json('id');
    $this->getJson($day)->assertJsonPath('late_minutes_am', 10);
    $publish($override, $draft);
    $this->getJson("$override/drafts/$stale/preview")->assertConflict();
    $this->deleteJson("$override/drafts/$stale")->assertNoContent();
    $this->getJson($day)->assertJsonPath('schedule_source', 'override')->assertJsonPath('late_minutes_am', 0);
    $this->get('/hris/employees')->assertInertia(fn ($page) => $page
        ->where('records.data.0.work_schedule', 'Override'));
    $audit = AuditLog::query()->where('action', 'attendance.schedule.updated')->sole();
    expect(json_decode($audit->metadata, true)['old']['reason'])->toBe('Temporary schedule');
    expect(json_decode($audit->metadata, true)['new']['reason'])->toBe('Approved grace');
    $draft = $this->deleteJson("$override/$oid")->assertCreated()->json('id');
    $publish($override, $draft);
    $this->assertDatabaseHas('attendance_daily', ['employee_id' => $employee->id, 'schedule_source' => 'department', 'late_minutes_am' => 10]);
    $self = $this->actingAs($head)->deleteJson("$department/$id")->assertCreated()->json('id');
    $preview = $this->getJson("$department/drafts/$self/preview")->assertOk()->json('preview');
    $this->postJson("$department/drafts/$self/publish", ['preview' => $preview])->assertForbidden();
    $this->deleteJson("$department/drafts/$self")->assertNoContent();
    $draft = $this->actingAs($hr)->deleteJson("$department/$id")->assertCreated()->json('id');
    $publish($department, $draft);
    expect(DepartmentSchedule::query()->count())->toBe(0);
    $this->getJson($day)->assertJsonPath('status', 'no_schedule')->assertJsonPath('schedule_source', null);
});
