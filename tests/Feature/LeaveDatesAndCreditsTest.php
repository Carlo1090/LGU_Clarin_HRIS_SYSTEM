<?php

use App\Attendance\Services\AttendanceLogParser;
use App\Attendance\Services\AttendanceRecomputer;
use App\Leave\LeaveCreditConversion;
use App\Leave\LeaveLedger;
use App\Leave\LeavePunctualityCredits;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function leaveActor(string $role): User
{
    return User::factory()->create([
        'role_id' => Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'web'])->id,
    ]);
}

function leaveEmployee(): User
{
    $actor = leaveActor('Employee');
    $owner = Employee::factory()->create([
        'user_id' => $actor->id, 'profile_review_status' => 'approved', 'date_hired' => '2020-01-01',
        'employment_status' => 'active', 'appointment_status' => 'P',
    ]);
    $actor->forceFill(['employee_id' => $owner->id])->save();

    return $actor;
}

/** @return array<string, mixed> */
function leaveInput(string $type, string $reason = 'Other reason'): array
{
    return [
        'leave_type_id' => LeaveType::query()->where('name', $type)->value('id'),
        'reason' => $reason, 'reason_details' => 'Fictional details', 'commutation' => false,
    ];
}

test('range quote skips weekends, holidays, duplicates and overlaps with separate explanations', function () {
    $actor = leaveEmployee();
    $holiday = ['date' => '2026-12-22', 'name' => 'Fictional holiday'];
    DB::table('attendance_holidays')->insert($holiday);
    $url = '/hris/leave-applications/quote';
    $data = ['from' => '2026-12-18', 'to' => '2026-12-23', 'dates' => [['date' => '2026-12-15', 'portion' => 'am']]];

    $this->actingAs($actor)->postJson($url, $data)
        ->assertJsonPath('days', 3.5)
        ->assertJsonPath('skipped.2026-12-19', 'Weekend')
        ->assertJsonPath('skipped.2026-12-22', 'Fictional holiday')
        ->assertJsonPath('inclusive', 'December 15 (AM), December 18-23, 2026')
        ->assertJsonCount(4, 'dates');
    SystemSetting::query()->where('key', 'leave.bridge_nonworking_days')->update(['value' => 'false']);
    $this->postJson($url, $data)->assertJsonPath('inclusive', 'December 15 (AM), December 18, December 21, December 23, 2026');

    $request = leaveInput('Special Privilege Leave') + ['dates' => [['date' => '2026-12-21', 'portion' => 'pm']]];
    $this->post('/hris/portal/my-leave-requests', $request)->assertSessionHasNoErrors();
    $this->postJson($url, $data)->assertJsonPath('skipped.2026-12-21', 'Overlaps employee-filed application LR-0001');
    $this->postJson($url, ['from' => '2026-12-15', 'to' => '2026-12-15'] + $data)->assertJsonPath('skipped.2026-12-15', 'Already added');
    $this->postJson($url, ['dates' => [['date' => '2026-12-23', 'portion' => 'am'], ['date' => '2027-01-05', 'portion' => 'whole']]])
        ->assertJsonPath('inclusive', 'December 23 (AM), January 5, 2027');
});

test('CSC conversion uses the seeded service and time tables including half-down ties', function () {
    foreach ([1 => 42, 11 => 458, 23 => 958, 30 => 1250] as $days => $units) {
        expect(LeaveCreditConversion::serviceDays($days, 1250))->toBe($units);
    }
    foreach ([1 => 2, 6 => 12, 18 => 37, 30 => 62, 45 => 94, 60 => 125] as $minutes => $units) {
        expect(LeaveCreditConversion::time(0, $minutes, 480))->toBe($units);
    }
    foreach (range(1, 8) as $hours) {
        expect(LeaveCreditConversion::time($hours, 0, 480))->toBe($hours * 125);
    }
    expect(LeaveCreditConversion::time(2, 15, 480))->toBe(281)
        ->and(LeaveCreditConversion::time(2, 15, 450))->toBe(300);
});

test('configured workdays change skipped dates without changing the selected credit values', function () {
    $head = leaveActor('HRMO Head');
    $owner = leaveEmployee();
    $this->actingAs($head)->patch('/hris/leave-administration/workweek', [
        'weekdays' => [1, 2, 3, 4, 6], 'hours' => 7.5, 'charge_late' => false, 'low_vacation' => 2,
    ])->assertSessionHasNoErrors();
    $this->actingAs($owner)->postJson('/hris/leave-applications/quote', [
        'from' => '2026-12-18', 'to' => '2026-12-19', 'range_day_type' => 'four_day_week_am',
    ])->assertJsonPath('skipped.2026-12-18', 'Nonworking day')
        ->assertJsonPath('dates.0.date', '2026-12-19')->assertJsonPath('days', 0.625);
});

test('DTR charges are off by default and append only when punctuality changes', function () {
    $employee = leaveEmployee()->employee;
    $date = '2026-12-14';
    LeavePunctualityCredits::reconcile($employee->id, $date, 135, 0);
    $this->assertDatabaseCount('leave_credit_ledger', 0);

    SystemSetting::query()->where('key', 'leave.charge_late_and_undertime')->update(['value' => 'true']);
    LeavePunctualityCredits::reconcile($employee->id, $date, 135, 0);
    LeavePunctualityCredits::reconcile($employee->id, $date, 135, 0);
    $this->assertDatabaseCount('leave_credit_ledger', 1);
    LeavePunctualityCredits::reconcile($employee->id, $date, 30, 0);
    expect(DB::table('leave_credit_ledger')->orderBy('id')->pluck('units')->all())->toBe([-281, 281, -62]);
    LeavePunctualityCredits::reconcile($employee->id, $date, 0, 0);
    expect(LeaveLedger::balances($employee->id)['vacation'])->toBe(0);
});

