<?php

use App\Attendance\Models\AttendanceDaily;
use App\Attendance\Models\DepartmentSchedule;
use App\Attendance\Services\AttendanceLogParser;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\AttendanceImport;
use App\Models\AttendancePunch;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('attendance uses current Bio IDs before the history table is deployed', function () {
    $actor = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create();
    $employee->forceFill(['biometric_id' => 15])->save();
    Schema::shouldReceive('hasTable')->with('attendance_biometric_links')->andReturnFalse();

    $this->actingAs($actor)->post('/hris/attendance/logs', [
        'file' => UploadedFile::fake()->createWithContent('legacy.dat', "15\t2026-11-10 08:00:00\t1\t0\t1\t0\n17\t2026-11-10 08:00:00\t1\t0\t1\t0\n"),
    ])->assertSessionHasNoErrors();

    expect(AttendancePunch::query()->ownedBy($employee->id)->count())->toBe(1)
        ->and(AttendancePunch::query()->unassigned()->count())->toBe(1);
    $this->get('/hris/attendance?month=2026-11')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('unlinkedMachineIds', 1));
});

test('attendance log preview resolves linked machine IDs through the employee directory', function () {
    Employee::factory()->create(['biometric_id' => 15]);
    $file = UploadedFile::fake()->createWithContent(
        'preview.dat',
        "15\t2026-11-10 08:00:00\t1\t0\t1\t0\n17\t2026-11-10 09:00:00\t1\t0\t1\t0\n",
    );

    $preview = app(AttendanceLogParser::class)->preview($file);

    expect($preview['machine_ids'])->toBe([15, 17])
        ->and($preview['unlinked_ids'])->toBe([17]);
});

test('attendance log uploads reject malformed rows and skip repeated punches on re-upload', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $url = '/hris/attendance/logs';
    $file = "     15\t2026-10-19 12:00:00\t1\t2\t1\t0\r\n\r\n15\t2026-10-19 07:10:00\t1\t0\t1\t0\r\n7\t2026-10-18 17:00:00\t0\t1\t2\t3\r\n15\t2026-02-30 07:00:00\t1\t0\t1\t0\r\nx\t2026-10-19 07:00:00\t1\t0\t1\t0\r\n";
    $this->actingAs($hr)->post($url, [
        'file' => UploadedFile::fake()->createWithContent('attlog.dat', $file),
    ])->assertSessionHasNoErrors()->assertRedirect();
    $batch = AttendanceImport::query()->sole();
    expect($batch->total_lines)->toBe(5)
        ->and($batch->inserted_count)->toBe(3)
        ->and($batch->invalid_count)->toBe(2)
        ->and(array_column($batch->invalid_lines, 'line'))->toBe([5, 6]);
    $this->assertDatabaseHas('attendance_punches', [
        'biometric_id' => 15, 'punched_at' => '2026-10-19 12:00:00',
        'machine_user_id' => 15, 'device_id' => 1, 'punch_state' => 2, 'verify_mode' => 1,
        'raw_3' => 1, 'raw_4' => 2, 'raw_5' => 1, 'raw_6' => 0,
    ]);
    $this->assertDatabaseHas('audit_logs', ['user_id' => $hr->id, 'action' => 'attendance.logs_imported', 'model_id' => $batch->id]);
    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('latestImport.message', '3 new punches were added. 2 lines could not be read.')
        ->where('latestImport.total_lines', 5));

    $this->post($url, [
        'file' => UploadedFile::fake()->createWithContent('renamed.dat', $file),
        'confirm' => true,
    ])->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('attendance_imports', ['file_name' => 'renamed.dat', 'inserted_count' => 0, 'duplicate_count' => 3]);
    expect(AttendanceImport::query()->where('file_name', 'renamed.dat')->firstOrFail()->recompute_summary)
        ->toBe(['employees_affected' => 0, 'unlinked_machine_ids' => [15, 7], 'coverage' => ['from' => '2026-10-18', 'to' => '2026-10-19'],
            'date_range' => ['from' => '2026-10-18', 'to' => '2026-10-19']]);
    $this->assertDatabaseCount('attendance_punches', 3);
    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('latestImport.message', 'No new punches were added. 3 lines were already imported and 2 could not be read.')
        ->has('groups.data', 2));

    $this->post($url, [
        'file' => UploadedFile::fake()->createWithContent('overlap.dat', "15\t2026-10-19 12:00:00\t1\t2\t1\t0\n15\t2026-10-20 17:00:00\t0\t1\t2\t3\n"),
        'confirm' => true,
    ])->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('attendance_imports', ['file_name' => 'overlap.dat', 'inserted_count' => 1, 'duplicate_count' => 1]);
    $this->assertDatabaseCount('attendance_punches', 4);
    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('latestImport.message', '1 new punch was added. 1 line was already imported.'));
    $this->post($url, [
        'file' => UploadedFile::fake()->createWithContent('duplicate-only.txt', "15\t2026-10-19 12:00:00\t1\t2\t1\t0\n15\t2026-10-20 17:00:00\t0\t1\t2\t3\n"),
    ])->assertSessionHasNoErrors()->assertRedirect($url);

    $this->get($url.'?unassigned=1&biometric_id=15')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('hris/import-attendance-logs')
        ->where('latestImport.message', 'No new punches were added. All 2 lines were already imported earlier.')
        ->where('unlinkedCount', 2)
        ->has('groups.data', 2)
        ->where('groups.data.0.biometric_id', 7)
        ->where('groups.data.1.biometric_id', 15)
        ->where('groups.data.1.punch_count', 3)
        ->where('punches.data.0.punched_at', '2026-10-19 07:10:00')
        ->where('punches.data.1.punched_at', '2026-10-19 12:00:00')
        ->where('punches.data.2.punched_at', '2026-10-20 17:00:00'));

    app()->setLocale('fil');
    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('attendanceLocale', 'fil')->where('attendanceCopy.month', 'Buwan')
        ->where('latestImport.message', 'Walang bagong tala na idinagdag. Na-import na dati ang lahat ng 2 linya.'));
});

