<?php

use App\Attendance\Services\AttendanceLogParser;
use App\Attendance\Services\AttendanceRecomputer;
use App\Leave\LeaveLedger;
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

test('dated leave reserves credits, finalizes each date, updates attendance and reverses on cancellation', function () {
    $this->travelTo(Carbon::parse('2026-12-13 10:00:00', 'Asia/Manila'));
    $actor = leaveEmployee();
    $officer = leaveActor('HR Office');
    $head = leaveActor('HRMO Head');
    $employee = $actor->employee;
    LeaveLedger::adjust($employee, $head, 'vacation', 125, 'Fictional opening balance');
    LeaveLedger::adjust($employee, $head, 'sick', 275, 'Fictional opening balance');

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
        ->and(LeaveLedger::balances($employee->id))->toBe(['vacation' => 0, 'sick' => 275]);
    $this->post($portal, leaveInput('Special Privilege Leave') + ['dates' => [['date' => '2026-12-15', 'portion' => 'pm']]])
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
    LeaveLedger::adjust($employee, $head, 'vacation', 100, 'Fictional adjustment before final review');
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
    expect(LeaveLedger::balances($employee->id)['vacation'])->toBe(350);
    $this->assertDatabaseHas('leave_credit_ledger', ['entry' => 'reversal', 'units' => 75, 'leave_application_date_id' => $dates[1]->id]);
    $this->post("{$record}/cancel", ['reason' => 'Fictional remainder'])->assertSessionHasNoErrors();
    expect($leave->refresh()->status)->toBe('cancelled')->and($leave->credit_snapshot)->toBe($snapshot);
    expect(DB::table('audit_logs')->where('action', 'like', 'leave.%')->count())->toBe(11)
        ->and(DB::table('audit_logs')->where('action', 'attendance.dtr_remark_changed')->count())->toBe(4);
});

test('monetization and terminal leave record the selection without dates or credit deductions', function (string $reason) {
    $actor = leaveEmployee();
    $officer = leaveActor('HR Office');
    $head = leaveActor('HRMO Head');
    LeaveLedger::adjust($actor->employee, $head, 'vacation', 100, 'Opening demo credits');
    LeaveLedger::adjust($actor->employee, $head, 'sick', 200, 'Opening demo credits');

    $portal = '/hris/portal/my-leave-requests';
    $this->actingAs($actor)->post($portal, leaveInput('Special Privilege Leave', $reason))
        ->assertSessionHasNoErrors();
    $leave = LeaveApplication::query()->sole();
    expect($leave->start_date)->toBeNull()->and($leave->end_date)->toBeNull()->and($leave->credit_only)->toBe($reason)
        ->and($leave->reason)->toBe($reason)->and((float) $leave->days_requested)->toBe(0.0)
        ->and(LeaveLedger::balances($actor->employee_id))->toBe(['vacation' => 100, 'sick' => 200]);
    $this->assertDatabaseCount('leave_application_dates', 0);
    $record = "/hris/leave-applications/{$leave->id}";
    $this->actingAs($officer)->post("{$record}/recommend", ['recommendation' => 'approval'])->assertSessionHasNoErrors();
    $this->actingAs($head)->post("{$record}/review", ['decision' => 'approved'])->assertSessionHasNoErrors();
    expect($leave->refresh()->final_decision['other'])->toBe($reason);
    expect(LeaveLedger::balances($actor->employee_id))->toBe(['vacation' => 100, 'sick' => 200]);
    $this->post("{$record}/cancel", ['reason' => 'Fictional withdrawal'])->assertSessionHasNoErrors();
    expect(LeaveLedger::balances($actor->employee_id))->toBe(['vacation' => 100, 'sick' => 200]);
})->with(['Monetization of Leave Credits', 'Terminal Leave']);

test('on behalf requires independent review and preserves filing date', function () {
    config(['leave.hrmo_can_file_for_any_employee' => false]);
    $this->travelTo(Carbon::parse('2026-12-13 10:00:00', 'Asia/Manila'));
    $filer = leaveActor('HRMO Head');
    $head = leaveActor('HRMO Head');
    $officer = leaveActor('HR Office');
    $linked = leaveEmployee();
    $employee = Employee::factory()->create();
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
    expect(LeaveLedger::balances($actor->employee_id)['sick'])->toBe(275);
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
})->with(['HR Office', 'HRMO Head']);