test('editing manual DTR times reverses the corresponding punctuality deduction', function () {
    $employee = leaveEmployee()->employee;
    SystemSetting::query()->where('key', 'leave.charge_late_and_undertime')->update(['value' => 'true']);
    $record = AttendanceRecord::factory()->create([
        'employee_id' => $employee->id, 'attendance_date' => '2026-12-14',
        'time_in' => '2026-12-14 08:30:00', 'am_out' => '2026-12-14 12:00:00',
        'pm_in' => '2026-12-14 13:00:00', 'time_out' => '2026-12-14 17:00:00',
    ]);
    $this->assertDatabaseHas('leave_credit_ledger', ['employee_id' => $employee->id, 'entry' => 'deduction', 'units' => -62]);
    $record->update(['time_in' => '2026-12-14 08:00:00']);
    $this->assertDatabaseHas('leave_credit_ledger', ['employee_id' => $employee->id, 'entry' => 'reversal', 'units' => 62]);
    expect(LeaveLedger::balances($employee->id)['vacation'])->toBe(0);
});

test('accrual uses partial service days for permanent employees and skips active temporary employees', function () {
    $this->travelTo(Carbon::parse('2026-12-14', 'Asia/Manila'));
    $regular = Employee::factory()->create([
        'employment_status' => 'active', 'appointment_status' => 'P', 'date_hired' => '2026-11-20',
    ]);
    $temporary = Employee::factory()->create([
        'employment_status' => 'active', 'appointment_status' => 'T', 'date_hired' => '2026-11-20',
    ]);
    $this->artisan('leave:accrue', ['month' => '2026-11'])->expectsOutput('Posted 2 credit entries for 2026-11.')->assertSuccessful();
    $this->artisan('leave:accrue', ['month' => '2026-11'])->expectsOutput('Posted 0 credit entries for 2026-11.')->assertSuccessful();
    expect(LeaveLedger::balances($regular->id))->toBe(['vacation' => 458, 'sick' => 458])
        ->and(LeaveLedger::balances($temporary->id))->toBe(['vacation' => 0, 'sick' => 0]);
});

test('dated leave reserves credits, finalizes each date, updates attendance and reverses on cancellation', function () {
    $this->travelTo(Carbon::parse('2026-12-13 10:00:00', 'Asia/Manila'));
    $actor = leaveEmployee();
    $officer = leaveActor('HR Office');
    $head = leaveActor('HRMO Head');
    $employee = $actor->employee;
    LeaveLedger::adjust($employee, $head, 'vacation', 1250, 'Fictional opening balance');
    LeaveLedger::adjust($employee, $head, 'sick', 2750, 'Fictional opening balance');

    $portal = '/hris/portal/my-leave-requests';
    $payload = leaveInput('Mandatory/Forced Leave') + ['dates' => [
        ['date' => '2026-12-15', 'portion' => 'am'],
        ['date' => '2026-12-17', 'portion' => 'whole'],
        ['date' => '2026-12-23', 'portion' => 'pm'],
    ]];
    $this->actingAs($actor)->post($portal, $payload)->assertSessionHasErrors('allow_unpaid');
    $this->post($portal, $payload + ['allow_unpaid' => true])->assertRedirect($portal);
    $leave = LeaveApplication::query()->sole();
    $dates = $leave->dates()->get();
    expect((float) $leave->days_requested)->toBe(2.0)
        ->and($leave->credit_snapshot['vacation'])->toEqual(['total' => 1.25, 'less' => 1.25, 'balance' => 0])
        ->and(LeaveLedger::balances($employee->id))->toBe(['vacation' => 0, 'sick' => 2750]);
    $this->post($portal, leaveInput('Special Privilege Leave') + ['dates' => [['date' => '2026-12-15', 'portion' => 'whole']]])
        ->assertSessionHasErrors('dates');
    $this->get('/hris/portal/my-leave-credits')->assertInertia(fn (Assert $page) => $page
        ->where('balances.vacation', 0)->where('records.data.0.2', 'Hold')->where('records.data.0.5', 0));

    $record = "/hris/leave-applications/{$leave->id}";
    $this->post("{$record}/review")->assertForbidden();
    $this->post("{$record}/recommend")->assertForbidden();
    $this->actingAs($head)->post("{$record}/review")->assertSessionHasErrors('decision');
    $this->actingAs($officer)->post("{$record}/recommend", ['recommendation' => 'approval', 'remarks' => 'Fictional recommendation'])->assertSessionHasNoErrors();
    $this->post("{$record}/review")->assertSessionHasErrors('decision');
    $this->actingAs($head)->get('/hris/leave-applications?date=2026-12-16')->assertInertia(fn (Assert $page) => $page->has('records.data', 0));
    $this->get('/hris/leave-applications?date=2026-12-17')->assertInertia(fn (Assert $page) => $page
        ->has('records.data', 1)->where('records.data.0.recommendation_remarks', 'Fictional recommendation'));

    $choices = [
        ['id' => $dates[0]->id, 'status' => 'rejected'],
        ['id' => $dates[1]->id, 'status' => 'approved'],
        ['id' => $dates[2]->id, 'status' => 'approved'],
    ];
    $this->post("{$record}/review", ['dates' => $choices])->assertSessionHasErrors('decision');
    expect($leave->dates()->pluck('status')->unique()->all())->toBe(['pending']);
    $choices[0]['reason'] = 'Fictional rejection';
    LeaveLedger::adjust($employee, $head, 'vacation', 1000, 'Fictional adjustment before final review');
    $this->post("{$record}/review", ['dates' => $choices])->assertSessionHasNoErrors();
    $this->post("{$record}/review", ['dates' => $choices])->assertSessionHasErrors('decision');

    $leave->refresh();
    expect($leave->status)->toBe('approved')
        ->and($leave->credit_snapshot['vacation'])->toEqual(['total' => 2.25, 'less' => 0.75, 'balance' => 1.5])
        ->and($leave->final_decision)->toEqual(['paid' => 0.75, 'unpaid' => 0.75, 'other' => null, 'reasons' => ['2026-12-15 (AM): Fictional rejection']]);
    $snapshot = $leave->credit_snapshot;
    $this->artisan('leave:accrue', ['month' => '2026-11'])->expectsOutput('Posted 2 credit entries for 2026-11.')->assertSuccessful();
    $this->artisan('leave:accrue', ['month' => '2026-11'])->expectsOutput('Posted 0 credit entries for 2026-11.')->assertSuccessful();
    expect($leave->refresh()->credit_snapshot)->toBe($snapshot);
    $this->get('/hris/leave-applications?status=approved')->assertInertia(fn (Assert $page) => $page
        ->where("leaveForms.{$leave->id}.filingDate", 'December 13, 2026')
        ->where("leaveForms.{$leave->id}.credits.vacation.total", 2.25)
        ->where("leaveForms.{$leave->id}.decision.reasons.0", '2026-12-15 (AM): Fictional rejection'));

    $employee->attendanceRecords()->create([
        'attendance_date' => '2026-12-17', 'status' => 'absent', 'source' => 'manual',
    ]);
    expect(app(AttendanceRecomputer::class)->reviewSummary($employee, '2026-12-15', '2026-12-23')['flagged'])->toBe([]);
    $this->actingAs($actor)->getJson('/hris/portal/my-attendance?month=2026-12')
        ->assertJsonPath('days.0.date', '2026-12-23')
        ->assertJsonPath('days.0.status', 'on_leave')
        ->assertJsonPath('days.0.leave_portion', 'pm');
    $this->actingAs($head)->get('/hris/attendance/dtr/'.$employee->id.'?month=2026-12&period=full')
        ->assertInertia(fn (Assert $page) => $page->where('records.17.approvedRemark', 'Leave')->where('records.23.approvedRemark', 'Leave (PM)'));

    $this->post("{$record}/cancel", ['date_id' => $dates[1]->id])->assertSessionHasErrors('reason');
    $this->post("{$record}/cancel", ['date_id' => $dates[1]->id, 'reason' => 'Fictional cancellation'])->assertSessionHasNoErrors();
    $this->post("{$record}/cancel", ['date_id' => $dates[1]->id, 'reason' => 'Duplicate'])->assertSessionHasErrors('reason');
    expect(LeaveLedger::balances($employee->id)['vacation'])->toBe(3500);
    $this->assertDatabaseHas('leave_credit_ledger', ['entry' => 'reversal', 'units' => 750, 'leave_application_date_id' => $dates[1]->id]);
    $this->post("{$record}/cancel", ['reason' => 'Fictional remainder'])->assertSessionHasNoErrors();
    expect($leave->refresh()->status)->toBe('cancelled')->and($leave->credit_snapshot)->toBe($snapshot);
    expect(DB::table('audit_logs')->where('action', 'like', 'leave.%')->count())->toBe(11)
        ->and(DB::table('audit_logs')->where('action', 'attendance.dtr_remark_changed')->count())->toBe(4);
});