test('an import retains counts and details for unlinked device user zero', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $url = '/hris/attendance/logs';
    $this->actingAs($hr)->post($url, [
        'file' => UploadedFile::fake()->createWithContent('zero.dat', "0\t2026-10-19 08:00:00\t1\t0\t1\t0\n"),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->get($url.'?unassigned=1&biometric_id=0')->assertInertia(fn (Assert $page) => $page
        ->has('groups.data', 1)
        ->where('groups.data.0.biometric_id', 0)
        ->where('groups.data.0.punch_count', 1)
        ->where('groups.data.0.unlinked_count', 1)
        ->where('punches.data.0.punched_at', '2026-10-19 08:00:00'));
});

test('an overnight out punch imported separately recomputes the shift start date', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create(['biometric_id' => 15]);
    $schedule = DepartmentSchedule::query()->create([
        'department_id' => $employee->department_id,
        'am_in' => '20:00:00',
        'am_out' => '23:00:00',
        'pm_in' => '00:00:00',
        'pm_out' => '04:00:00',
        'crosses_midnight' => true,
        'effective_from' => '2026-11-24',
    ]);
    $url = '/hris/attendance/logs';
    $firstFile = "15\t2026-11-24 20:00:00\t1\t3\t1\t0\n15\t2026-11-24 23:00:00\t1\t0\t1\t0\n15\t2026-11-25 00:00:00\t1\t1\t1\t0\n";
    $this->actingAs($hr)->post($url, [
        'file' => UploadedFile::fake()->createWithContent('night-start.dat', $firstFile),
    ])->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('attendance_daily', ['employee_id' => $employee->id, 'status' => 'incomplete']);

    $this->post($url, [
        'file' => UploadedFile::fake()->createWithContent('night-end.dat', "15\t2026-11-25 04:00:00\t1\t2\t1\t0\n"),
    ])->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('attendance_daily', [
        'employee_id' => $employee->id, 'work_date' => '2026-11-24', 'status' => 'complete',
    ]);
    $this->artisan('attendance:recompute', [
        '--employee' => $employee->id,
        '--from' => '2026-11-24',
        '--to' => '2026-11-24',
    ])->assertSuccessful();

    $this->assertDatabaseCount('attendance_daily', 1);
    $this->assertDatabaseHas('attendance_daily', [
        'employee_id' => $employee->id,
        'work_date' => '2026-11-24',
        'status' => 'complete',
        'pm_out_at' => '2026-11-25 04:00:00',
        'schedule_id' => $schedule->id,
    ]);
    $this->assertDatabaseHas('attendance_punches', [
        'machine_id' => 15, 'punched_at' => '2026-11-25 04:00:00', 'raw_status' => 2, 'derived_slot' => null,
    ]);
    $this->get('/hris/attendance/daily-punches?start_date=2026-11-24&end_date=2026-11-24')
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.punches.3.punched_at', '2026-11-25 04:00:00')
            ->where('rows.data.0.punches.3.derived_slot', 'PM_OUT'));
    $this->get('/hris/attendance/daily-punches?start_date=2026-11-25&end_date=2026-11-25')
        ->assertInertia(fn (Assert $page) => $page->has('rows.data', 0));
    expect(AttendanceImport::query()->where('file_name', 'night-end.dat')->firstOrFail()->recompute_summary)
        ->toBe(['employees_affected' => 1, 'unlinked_machine_ids' => [], 'coverage' => ['from' => '2026-11-25', 'to' => '2026-11-25'],
            'date_range' => ['from' => '2026-11-24', 'to' => '2026-11-25']]);
});

test('attendance log list can filter assigned biometric IDs', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create(['biometric_id' => 15]);
    $batch = AttendanceImport::query()->create([
        'file_name' => 'assigned-test.dat',
        'uploaded_by' => $hr->id,
        'status' => 'completed',
    ]);
    foreach ([[15, '2026-10-19 08:00:00'], [16, '2026-10-19 09:00:00']] as [$id, $punchedAt]) {
        AttendancePunch::query()->create([
            'attendance_import_id' => $batch->id,
            'import_batch_id' => $batch->id,
            'biometric_id' => $id,
            'machine_user_id' => $id,
            'punched_at' => $punchedAt,
            'created_at' => now(),
        ]);
    }

    $this->actingAs($hr)
        ->get('/hris/attendance/logs?assigned=1')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('hris/import-attendance-logs')
            ->where('assigned', true)
            ->has('groups.data', 1)
            ->where('groups.data.0.biometric_id', 15)
            ->where('groups.data.0.employee_number', $employee->employee_number));
});

test('import month stays independent of file history and linking refreshes the monthly groups', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create(['first_name' => 'Iñigo', 'middle_name' => null, 'last_name' => 'Reyes', 'biometric_id' => null, 'suffix' => null]);
    $url = '/hris/attendance/logs';
    $this->actingAs($hr)->post($url, [
        'file' => UploadedFile::fake()->createWithContent('older.dat', "17\t2026-11-02 07:15:00\t1\t0\t1\t0\n"),
    ])->assertSessionHasNoErrors();
    $this->post($url, [
        'file' => UploadedFile::fake()->createWithContent('latest.dat', "18\t2026-10-02 07:15:00\t1\t0\t1\t0\n"),
    ])->assertSessionHasNoErrors();
    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('month', '2026-10')->where('latestImport.file_name', 'latest.dat')
        ->where('groups.data.0.biometric_id', 18)->where('unlinkedCount', 1)
        ->where('linkCandidates.0.id', $employee->id));
    $this->get($url.'?month=2026-11')->assertInertia(fn (Assert $page) => $page
        ->where('month', '2026-11')->where('latestImport.file_name', 'latest.dat')->where('groups.data.0.biometric_id', 17));
    $this->get($url.'?month=2026-09')->assertInertia(fn (Assert $page) => $page
        ->has('groups.data', 0)->where('unlinkedCount', 0));

    $return = $url.'?month=2026-10&unassigned=1';
    $this->from($return)->put("/hris/employees/{$employee->id}/biometric-id", ['biometric_id' => 18, 'effective_from' => '2026-10-01T00:00'])
        ->assertSessionHasNoErrors()->assertRedirect($return);
    $this->assertDatabaseHas('audit_logs', ['action' => 'employee.biometric_link_updated', 'model_id' => $employee->id]);
    $this->get($return)->assertInertia(fn (Assert $page) => $page
        ->reloadOnly(['groups', 'unlinkedCount', 'linkCandidates'], fn (Assert $partial) => $partial
            ->has('groups.data', 0)->where('unlinkedCount', 0)->has('linkCandidates', 0)));
    $this->get($url.'?month=2026-10&assigned=1&q=Reyes')->assertInertia(fn (Assert $page) => $page
        ->where('groups.data.0.name', 'Reyes, Iñigo')->where('groups.data.0.biometric_id', 18));
    $this->get($url.'?month=2026-10&q=18')->assertInertia(fn (Assert $page) => $page
        ->has('groups.data', 1)->where('groups.data.0.biometric_id', 18)->where('unlinkedCount', 0));
});

test('import acknowledgement survives tab changes and implicit month follows included punch data', function () {
    $this->withoutVite();
    $this->travelTo(now('Asia/Manila')->setDate(2026, 12, 2));
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $employee = User::factory()->for(Employee::factory()->state(['profile_review_status' => 'approved']))->create(['role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id]);
    $url = '/hris/attendance/logs';
    $before = AttendancePunch::query()->count();
    $this->actingAs($hr)->post($url, [
        'file' => UploadedFile::fake()->createWithContent('attendance.dat', "15\t2026-07-10 08:00:00\t1\t0\t1\t0\n16\t2026-11-10 08:00:00\t1\t0\t1\t0\n"),
    ])->assertRedirect();
    $batch = AttendanceImport::query()->sole();
    expect(AttendancePunch::query()->count())->toBe($before + 2);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('month', '2026-11')
        ->where('batch.id', $batch->id)->where('batch.acknowledged_at', null)->where('groups.data.0.biometric_id', 16));
    $this->get($url.'?month=2026-07')->assertInertia(fn (Assert $page) => $page
        ->where('month', '2026-07')->where('groups.data.0.biometric_id', 15));

    $acknowledge = "$url/{$batch->id}/acknowledgement";
    $this->actingAs($employee)->patch($acknowledge)->assertForbidden();
    $this->actingAs($hr)->patch($acknowledge, ['month' => '2026-07'])
        ->assertRedirect($url."?batch={$batch->id}&month=2026-07");
    expect($batch->refresh()->acknowledged_by)->toBe($hr->id);
    $confirmedAt = $batch->acknowledged_at;
    expect($confirmedAt)->not->toBeNull();
    $this->travel(1)->minute();
    $this->patch($acknowledge)->assertRedirect();
    $this->get('/hris/attendance')->assertOk();
    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('batch.id', $batch->id)->where('batch.acknowledged_at', $confirmedAt)->where('month', '2026-11'));
    expect(AttendancePunch::query()->count())->toBe($before + 2);
});

test('HR can exclude and restore an import without deleting source punches or manual attendance', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $head = User::factory()->for(Employee::factory()->state(['profile_review_status' => 'approved']))->create(['role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create(['date_hired' => '2020-01-01', 'biometric_id' => 15, 'biometric_locked' => true]);
    $otherEmployee = Employee::factory()->create(['date_hired' => '2020-01-01', 'biometric_id' => 16]);
    DepartmentSchedule::query()->create([
        'department_id' => $employee->department_id,
        'effective_from' => '2026-10-01',
        'am_in' => '08:00', 'am_out' => '12:00', 'pm_in' => '13:00', 'pm_out' => '17:00',
    ]);
    $manual = AttendanceRecord::factory()->for($employee)->create();
    $url = '/hris/attendance/logs';
    $file = "15\t2026-10-19 08:00:00\t1\t0\t1\t0\n16\t2026-10-19 08:00:00\t1\t0\t1\t0\n99\t2026-10-19 08:00:00\t1\t0\t1\t0\n";

    $this->actingAs($hr)->post($url, ['file' => UploadedFile::fake()->createWithContent('first.dat', $file), 'confirm' => true])->assertSessionHasNoErrors();
    $batch = AttendanceImport::query()->sole();
    $this->post($url, ['file' => UploadedFile::fake()->createWithContent('second.dat', "16\t2026-10-20 08:00:00\t1\t0\t1\t0\n"), 'confirm' => true])->assertSessionHasNoErrors();
    $this->get($url.'?batch='.$batch->id)->assertInertia(fn (Assert $page) => $page
        ->where('batch.id', $batch->id)
        ->where('month', null)
        ->has('groups.data', 3)
        ->where('groups.data.1.punch_count', 1));
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('groups.data.1.punch_count', 2));
    expect($employee->refresh()->biometric_status)->toBe('pending');
    $this->put("/hris/employees/{$employee->id}/biometric-id", ['biometric_id' => 15, 'verify_only' => true])->assertSessionHasNoErrors();
    $this->put("/hris/employees/{$otherEmployee->id}/biometric-id", ['biometric_id' => 16, 'verify_only' => true])->assertSessionHasNoErrors();

    $day = fn () => AttendanceDaily::query()
        ->where('employee_id', $employee->id)->whereDate('work_date', '2026-10-19')->sole();
    expect($day()->status)->toBe('incomplete');
    $checkUnlinked = function (int $count): void {
        $this->get('/hris/attendance?month=2026-10')->assertInertia(fn (Assert $page) => $page->where('unlinkedMachineIds', $count));
        $this->get('/hris/attendance/monthly-report?month=2026-10')
            ->assertInertia(fn (Assert $page) => $page->where('unlinkedIds', $count));
    };
    $checkUnlinked(1);

    $exclusionUrl = $url.'/'.$batch->id.'/exclusion';
    $summaryUrl = $url.'?batch='.$batch->id;
    $this->actingAs($head)->patch($exclusionUrl, ['excluded' => true])->assertForbidden();
    $this->actingAs($hr)->patch($exclusionUrl, ['excluded' => true, 'reason' => '  '])->assertSessionHasErrors('reason');
    $this->assertDatabaseHas('attendance_imports', ['id' => $batch->id, 'excluded_at' => null]);
    $this->patch($exclusionUrl, ['excluded' => true, 'reason' => 'Duplicate source file'])->assertRedirect($summaryUrl);
    expect($batch->refresh()->excluded_at)->not->toBeNull()
        ->and(AttendancePunch::query()->count())->toBe(4)
        ->and(AttendancePunch::query()->included()->count())->toBe(1)
        ->and($day()->status)->toBe('absent');
    $checkUnlinked(0);
    $this->get($summaryUrl)->assertInertia(fn (Assert $page) => $page
        ->where('completedBatches.1.id', $batch->id)
        ->where('completedBatches.1.excluded_at', $batch->excluded_at)
        ->has('groups.data', 3)
        ->where('groups.data.0.punch_count', 1));
    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->has('groups.data', 1)->where('groups.data.0.biometric_id', 16)->where('unlinkedCount', 0));
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.logs_excluded', 'model_id' => $batch->id]);

    $this->patch($exclusionUrl, ['excluded' => false])->assertSessionHasErrors('reason');
    $this->patch($exclusionUrl, ['excluded' => false, 'reason' => 'Source reviewed'])->assertRedirect($summaryUrl);
    expect($batch->refresh()->excluded_at)->toBeNull()
        ->and(AttendancePunch::query()->included()->count())->toBe(4)
        ->and($day()->status)->toBe('incomplete');
    $checkUnlinked(1);
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.logs_restored', 'model_id' => $batch->id]);
    $audit = AuditLog::query()->where('model_type', AttendanceImport::class)->where('model_id', $batch->id)
        ->whereIn('action', ['attendance.logs_excluded', 'attendance.logs_restored'])->orderBy('id')->get();
    expect($audit->map(fn (AuditLog $entry) => json_decode($entry->metadata, true)['reason'])->all())
        ->toBe(['Duplicate source file', 'Source reviewed']);
    $this->assertDatabaseHas('attendance_punches', ['biometric_id' => 16, 'punched_at' => '2026-10-20 08:00:00']);
    $this->assertDatabaseHas('attendance_records', ['id' => $manual->id]);
    expect($employee->refresh()->biometric_status)->toBe('verified')
        ->and($employee->biometric_verified_at)->not->toBeNull()
        ->and($employee->biometric_locked)->toBeTrue()
        ->and($otherEmployee->refresh()->biometric_status)->toBe('verified');

    $this->post($url, ['file' => UploadedFile::fake()->createWithContent('first.dat', $file), 'confirm' => true])->assertSessionHasNoErrors();
    expect($employee->refresh()->biometric_status)->toBe('verified');
});