test('leave day type settings quote a range and persist exact credit snapshots', function () {
    $actor = leaveEmployee();
    $head = leaveActor('HRMO Head');
    LeaveLedger::adjust($actor->employee, $head, 'vacation', 2500, 'Fictional opening balance');
    $url = '/hris/leave-applications/quote';
    $portal = '/hris/portal/my-leave-requests';
    $rows = [
        ['date' => '2026-12-14', 'portion' => 'whole', 'day_type' => 'regular'],
        ['date' => '2026-12-15', 'portion' => 'whole', 'day_type' => 'four_day_week_am'],
    ];

    $this->actingAs($actor)->postJson($url, [
        'from' => '2026-12-15', 'to' => '2026-12-15', 'range_day_type' => 'four_day_week_am',
        'dates' => [$rows[0]],
    ])->assertJsonPath('days', 1.625)->assertJsonPath('dates.1.portion', 'am')
        ->assertJsonPath('dates.1.credit_value', 0.625);
    $this->post($portal, leaveInput('Vacation Leave') + ['dates' => $rows])->assertSessionHasNoErrors();
    $leave = LeaveApplication::query()->sole();
    $day = $leave->dates()->where('date', '2026-12-15')->sole();
    expect((float) $leave->days_requested)->toBe(1.625)
        ->and($day->units())->toBe(625)
        ->and($day->held_units)->toBe(625);

    $this->actingAs($head)->patch('/hris/leave-administration/day-types/four_day_week_am', ['credit_value' => '0.750'])
        ->assertSessionHasNoErrors();
    expect($day->refresh()->units())->toBe(625);
    $this->actingAs($actor)->postJson($url, ['dates' => $rows])->assertJsonPath('days', 1.75);
});

test('the day type migration preserves existing whole and half day credits and ledger balances', function () {
    $employee = leaveEmployee()->employee;
    $migration = require database_path('migrations/2026_12_14_000001_add_leave_day_types.php');
    $migration->down();
    $leave = $employee->leaveApplications()->create([
        'leave_type_id' => LeaveType::where('name', 'Vacation Leave')->value('id'),
        'start_date' => '2026-12-14', 'end_date' => '2026-12-16', 'days_requested' => 2,
        'reason' => 'Fictional legacy leave', 'status' => 'pending', 'filing_date' => '2026-12-11',
    ]);
    foreach (['whole' => 100, 'am' => 50, 'pm' => 50] as $portion => $units) {
        $leave->dates()->create([
            'date' => '2026-12-'.(14 + $leave->dates()->count()),
            'portion' => $portion, 'credit_source' => 'vacation', 'held_units' => $units, 'paid_units' => $units,
        ]);
    }
    DB::table('leave_credit_ledger')->insert([
        'employee_id' => $employee->id, 'source' => 'vacation', 'entry' => 'adjustment', 'units' => 200,
        'effective_date' => '2026-12-11', 'created_at' => now(),
    ]);

    // SQLite cannot disable foreign keys while RefreshDatabase has an open transaction.
    if (DB::getDriverName() === 'sqlite') {
        DB::statement('PRAGMA defer_foreign_keys = ON');
    }
    $migration->up();

    $dates = $leave->dates()->orderBy('date')->get();
    expect($dates->pluck('day_type')->all())->toBe(['regular', 'regular_am', 'regular_pm'])
        ->and($dates->map->units()->all())->toBe([1000, 500, 500])
        ->and($dates->pluck('held_units')->all())->toBe([1000, 500, 500])
        ->and((float) $leave->refresh()->days_requested)->toBe(2.0)
        ->and(LeaveLedger::balances($employee->id)['vacation'])->toBe(2000);
});