test('correcting a wrong Bio ID uses already imported punches under the corrected number', function () {
    $head = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create(['date_hired' => '2020-01-01']);
    $url = "/hris/employees/{$employee->id}/biometric-id";
    $this->actingAs($head)->put($url, ['biometric_id' => 15, 'effective_from' => '2026-10-19T00:00'])->assertSessionHasNoErrors();
    $this->post('/hris/attendance/logs', [
        'file' => UploadedFile::fake()->createWithContent('correction.dat', "15\t2026-10-19 08:00:00\t1\t0\t1\t0\n16\t2026-10-19 08:05:00\t1\t0\t1\t0\n"),
    ])->assertSessionHasNoErrors();

    $this->put($url, ['biometric_id' => 15, 'verify_only' => true])->assertSessionHasNoErrors();
    expect($employee->refresh()->biometric_status)->toBe('verified');
    $this->put($url, ['biometric_id' => '00015'])->assertSessionHasNoErrors();
    expect($employee->refresh()->biometric_status)->toBe('verified');
    $this->put($url, ['biometric_id' => 16, 'correct_existing_link' => true])->assertSessionHasErrors('password');
    $this->put($url, ['biometric_id' => 16, 'correct_existing_link' => true, 'password' => 'password'])->assertSessionHasNoErrors();
    expect($employee->refresh()->biometric_id)->toBe(16)
        ->and($employee->biometric_status)->toBe('pending')
        ->and($employee->biometric_note)->toBeNull()
        ->and($employee->biometric_verified_at)->toBeNull()
        ->and(AttendancePunch::query()->ownedBy($employee->id)->pluck('biometric_id')->all())->toBe([16])
        ->and(AttendancePunch::query()->orderBy('biometric_id')->pluck('biometric_id')->all())->toBe([15, 16]);
    $this->getJson("/hris/attendance/dtr/{$employee->id}?month=2026-10")->assertOk()
        ->assertJsonPath('punchTimes.19', ['08:05:00']);
});

test('saving or correcting an employee biometric ID links historical and future punches without rewriting them', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create(['date_hired' => '2020-01-01']);
    $other = Employee::factory()->create();
    $url = '/hris/attendance/logs';
    $linkUrl = "/hris/employees/{$employee->id}/biometric-id";
    $lockUrl = $linkUrl.'/lock';
    $dtr = "/hris/attendance/dtr/{$employee->id}";
    $file = " 15\t2026-10-19 17:10:00\t1\t1\t1\t0\n15\t2026-10-19 12:03:00\t1\t2\t1\t0\n15\t2026-10-19 07:56:00\t1\t0\t1\t0\n15\t2026-10-19 12:58:00\t1\t3\t1\t0\n";

    $this->actingAs($hr)->post($url, ['file' => UploadedFile::fake()->createWithContent('first.dat', $file), 'confirm' => true])
        ->assertSessionHasNoErrors()->assertRedirect();
    expect(AttendancePunch::query()->unassigned()->count())->toBe(4);
    $this->get('/hris/employees')->assertInertia(fn (Assert $page) => $page
        ->where('canLinkBiometricIds', true)
        ->where('records.data.0.biometric_id', null)
        ->where('records.data.0.biometric_locked', false));

    $this->from('/hris/employees')->patch($lockUrl, ['locked' => true])->assertSessionHasErrors('locked');
    $this->from('/hris/employees')->put($linkUrl, ['biometric_id' => '00015', 'effective_from' => '2026-10-19T00:00'])->assertRedirect('/hris/employees');
    expect($employee->refresh()->biometric_status)->toBe('pending')
        ->and($employee->biometric_note)->toBeNull();
    $this->put($linkUrl, ['biometric_id' => 15, 'verify_only' => true])->assertSessionHasNoErrors();
    expect($employee->refresh()->biometric_id)->toBe(15)
        ->and($employee->biometric_status)->toBe('verified')
        ->and($employee->biometric_verified_by)->toBe($hr->id)
        ->and($employee->biometric_note)->toBe('employee_matching_logs')
        ->and($employee->attendancePunches()->count())->toBe(4)
        ->and(AttendancePunch::query()->unassigned()->count())->toBe(0);
    $this->assertDatabaseHas('audit_logs', ['user_id' => $hr->id, 'action' => 'employee.biometric_link_updated', 'model_id' => $employee->id]);
    $this->getJson($dtr)->assertOk()
        ->assertJsonPath('month', '2026-10')
        ->assertJsonPath('records.19', [
            'amIn' => '07:56', 'amOut' => '12:03', 'pmIn' => '12:58', 'pmOut' => '17:10',
            'slotTimes' => ['amIn' => '07:56:00', 'amOut' => '12:03:00', 'pmIn' => '12:58:00', 'pmOut' => '17:10:00'],
            'remarks' => null, 'remarkLabels' => [], 'source' => null,
        ]);

    $this->from('/hris/employees')->patch($lockUrl, ['locked' => true])
        ->assertRedirect('/hris/employees')->assertSessionHasNoErrors();
    expect($employee->refresh()->biometric_locked)->toBeTrue();
    foreach ([16, null] as $id) {
        $this->from('/hris/employees')->put($linkUrl, ['biometric_id' => $id])->assertSessionHasErrors('biometric_id');
    }
    expect($employee->refresh()->biometric_id)->toBe(15);
    $this->assertDatabaseHas('audit_logs', ['user_id' => $hr->id, 'action' => 'employee.biometric_link_locked', 'model_id' => $employee->id]);

    $this->from('/hris/employees')->put("/hris/employees/{$other->id}/biometric-id", ['biometric_id' => 15])
        ->assertSessionHasErrors(['biometric_conflict_id' => '15']);
    expect($other->refresh()->biometric_id)->toBeNull();

    $this->post($url, ['file' => UploadedFile::fake()->createWithContent('future.dat', "15\t2026-10-20 08:00:00\t1\t0\t1\t0\n"), 'confirm' => true])
        ->assertSessionHasNoErrors()->assertRedirect();
    expect($employee->refresh()->biometric_status)->toBe('verified')
        ->and($employee->biometric_locked)->toBeTrue()
        ->and($employee->biometric_verified_by)->toBe($hr->id)
        ->and($employee->biometric_note)->toBe('employee_matching_logs')
        ->and($employee->attendancePunches()->count())->toBe(5);
    $this->getJson($dtr)->assertJsonPath('records.20.remarks', null)
        ->assertJsonPath('punchProblems.20', true)
        ->assertJsonPath('punchTimes.20', ['08:00:00']);

    $this->from('/hris/employees')->patch($lockUrl, ['locked' => false])
        ->assertRedirect('/hris/employees')->assertSessionHasNoErrors();
    expect($employee->refresh()->biometric_locked)->toBeFalse();
    $this->assertDatabaseHas('audit_logs', ['user_id' => $hr->id, 'action' => 'employee.biometric_link_unlocked', 'model_id' => $employee->id]);
    $head = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id]);
    $cutoff = '2026-10-21T00:00';
    $this->put($linkUrl, ['biometric_id' => null, 'previous_effective_to' => $cutoff])->assertForbidden();
    $this->actingAs($head)->from('/hris/employees')->put($linkUrl, [
        'biometric_id' => null, 'previous_effective_to' => $cutoff, 'password' => 'password',
    ])->assertRedirect('/hris/employees')->assertSessionHasNoErrors();
    expect($employee->refresh()->biometric_id)->toBeNull()
        ->and(AttendancePunch::query()->unassigned()->count())->toBe(0)
        ->and(AttendancePunch::query()->ownedBy($employee->id)->count())->toBe(5);

    $otherLink = "/hris/employees/{$other->id}/biometric-id";
    $this->put($otherLink, ['biometric_id' => 15, 'effective_from' => '2026-10-20T00:00'])->assertSessionHasErrors('biometric_id');
    $this->put($otherLink, ['biometric_id' => 15, 'effective_from' => $cutoff])->assertSessionHasNoErrors();
    expect(AttendancePunch::query()->ownedBy($other->id)->count())->toBe(0)
        ->and(AttendancePunch::query()->ownedBy($employee->id)->count())->toBe(5);
    $this->post($url, ['file' => UploadedFile::fake()->createWithContent('after-transfer.dat', "15\t2026-10-21 08:00:00\t1\t0\t1\t0\n"), 'confirm' => true])
        ->assertSessionHasNoErrors();
    expect(AttendancePunch::query()->ownedBy($other->id)->count())->toBe(1)
        ->and(AttendancePunch::query()->ownedBy($employee->id)->count())->toBe(5);
    $this->getJson($dtr.'?month=2026-10')->assertJsonPath('punchTimes.20', ['08:00:00']);
    $this->getJson("/hris/attendance/dtr/{$other->id}?month=2026-10")
        ->assertJsonMissingPath('punchTimes.20')->assertJsonPath('punchTimes.21', ['08:00:00']);
    $this->get('/hris/attendance/daily-punches?start_date=2026-10-20&end_date=2026-10-21&employee='.$other->id)
        ->assertInertia(fn (Assert $page) => $page->has('rows.data', 1)
            ->where('rows.data.0.date', '2026-10-21')->where('rows.data.0.employee_id', $other->id));
    $this->assertDatabaseCount('attendance_punches', 6);
});