test('monetization and terminal leave record the selection without dates or credit deductions', function (string $reason) {
    $actor = leaveEmployee();
    $officer = leaveActor('HR Office');
    $head = leaveActor('HRMO Head');
    LeaveLedger::adjust($actor->employee, $head, 'vacation', 1000, 'Opening demo credits');
    LeaveLedger::adjust($actor->employee, $head, 'sick', 2000, 'Opening demo credits');

    $portal = '/hris/portal/my-leave-requests';
    $this->actingAs($actor)->post($portal, leaveInput('Special Privilege Leave', $reason))
        ->assertSessionHasNoErrors();
    $leave = LeaveApplication::query()->sole();
    expect($leave->start_date)->toBeNull()->and($leave->end_date)->toBeNull()->and($leave->credit_only)->toBe($reason)
        ->and($leave->reason)->toBe($reason)->and((float) $leave->days_requested)->toBe(0.0)
        ->and(LeaveLedger::balances($actor->employee_id))->toBe(['vacation' => 1000, 'sick' => 2000]);
    $this->assertDatabaseCount('leave_application_dates', 0);
    $record = "/hris/leave-applications/{$leave->id}";
    $this->actingAs($officer)->post("{$record}/recommend", ['recommendation' => 'approval'])->assertSessionHasNoErrors();
    $this->actingAs($head)->post("{$record}/review", ['decision' => 'approved'])->assertSessionHasNoErrors();
    expect($leave->refresh()->final_decision['other'])->toBe($reason);
    expect(LeaveLedger::balances($actor->employee_id))->toBe(['vacation' => 1000, 'sick' => 2000]);
    $this->post("{$record}/cancel", ['reason' => 'Fictional withdrawal'])->assertSessionHasNoErrors();
    expect(LeaveLedger::balances($actor->employee_id))->toBe(['vacation' => 1000, 'sick' => 2000]);
})->with(['Monetization of Leave Credits', 'Terminal Leave']);

test('on behalf requires independent review and preserves filing date', function () {
    config(['leave.hrmo_can_file_for_any_employee' => false]);
    $this->travelTo(Carbon::parse('2026-12-13 10:00:00', 'Asia/Manila'));
    $filer = leaveActor('HRMO Head');
    $head = leaveActor('HRMO Head');
    $officer = leaveActor('HR Office');
    $linked = leaveEmployee();
    $employee = Employee::factory()->create(['employment_status' => 'active', 'appointment_status' => 'P']);
    $url = '/hris/leave-applications/on-behalf';
    $payload = leaveInput('Special Privilege Leave') + [
        'filing_date' => '2026-12-10', 'employee_id' => $employee->id,
        'dates' => [['date' => '2026-12-15', 'portion' => 'whole']],
    ];
    $this->actingAs($filer)->post($url, array_replace($payload, ['employee_id' => $linked->employee_id]))
        ->assertSessionHasErrors('employee_id');
    $this->post($url, $payload)
        ->assertSessionHasNoErrors();
    $leave = LeaveApplication::query()->sole();
    $record = "/hris/leave-applications/{$leave->id}";
    expect($leave->late_filed)->toBeTrue()->and($leave->filed_on_behalf_by)->toBe($filer->id);
    $this->actingAs($head)->get('/hris/leave-applications')->assertInertia(fn (Assert $page) => $page
        ->where("leaveForms.{$leave->id}.canFinalize", true)
        ->where("leaveForms.{$leave->id}.approvalBlockedReason", null));
    $this->actingAs($officer)->post("{$record}/recommend", ['recommendation' => 'disapproval'])->assertSessionHasErrors('remarks');
    $this->post("{$record}/recommend", ['recommendation' => 'approval'])->assertSessionHasNoErrors();

    $decision = ['dates' => [['id' => $leave->dates()->sole()->id, 'status' => 'approved']]];
    $this->actingAs($filer)->post("{$record}/review", $decision)->assertForbidden();
    $this->get('/hris/leave-applications')->assertInertia(fn (Assert $page) => $page
        ->where("leaveForms.{$leave->id}.canFinalize", false)->where("leaveForms.{$leave->id}.lateFiled", true)
        ->where("leaveForms.{$leave->id}.approvalBlockedReason", 'Another HR Office or HRMO Head reviewer must finalize this application because you filed it on behalf of the employee.'));
    $this->actingAs($head)->get('/hris/leave-applications')->assertInertia(fn (Assert $page) => $page
        ->where("leaveForms.{$leave->id}.canFinalize", true)
        ->where("leaveForms.{$leave->id}.approvalBlockedReason", null));
    $this->post("{$record}/review", $decision)->assertSessionHasNoErrors();

    config(['leave.hrmo_can_file_for_any_employee' => true]);
    $self = '/hris/portal/my-leave-requests';
    $this->actingAs($linked)->post($self, array_replace($payload, ['dates' => []]))
        ->assertSessionHasErrors(['dates' => 'Add at least one leave date before submitting.']);
    $this->post($self, $payload)->assertSessionHasNoErrors();
    $this->actingAs($filer)->post($url, array_replace($payload, ['employee_id' => $linked->employee_id]))
        ->assertSessionHasErrors(['dates' => '2026-12-15 overlaps employee-filed application LR-0002.']);
    $linkedFiling = array_replace($payload, [
        'employee_id' => $linked->employee_id, 'dates' => [['date' => '2026-12-17', 'portion' => 'whole']],
    ]);
    $this->post($url, $linkedFiling)->assertSessionHasNoErrors();
    $this->actingAs($linked)->post($self, $linkedFiling)
        ->assertSessionHasErrors(['dates' => '2026-12-17 overlaps application filed on behalf LR-0003.']);
    $this->actingAs($filer);
    SystemSetting::query()->where('key', 'leave.on_behalf_independent_review')->update(['value' => 'false']);
    $payload['dates'][0]['date'] = '2026-12-16';
    $this->post($url, $payload)->assertSessionHasNoErrors();
    $next = LeaveApplication::query()->latest('id')->firstOrFail();
    $this->actingAs($officer)->post("/hris/leave-applications/{$next->id}/recommend", ['recommendation' => 'approval'])->assertSessionHasNoErrors();
    $this->actingAs($filer)->post("/hris/leave-applications/{$next->id}/review", [
        'dates' => [['id' => $next->dates()->sole()->id, 'status' => 'approved']],
    ])->assertSessionHasNoErrors();
});