test('a cleared biometric ID ends today and the same employee can save a replacement', function () {
    $this->travelTo(Carbon::parse('2026-12-17 14:00:00', 'Asia/Manila'));
    $head = User::factory()->create(['role_id' => Role::query()->where('name', 'HRMO Head')->value('id')]);
    $employee = Employee::factory()->create(['employee_number' => '29091', 'biometric_id' => 2]);
    $employee->biometricLinks()->create(['biometric_id' => 2, 'effective_from' => '2026-12-05 00:00:00']);
    $url = "/hris/employees/{$employee->id}/biometric-id";

    $this->actingAs($head)->from('/hris/employees')->put($url, ['biometric_id' => null, 'password' => 'password'])
        ->assertSessionHasNoErrors();
    $this->put($url, ['biometric_id' => 5])->assertSessionHasNoErrors();

    expect($employee->refresh()->biometric_id)->toBe(5)
        ->and($employee->biometric_status)->toBe('pending')
        ->and($employee->biometricLinks()->where('biometric_id', 2)->sole()->effective_to?->toDateTimeString())->toBe('2026-12-17 14:00:00')
        ->and($employee->biometricLinks()->where('biometric_id', 5)->sole()->effective_from?->toDateTimeString())->toBe('2026-12-17 14:00:00');

    $audits = AuditLog::query()->where('model_type', Employee::class)->where('model_id', $employee->id)
        ->where('action', 'employee.biometric_link_updated')->orderBy('id')->pluck('metadata')
        ->map(fn (string $metadata) => json_decode($metadata, true))->all();
    expect($audits[0])->toMatchArray(['operation' => 'remove', 'previous_effective_to' => '2026-12-17 14:00:00'])
        ->and($audits[1])->toMatchArray(['operation' => 'assign', 'new' => 5, 'effective_from' => '2026-12-17 14:00:00']);

    $this->getJson($url.'/history')->assertOk()->assertJsonCount(2)
        ->assertJsonPath('0.biometric_id', 2)->assertJsonPath('0.to', '2026-12-17T14:00:00')->assertJsonPath('0.closed_by', $head->name)
        ->assertJsonPath('1.biometric_id', 5)->assertJsonPath('1.to', null)->assertJsonPath('1.recorder', $head->name);
});

test('a blank start in import linking does not overlap an ended link belonging to another employee', function () {
    $this->travelTo(Carbon::parse('2026-12-17 14:00:00', 'Asia/Manila'));
    $head = User::factory()->create(['role_id' => Role::query()->where('name', 'HRMO Head')->value('id')]);
    $previous = Employee::factory()->create(['biometric_id' => null]);
    $previous->biometricLinks()->create(['biometric_id' => 19, 'effective_from' => '2026-11-03 00:00:00', 'effective_to' => '2026-12-15 00:00:00']);
    $employee = Employee::factory()->create(['employee_number' => 'QA-9261', 'biometric_id' => null]);

    $this->actingAs($head)->from('/hris/attendance/logs')->put("/hris/employees/{$employee->id}/biometric-id", ['biometric_id' => 19])
        ->assertSessionHasNoErrors();

    expect($employee->refresh()->biometric_id)->toBe(19)
        ->and($employee->biometricLinks()->sole()->effective_from?->toDateString())->toBe('2026-12-17');
});

test('named conflicts distinguish another holder and an overlapping link for the same employee', function () {
    $head = User::factory()->create(['role_id' => Role::query()->where('name', 'HRMO Head')->value('id')]);
    $owner = Employee::factory()->create(['first_name' => 'ANA', 'middle_name' => null, 'last_name' => 'REYES', 'suffix' => null, 'biometric_id' => 5]);
    $owner->biometricLinks()->create(['biometric_id' => 5, 'effective_from' => '2026-11-03 00:00:00']);
    $employee = Employee::factory()->create(['employee_number' => '29091', 'first_name' => 'Sam', 'middle_name' => null, 'last_name' => 'Mendoza', 'suffix' => null, 'biometric_id' => 12]);
    $original = $employee->biometricLinks()->create(['biometric_id' => 12, 'effective_from' => '2026-11-03 00:00:00']);
    $url = "/hris/employees/{$employee->id}/biometric-id";
    $this->actingAs($head)->from('/hris/employees')->put($url, ['biometric_id' => 5, 'effective_from' => '2026-12-17T00:00', 'password' => 'password'])
        ->assertSessionHasErrors(['biometric_id' => 'Biometric ID 5 is already linked to Reyes, Ana from Nov 3, 2026 12:00 AM to now.', 'biometric_conflict_id' => '5']);
    expect($original->refresh()->effective_to)->toBeNull()->and($employee->refresh()->biometric_id)->toBe(12);
    $this->getJson($url.'/history?biometric_id=5')->assertOk()->assertJsonCount(1)->assertJsonPath('0.employee', 'Reyes, Ana');

    $employee->forceFill(['biometric_id' => null])->save();
    $this->from('/hris/attendance/logs')->put($url, ['biometric_id' => 6, 'effective_from' => '2026-12-17T00:00'])
        ->assertSessionHasErrors(['biometric_id' => 'Mendoza, Sam already has biometric ID 12 from Nov 3, 2026 12:00 AM to now.', 'biometric_conflict_id' => '12']);
});

test('an ended biometric ID can be reused the next day and its earlier punches stay in place', function () {
    $head = User::factory()->create(['role_id' => Role::query()->where('name', 'HRMO Head')->value('id')]);
    $employee = Employee::factory()->create(['biometric_id' => null, 'date_hired' => '2020-01-01']);
    $url = "/hris/employees/{$employee->id}/biometric-id";
    $this->actingAs($head)->put($url, ['biometric_id' => 15, 'effective_from' => '2026-12-16T00:00'])->assertSessionHasNoErrors();
    $logs = "15\t2026-12-17 10:00:00\t1\t0\t1\t0\n15\t2026-12-17 11:00:00\t1\t0\t1\t0\n15\t2026-12-18 08:00:00\t1\t0\t1\t0\n";
    $this->post('/hris/attendance/logs', ['file' => UploadedFile::fake()->createWithContent('reuse.dat', $logs)])->assertSessionHasNoErrors();
    $before = AttendancePunch::query()->orderBy('id')->get()->toArray();
    $this->put($url, ['biometric_id' => null, 'previous_effective_to' => '2026-12-17T11:00', 'password' => 'password'])->assertSessionHasNoErrors();
    $this->put($url, ['biometric_id' => 15, 'effective_from' => '2026-12-18T00:00'])->assertSessionHasNoErrors();
    expect(AttendancePunch::query()->ownedBy($employee->id)->orderBy('punched_at')->pluck('punched_at')->all())
        ->toBe(['2026-12-17 10:00:00', '2026-12-18 08:00:00'])
        ->and(AttendancePunch::query()->orderBy('id')->get()->toArray())->toBe($before);

    $this->put($url, ['biometric_id' => 15, 'update_effective_from' => true, 'effective_from' => '2026-12-17T11:00'])->assertSessionHasNoErrors();
    expect(AttendancePunch::query()->ownedBy($employee->id)->count())->toBe(3);
});

test('a new biometric ID can follow a removed link without taking its punch history', function () {
    $head = User::factory()->create(['role_id' => Role::query()->where('name', 'HRMO Head')->value('id')]);
    $employee = Employee::factory()->create(['date_hired' => '2020-01-01']);
    $url = "/hris/employees/{$employee->id}/biometric-id";
    $cutoff = '2026-12-17T13:42';
    $logs = "20\t2026-12-17 08:00:00\t1\t0\t1\t0\n21\t2026-12-17 08:30:00\t1\t0\t1\t0\n21\t2026-12-17 13:42:00\t1\t0\t1\t0\n";

    $this->actingAs($head)->from('/hris/employees')->put($url, ['biometric_id' => 20, 'effective_from' => '2026-12-17T00:00'])->assertSessionHasNoErrors();
    $this->post('/hris/attendance/logs', ['file' => UploadedFile::fake()->createWithContent('change-id.dat', $logs)])
        ->assertSessionHasNoErrors();
    $this->put($url, [
        'biometric_id' => null, 'previous_effective_to' => $cutoff, 'password' => 'password',
    ])->assertSessionHasNoErrors();
    $this->put($url, ['biometric_id' => 21, 'effective_from' => '2026-12-17T12:00'])
        ->assertSessionHasErrors('biometric_id');
    expect($employee->refresh()->biometric_id)->toBeNull();

    $this->from('/hris/employees')->put($url, ['biometric_id' => 21])->assertSessionHasNoErrors();

    expect($employee->refresh()->biometric_id)->toBe(21)
        ->and($employee->biometricLinks()->where('biometric_id', 20)->sole()->effective_to?->toDateTimeString())->toBe('2026-12-17 13:42:00')
        ->and($employee->biometricLinks()->where('biometric_id', 21)->sole()->effective_from?->toDateTimeString())->toBe('2026-12-17 13:42:00')
        ->and(AttendancePunch::query()->ownedBy($employee->id)->orderBy('punched_at')->pluck('punched_at')->all())
        ->toBe(['2026-12-17 08:00:00', '2026-12-17 13:42:00']);
});

test('verification reports missing punches and dates before hire', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id]);
    $early = Employee::factory()->create(['date_hired' => '2026-10-19']);
    $missing = Employee::factory()->create();
    $valid = Employee::factory()->create(['date_hired' => '2026-10-19']);
    $this->actingAs($hr)->from('/hris/employees')
        ->put("/hris/employees/{$early->id}/biometric-id", ['biometric_id' => 15, 'effective_from' => '2026-10-18T00:00'])->assertRedirect();
    $this->put("/hris/employees/{$missing->id}/biometric-id", ['biometric_id' => 30])->assertRedirect();
    $this->put("/hris/employees/{$valid->id}/biometric-id", ['biometric_id' => 31, 'effective_from' => '2026-10-19T00:00'])->assertRedirect();
    expect($valid->refresh()->biometric_status)->toBe('pending');
    $this->post('/hris/attendance/logs', ['file' => UploadedFile::fake()->createWithContent('check.dat', "15\t2026-10-18 08:00:00\t1\t0\t1\t0\n31\t2026-10-19 08:00:00\t1\t0\t1\t0\n"), 'confirm' => true])
        ->assertSessionHasNoErrors()->assertRedirect();

    foreach ([[$early, 15], [$missing, 30], [$valid, 31]] as [$employee, $id]) {
        expect($employee->refresh()->biometric_status)->toBe('pending')
            ->and($employee->biometric_note)->toBeNull();
        $this->put("/hris/employees/{$employee->id}/biometric-id", ['biometric_id' => $id, 'verify_only' => true])->assertSessionHasNoErrors();
    }

    expect($early->refresh()->biometric_status)->toBe('pending')
        ->and($early->biometric_note)->toBe('biometric_before_hire')
        ->and($missing->refresh()->biometric_status)->toBe('pending')
        ->and($missing->biometric_note)->toBe('biometric_no_match')
        ->and($valid->refresh()->biometric_status)->toBe('verified');
});

test('checking an ID distinguishes imported punches outside the employee link dates', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $this->actingAs($hr)->post('/hris/attendance/logs', [
        'file' => UploadedFile::fake()->createWithContent('older.dat', "20\t2026-11-16 12:52:36\t1\t0\t1\t0\n"),
    ])->assertSessionHasNoErrors();
    $employee = Employee::factory()->create(['date_hired' => '2020-01-01']);
    $url = "/hris/employees/{$employee->id}/biometric-id";
    $this->from('/hris/employees')->put($url, ['biometric_id' => 20, 'effective_from' => '2026-12-02T14:21'])->assertSessionHasNoErrors();
    $this->put($url, ['biometric_id' => 20, 'verify_only' => true])->assertSessionHasNoErrors();
    expect($employee->refresh()->biometric_status)->toBe('pending')
        ->and($employee->biometric_note)->toBe('biometric_outside_link')
        ->and(AttendancePunch::query()->where('biometric_id', 20)->unassigned()->count())->toBe(1);
});