test('leave credits lists regular employees and posts audited adjustments for HR reviewers only', function () {
    $employee = Employee::factory()->create(['employment_status' => 'active', 'appointment_status' => 'P']);
    $temporary = Employee::factory()->create(['employment_status' => 'active', 'appointment_status' => 'T']);
    $officer = leaveActor('HR Office');
    $head = leaveActor('HRMO Head');
    $owner = leaveEmployee();
    $url = '/hris/leave/credits';

    $this->actingAs($owner)->get($url)->assertForbidden();
    $this->get($url.'/'.$employee->id)->assertForbidden();
    $this->post($url.'/accrual', ['month' => '2026-11'])->assertForbidden();
    foreach ([$officer, $head] as $reviewer) {
        $this->actingAs($reviewer)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('hris/leave-credits/index')
            ->where('employees.data', fn ($rows) => $rows->pluck('id')->contains($employee->id)
                && ! $rows->pluck('id')->contains($temporary->id)));
        $this->get($url.'/'.$employee->id)->assertOk();
    }
    $adjustment = ['source' => 'vacation', 'days' => '1.625', 'year' => 2026];
    $this->post($url.'/'.$employee->id.'/adjustments', $adjustment)->assertSessionHasErrors('reason');
    $this->post($url.'/'.$employee->id.'/adjustments', $adjustment + ['reason' => 'Fictional reconciliation'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('leave_credit_ledger', [
        'employee_id' => $employee->id, 'entry' => 'adjustment', 'units' => 1625, 'reason' => 'Fictional reconciliation',
    ]);

    $payload = leaveInput('Solo Parent Leave') + ['dates' => [['date' => '2026-12-15', 'portion' => 'whole']]];
    $portal = '/hris/portal/my-leave-requests';
    $this->actingAs($owner)->post($portal, $payload)->assertSessionHasErrors('leave_type_id');
    $this->actingAs($head)->patch($url.'/'.$owner->employee_id.'/eligibility', [
        'regular' => true, 'soloParent' => true, 'maternity' => false,
    ])->assertSessionHasNoErrors();
    $this->actingAs($owner)->post($portal, $payload)->assertSessionHasNoErrors();
});

test('HRMO Head manages holidays and adds only reasoned adjustments', function () {
    $head = leaveActor('HRMO Head');
    $actor = leaveEmployee();
    $base = '/hris/leave-administration';
    $holiday = ['date' => '2026-12-21', 'name' => 'Fictional holiday'];
    $this->actingAs($actor)->post($base.'/holidays', $holiday)->assertForbidden();
    $this->actingAs($head)->post($base.'/holidays', $holiday)->assertSessionHasNoErrors();
    $this->post($base.'/holidays', ['date' => $holiday['date'], 'name' => 'Renamed fictional holiday'])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('attendance_holidays', 1);
    $id = DB::table('attendance_holidays')->value('id');
    $this->post($base.'/holidays', ['id' => $id, 'date' => '2026-12-22', 'name' => 'Moved fictional holiday'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('attendance_holidays', ['id' => $id, 'date' => '2026-12-22']);
    $this->assertDatabaseMissing('attendance_holidays', ['date' => $holiday['date']]);

    $this->delete($base.'/holidays/'.DB::table('attendance_holidays')->value('id'))->assertSessionHasNoErrors();
    $this->assertDatabaseCount('attendance_holidays', 0);

    $adjust = ['employee_id' => $actor->employee_id, 'source' => 'sick', 'days' => 2.75];
    $this->post($base.'/adjustments', $adjust)->assertSessionHasErrors('reason');
    $this->post($base.'/adjustments', $adjust + ['reason' => 'Fictional reconciliation'])->assertSessionHasNoErrors();
    $this->post($base.'/adjustments', array_replace($adjust, ['days' => -3, 'reason' => 'Fictional subtraction']))->assertSessionHasErrors('days');
    expect(LeaveLedger::balances($actor->employee_id)['sick'])->toBe(2750);
    $this->assertDatabaseHas('audit_logs', ['action' => 'leave.adjusted', 'user_id' => $head->id]);
});
test('DTR combines approvals and recalculates import coverage and cancellation', function () {
    $actor = leaveEmployee();
    $officer = leaveActor('HR Office');
    $head = leaveActor('HRMO Head');
    $employee = $actor->employee;
    $employee->forceFill(['biometric_id' => 15])->save();
    $dtr = "/hris/attendance/dtr/{$employee->id}?month=2026-11&period=full";
    DB::table('attendance_holidays')->insert(['date' => '2026-11-06', 'name' => 'Fictional holiday']);
    $leaveType = LeaveType::query()->where('name', 'Special Privilege Leave')->firstOrFail();
    $application = $employee->leaveApplications()->create([
        'leave_type_id' => $leaveType->id, 'filing_date' => '2026-12-01',
        'start_date' => '2026-11-02', 'end_date' => '2026-11-05',
        'days_requested' => 3.5, 'reason' => 'Within the Philippines', 'status' => 'pending',
    ]);
    $rows = collect(['02' => 'whole', '03' => 'whole', '04' => 'am', '05' => 'whole'])
        ->map(fn ($portion, $day) => $application->dates()->create(['date' => '2026-11-'.$day, 'portion' => $portion, 'status' => 'pending', 'credit_source' => 'none']));
    $travel = $employee->travelOrders()->create([
        'travel_order_no' => 'DEMO-TO-1', 'departure_date' => '2026-11-03', 'return_date' => '2026-11-06',
        'destination' => 'Fictional City', 'purpose' => 'Demo travel', 'status' => 'pending',
    ]);

    $this->actingAs($head)->getJson($dtr)->assertOk()
        ->assertJsonPath('records.2.remarks', null)->assertJsonPath('records.3.remarks', null)
        ->assertJsonPath('records.6.remarks', 'Holiday')->assertJsonMissingPath('records.7')
        ->assertJsonPath('summary.absent', 0);

    $record = "/hris/leave-applications/{$application->id}";
    $this->actingAs($officer)->post("{$record}/recommend", ['recommendation' => 'approval'])->assertSessionHasNoErrors();
    $this->actingAs($head)->post("{$record}/review", ['dates' => $rows->map(fn ($day) => [
        'id' => $day->id, 'status' => $day->date === '2026-11-05' ? 'rejected' : 'approved',
        'reason' => 'Fictional decision',
    ])->values()->all()])->assertSessionHasNoErrors();
    $travel->update(['status' => 'approved']);
    $this->getJson($dtr)->assertJsonPath('records.2.remarks', 'Leave')
        ->assertJsonPath('records.3.remarks', 'Leave')->assertJsonPath('records.3.approvalConflict', true)
        ->assertJsonPath('records.4.remarks', 'Leave (AM)')
        ->assertJsonPath('records.5.remarks', 'Travel')
        ->assertJsonPath('records.6.remarks', 'Holiday')
        ->assertJsonPath('summary.absent', 0);

    $travel->update(['status' => 'cancelled']);
    $this->getJson($dtr)->assertJsonPath('records.5.remarks', null);
    $logs = [
        "15\t2026-11-03 08:00:00\t1\t0\t1\t0",
        "15\t2026-11-04 13:12:00\t1\t0\t1\t0",
        "15\t2026-11-04 16:48:00\t1\t0\t1\t0",
        "17\t2026-11-08 08:00:00\t1\t0\t1\t0",
    ];
    $batch = app(AttendanceLogParser::class)->import(
        UploadedFile::fake()->createWithContent('fictional.dat', implode("\n", $logs)), $head,
    );
    $this->getJson($dtr)->assertJsonPath('records.2.remarks', 'Leave')
        ->assertJsonPath('records.3.remarks', 'Leave')->assertJsonPath('records.3.leavePunchReview', true)
        ->assertJsonPath('punchTimes.3', ['08:00:00'])
        ->assertJsonPath('records.4.remarks', 'Leave (AM) / Late / Undertime')
        ->assertJsonPath('records.4.lateMinutes', 12)->assertJsonPath('records.4.undertimeMinutes', 12)
        ->assertJsonPath('records.5.remarks', 'Absent')->assertJsonPath('records.9.remarks', null)
        ->assertJsonMissingPath('records.7')->assertJsonMissingPath('records.8')
        ->assertJsonPath('summary.absent', 1)->assertJsonPath('importedThrough', '2026-11-08');
    SystemSetting::query()->where('key', 'attendance.dtr_flag_leave_with_punches')->update(['value' => 'false']);
    $this->getJson($dtr)->assertJsonMissingPath('records.3.leavePunchReview');
    $this->post("{$record}/cancel", ['date_id' => $rows['02']->id, 'reason' => 'Fictional cancellation'])->assertSessionHasNoErrors();
    $this->getJson($dtr)->assertJsonPath('records.2.remarks', null)->assertJsonPath('summary.absent', 1);
    $batch->update(['recompute_summary' => ['date_range' => ['from' => '2026-11-02', 'to' => '2026-11-08']]]);
    $this->getJson($dtr)->assertJsonPath('records.2.remarks', null)->assertJsonPath('summary.absent', 1);
    $batch->forceFill(['excluded_at' => now()])->save();
    $this->getJson($dtr)->assertJsonPath('records.5.remarks', null)->assertJsonPath('summary.absent', 0);
    expect(DB::table('audit_logs')->where('action', 'attendance.dtr_remark_changed')->count())->toBe(6);
});

test('both leave reviewer roles can approve without a recommendation', function (string $role) {
    $employee = leaveEmployee();
    $reviewer = leaveActor($role);
    $this->actingAs($employee)->post('/hris/portal/my-leave-requests', leaveInput('Special Privilege Leave') + [
        'dates' => [['date' => '2026-12-23', 'portion' => 'whole']],
    ])->assertSessionHasNoErrors();
    $leave = LeaveApplication::query()->sole();

    $this->actingAs($reviewer)->get('/hris/leave-applications')->assertInertia(fn (Assert $page) => $page
        ->where("leaveForms.{$leave->id}.canRecommend", true)
        ->where("leaveForms.{$leave->id}.canFinalize", true)
        ->where("leaveForms.{$leave->id}.approvalBlockedReason", null));
    $this->post("/hris/leave-applications/{$leave->id}/review", [
        'dates' => [['id' => $leave->dates()->sole()->id, 'status' => 'approved']],
    ])->assertSessionHasNoErrors();
    expect($leave->refresh()->status)->toBe('approved')
        ->and($leave->approved_by)->toBe($reviewer->id)
        ->and($leave->recommended_by)->toBeNull();

    $notice = $employee->notifications()->where('title', 'Leave decision available')->sole();
    $this->post(route('notifications.read', $notice))->assertNotFound();
    $this->get('/hris/leave-applications')->assertInertia(fn (Assert $page) => $page
        ->where('notifications.unreadCount', 0));
    $this->actingAs($employee)->get('/hris/portal/my-leave-requests')->assertInertia(fn (Assert $page) => $page
        ->where('notifications.unreadCount', 2)
        ->where('notifications.items.0.id', $notice->id)
        ->where('notifications.items.0.type', 'leave'));
    $this->post(route('notifications.read', $notice))->assertStatus(303);
    expect($notice->fresh()->is_read)->toBeTrue();
})->with(['HR Office', 'HRMO Head']);

test('a working-day count matches range rows and credits from a Monday or Friday', function (string $start, string $end) {
    $actor = leaveEmployee();
    LeaveLedger::accrue($actor->employee, '2026-11', ['vacation' => 1250, 'sick' => 1250]);
    DB::table('attendance_holidays')->insert(['date' => '2026-12-22', 'name' => 'Fictional holiday']);
    $url = '/hris/leave-applications/quote';
    $input = ['from' => $start, 'range_day_type' => 'four_day_week'];

    $counted = $this->actingAs($actor)->postJson($url, $input + ['working_day_count' => 30])
        ->assertOk()->assertJsonCount(30, 'dates')->assertJsonPath('endsOn', $end)
        ->assertJsonPath('dates.0.date', $start)->assertJsonPath('dates.29.date', $end)
        ->assertJsonPath('dates.29.counted.position', 30)->json();
    $range = $this->postJson($url, $input + ['to' => $end])->assertOk()->json();

    foreach ($counted['dates'] as $index => $row) {
        expect($row['day_type'])->toBe('four_day_week')
            ->and($row['portion'])->toBe('whole')
            ->and(Carbon::parse($row['date'])->isWeekend())->toBeFalse()
            ->and($row['date'])->not->toBe('2026-12-22');
        unset($row['counted']);
        expect($row)->toBe($range['dates'][$index]);
    }
    expect($counted['days'])->toBe($range['days'])
        ->and($counted['creditQuote'])->toBe($range['creditQuote'])
        ->and($counted['inclusive'])->toBe($range['inclusive']);
})->with([
    'Monday' => ['2026-12-14', '2027-01-25'],
    'Friday' => ['2026-12-18', '2027-01-29'],
]);

test('counting dates reports all conflicts, invalid numbers, and the application limit', function () {
    $actor = leaveEmployee();
    $url = '/hris/leave-applications/quote';
    $this->actingAs($actor)->post('/hris/portal/my-leave-requests', leaveInput('Special Privilege Leave') + [
        'dates' => [['date' => '2026-12-21', 'portion' => 'am'], ['date' => '2026-12-22', 'portion' => 'pm']],
    ])->assertSessionHasNoErrors();
    $this->postJson($url, ['from' => '2026-12-18', 'working_day_count' => 4, 'preview_count' => true])
        ->assertOk()->assertExactJson(['endsOn' => '2026-12-23']);
    $this->postJson($url, [
        'from' => '2026-12-18', 'working_day_count' => 4,
        'dates' => [['date' => '2026-12-18', 'portion' => 'pm']],
    ])->assertUnprocessable()->assertJsonPath('errors.dates.0', 'These dates overlap existing dates: 2026-12-18, 2026-12-21, 2026-12-22.')
        ->assertJsonMissingPath('dates');

    foreach ([0, -1, 1.5] as $invalid) {
        $this->postJson($url, ['from' => '2027-01-04', 'working_day_count' => $invalid])
            ->assertUnprocessable()->assertJsonValidationErrors('working_day_count');
    }
    $this->postJson($url, ['from' => '2027-01-04', 'working_day_count' => 1, 'range_day_type' => 'regular_am'])
        ->assertUnprocessable()->assertJsonValidationErrors('dates');
    $this->postJson($url, ['from' => '2027-01-04', 'working_day_count' => 91])
        ->assertUnprocessable()->assertJsonPath('errors.dates.0', 'An application can contain up to 90 dates. Remove dates or enter a smaller number.');
    $rows = $this->postJson($url, ['from' => '2027-01-04', 'working_day_count' => 90])
        ->assertOk()->assertJsonCount(90, 'dates')->json('dates');
    $extraRow = ['date' => '2027-01-01', 'portion' => 'whole'];
    $this->postJson($url, ['from' => '2027-01-04', 'working_day_count' => 90, 'dates' => [$extraRow]])
        ->assertUnprocessable()->assertJsonValidationErrors('dates');
    $manualRows = array_map(fn (array $row) => ['date' => $row['date'], 'portion' => 'whole'], $rows);
    $this->postJson('/hris/portal/my-leave-requests', leaveInput('Vacation Leave') + ['dates' => [$extraRow, ...$manualRows], 'allow_unpaid' => true])
        ->assertUnprocessable()->assertJsonValidationErrors('dates');

    $head = leaveActor('HRMO Head');
    $this->actingAs($head)->patch('/hris/leave-administration/workweek', [
        'weekdays' => [1, 6], 'hours' => 8, 'charge_late' => false, 'low_vacation' => 2, 'max_dates_per_application' => 2,
    ])->assertSessionHasNoErrors();
    $this->actingAs($actor)->postJson($url, ['from' => '2027-01-04', 'working_day_count' => 3])
        ->assertUnprocessable()->assertJsonPath('errors.dates.0', 'An application can contain up to 2 dates. Remove dates or enter a smaller number.');
    $this->postJson($url, ['from' => '2027-01-04', 'working_day_count' => 2])
        ->assertOk()->assertJsonPath('endsOn', '2027-01-09');
});

test('counted leave rows can be removed and edited and the server rechecks their calendar positions', function () {
    $actor = leaveEmployee();
    $url = '/hris/leave-applications/quote';
    $store = '/hris/portal/my-leave-requests';
    $input = leaveInput('Vacation Leave') + ['allow_unpaid' => true];
    $rows = $this->actingAs($actor)->postJson($url, ['from' => '2026-12-18', 'working_day_count' => 3])
        ->assertOk()->json('dates');
    $rows = array_map(fn (array $row) => collect($row)->except('credit_value')->all(), $rows);

    $tampered = $rows;
    $tampered[2]['date'] = '2026-12-23';
    $this->postJson($store, $input + ['dates' => $tampered])->assertUnprocessable()->assertJsonValidationErrors('dates');
    $this->postJson($store, $input + ['dates' => [['date' => '2026-12-18', 'portion' => 'whole', 'counted' => []]]])
        ->assertUnprocessable()->assertJsonValidationErrors('dates.0.counted');
    DB::table('attendance_holidays')->insert(['date' => '2026-12-21', 'name' => 'Fictional holiday']);
    $this->postJson($store, $input + ['dates' => [$rows[2]]])->assertUnprocessable()
        ->assertJsonPath('errors.dates.0', 'The working calendar no longer matches the counted date 2026-12-22. Remove the affected dates and add them again.');
    $this->assertDatabaseCount('leave_applications', 0);
    DB::table('attendance_holidays')->where('date', '2026-12-21')->delete();

    $rows[2]['day_type'] = 'regular_pm';
    $edited = $this->postJson($url, ['dates' => [$rows[0], $rows[2]]])
        ->assertOk()->assertJsonCount(2, 'dates')->assertJsonPath('days', 1.5)
        ->assertJsonPath('dates.1.counted.position', 3)->assertJsonPath('dates.1.portion', 'pm')->json('dates');
    $edited = array_map(fn (array $row) => collect($row)->except('credit_value')->all(), $edited);
    $this->post($store, $input + ['dates' => $edited, 'endsOn' => '2027-01-05'])->assertSessionHasNoErrors();
    $leave = LeaveApplication::query()->sole();
    expect($leave->end_date)->toBe('2026-12-22')->and($leave->dates()->count())->toBe(2);
});

test('date edits report active overlaps before the form applies the update', function () {
    $actor = leaveEmployee();
    $dates = ['2027-09-06', '2027-09-07'];
    $this->actingAs($actor)->post('/hris/portal/my-leave-requests', leaveInput('Vacation Leave') + [
        'allow_unpaid' => true,
        'dates' => array_map(fn (string $date) => ['date' => $date, 'portion' => 'pm'], $dates),
    ])->assertSessionHasNoErrors();

    $url = '/hris/leave-applications/quote';
    $rows = array_map(fn (string $date) => ['date' => $date, 'portion' => 'am', 'day_type' => 'regular_am'], $dates);
    $this->postJson($url, ['dates' => $rows, 'changed_dates' => $dates])
        ->assertOk()->assertJsonPath('days', 1);

    $edited = array_map(fn (array $row) => array_replace($row, ['day_type' => 'regular']), $rows);
    $this->postJson($url, ['dates' => $edited, 'changed_dates' => $dates])
        ->assertUnprocessable()
        ->assertJsonPath('errors.dates.0', '2027-09-06 overlaps employee-filed application LR-0001. 2027-09-07 overlaps employee-filed application LR-0001.')
        ->assertJsonMissingPath('dates');
    $this->postJson($url, ['dates' => [$edited[1]]])->assertOk()->assertJsonCount(1, 'dates');
});

test('filing quote shows all seven credit rows and separates pending holds from available days', function () {
    $this->travelTo(Carbon::parse('2026-12-16 10:00:00', 'Asia/Manila'));
    $actor = leaveEmployee();
    $employee = $actor->employee;
    LeaveLedger::accrue($employee, '2026-11', ['vacation' => 3500, 'sick' => 2750]);
    $store = '/hris/portal/my-leave-requests';
    $quote = '/hris/leave-applications/quote';
    $this->actingAs($actor)->post($store, leaveInput('Vacation Leave') + [
        'dates' => [['date' => '2027-01-04', 'portion' => 'am']],
    ])->assertSessionHasNoErrors();
    $this->post($store, leaveInput('Special Privilege Leave') + [
        'dates' => [['date' => '2026-12-17', 'portion' => 'whole']],
    ])->assertSessionHasNoErrors();

    $rows = collect($this->postJson($quote, [])->assertOk()->json('creditRows'))->keyBy('code');
    expect($rows->keys()->all())->toBe(['vacation', 'sick', 'wellness', 'special_privilege', 'solo_parent', 'maternity', 'forced'])
        ->and((float) $rows['vacation']['balance'])->toBe(3.0)
        ->and((float) $rows['vacation']['held'])->toBe(0.5)
        ->and((float) $rows['sick']['balance'])->toBe(2.75)
        ->and((float) $rows['wellness']['balance'])->toBe(5.0)
        ->and((float) $rows['special_privilege']['balance'])->toBe(2.0)
        ->and((float) $rows['special_privilege']['held'])->toBe(1.0)
        ->and($rows['solo_parent']['eligible'])->toBeFalse()
        ->and($rows['maternity']['eligible'])->toBeFalse()
        ->and((float) $rows['forced']['balance'])->toBe(5.0);
    expect($rows['vacation']['typeIds'])->toBe([leaveInput('Vacation Leave')['leave_type_id']]);

    $this->postJson($store, leaveInput('Solo Parent Leave') + [
        'dates' => [['date' => '2026-12-18', 'portion' => 'whole']],
    ])->assertUnprocessable()->assertJsonValidationErrors('leave_type_id');

    $head = leaveActor('HRMO Head');
    $employee->forceFill(['leave_solo_parent_eligible' => true, 'leave_maternity_eligible' => true])->save();
    $other = leaveEmployee()->employee;
    $this->actingAs($head)->postJson($quote, ['employee_id' => $employee->id])
        ->assertOk()->assertJsonPath('creditRows.4.eligible', true)->assertJsonPath('creditRows.5.eligible', true);
    $this->postJson($quote, ['employee_id' => $other->id])
        ->assertOk()->assertJsonPath('creditRows.0.balance', 0)->assertJsonPath('creditRows.4.eligible', false);
    $this->postJson('/hris/leave-applications/on-behalf', leaveInput('Maternity Leave') + [
        'employee_id' => $other->id, 'dates' => [['date' => '2026-12-18', 'portion' => 'whole']],
    ])->assertUnprocessable()->assertJsonValidationErrors('leave_type_id');
});