test('pending biometric links can be verified without changing a locked or stale ID', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $this->actingAs($hr)->post('/hris/attendance/logs', [
        'file' => UploadedFile::fake()->createWithContent('existing.dat', "15\t2026-10-19 07:56:00\t1\t0\t1\t0\n"),
        'confirm' => true,
    ])->assertSessionHasNoErrors();
    $employee = Employee::factory()->create(['date_hired' => '2020-01-01']);
    $employee->forceFill(['biometric_id' => 15, 'biometric_status' => 'pending'])->save();
    $url = "/hris/employees/{$employee->id}/biometric-id";

    $this->from('/hris/employees')->put($url, ['biometric_id' => 16, 'verify_only' => true])->assertSessionHasErrors('biometric_id');
    expect($employee->refresh()->biometric_id)->toBe(15);
    $this->patch($url.'/lock', ['locked' => true])->assertSessionHasNoErrors();
    $this->put($url, ['biometric_id' => 15, 'verify_only' => true])->assertSessionHasNoErrors();
    expect($employee->refresh()->biometric_status)->toBe('verified')
        ->and($employee->biometric_locked)->toBeTrue()
        ->and($employee->biometric_id)->toBe(15);
});

test('employee biometric updates preserve the directory filter and audit actual operations', function () {
    $head = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create();
    $directory = '/hris/employees?no_biometric_id=1';
    $url = "/hris/employees/{$employee->id}/biometric-id";
    $count = function (int $expected) use ($directory): void {
        $this->get($directory, [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()),
            'X-Inertia-Partial-Component' => 'hris/resources/index',
            'X-Inertia-Partial-Data' => 'records,employeeFilters',
        ])->assertOk()->assertJsonPath('props.employeeFilters.noBiometricCount', $expected)
            ->assertJsonPath('props.employeeFilters.no_biometric_id', true)
            ->assertJsonCount($expected, 'props.records.data');
    };
    $this->actingAs($head);
    $count(1);
    foreach (['letters', '+15', '1.5'] as $id) {
        $this->from($directory)->put($url, ['biometric_id' => $id])
            ->assertSessionHasErrors(['biometric_id' => __('onboarding.biometric_digits')]);
    }
    $this->from($directory)->put($url, ['biometric_id' => 15, 'effective_from' => '2026-12-11T08:00'])->assertRedirect($directory);
    $count(0);
    $this->from($directory)->put($url, ['biometric_id' => 15])->assertSessionHasNoErrors();
    $this->from($directory)->put($url, ['biometric_id' => 16, 'correct_existing_link' => true, 'password' => 'password'])->assertSessionHasNoErrors();
    $this->from($directory)->put($url, ['biometric_id' => 16, 'verify_only' => true])->assertSessionHasNoErrors();
    $this->from($directory)->patch($url.'/lock', ['locked' => true])->assertSessionHasNoErrors();
    $this->from($directory)->put($url, ['biometric_id' => null])
        ->assertSessionHasErrors(['biometric_id' => __('onboarding.biometric_unlock_first')]);
    $this->from($directory)->patch($url.'/lock', ['locked' => false])->assertSessionHasNoErrors();
    $this->from($directory)->put($url, ['biometric_id' => null, 'previous_effective_to' => '2026-12-11T12:00'])
        ->assertSessionHasNoErrors();
    $count(1);

    $audits = AuditLog::query()->where('model_type', Employee::class)->where('model_id', $employee->id)->orderBy('id')->get();
    expect($audits->pluck('action')->all())->toBe([
        'employee.biometric_link_updated', 'employee.biometric_link_updated', 'employee.biometric_link_checked',
        'employee.biometric_link_locked', 'employee.biometric_link_unlocked', 'employee.biometric_link_updated',
    ])->and($audits->where('action', 'employee.biometric_link_updated')
        ->map(fn (AuditLog $entry) => json_decode($entry->metadata, true)['operation'])->values()->all())
        ->toBe(['assign', 'change', 'remove']);
});

test('employees cannot import logs or view or edit biometric IDs', function () {
    $employee = Employee::factory()->create(['profile_review_status' => 'approved']);
    $head = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id, 'employee_id' => $employee->id]);
    $this->actingAs($head)->get('/hris/attendance/logs')->assertForbidden();
    $this->post('/hris/attendance/logs')->assertForbidden();
    $this->put("/hris/employees/{$employee->id}/biometric-id", ['biometric_id' => 1])->assertForbidden();
    $this->getJson("/hris/employees/{$employee->id}/biometric-id/history")->assertForbidden();
    $this->patch("/hris/employees/{$employee->id}/biometric-id/lock", ['locked' => false])->assertForbidden();
    $this->get('/hris/employees')->assertForbidden();
});

test('an export with nine thousand punches is written in chunks', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $file = '';
    for ($i = 0; $i < 9000; $i++) {
        $file .= sprintf(" 15\t2026-10-19 %02d:%02d:%02d\t1\t2\t1\t0\r\n", intdiv($i, 3600), intdiv($i % 3600, 60), $i % 60);
    }
    $this->actingAs($hr)->post('/hris/attendance/logs', ['file' => UploadedFile::fake()->createWithContent('large.dat', $file), 'confirm' => true])
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('attendance_imports', ['inserted_count' => 9000, 'duplicate_count' => 0]);
    $this->assertDatabaseCount('attendance_punches', 9000);
});

test('the old delete endpoint cannot remove attendance imports or source punches', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $batch = AttendanceImport::query()->create([
        'file_name' => 'remove.dat',
        'uploaded_by' => $hr->id,
        'status' => 'completed',
    ]);
    AttendancePunch::query()->create([
        'attendance_import_id' => $batch->id,
        'import_batch_id' => $batch->id,
        'biometric_id' => 15,
        'machine_user_id' => 15,
        'punched_at' => '2026-10-19 08:00:00',
        'created_at' => now(),
    ]);

    $this->actingAs($hr)->delete('/hris/attendance/logs/'.$batch->id)
        ->assertNotFound();

    $this->assertDatabaseHas('attendance_imports', ['id' => $batch->id]);
    $this->assertDatabaseHas('attendance_punches', ['attendance_import_id' => $batch->id]);
});
