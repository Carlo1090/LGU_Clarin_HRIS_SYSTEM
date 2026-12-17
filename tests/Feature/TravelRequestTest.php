<?php

use App\Attendance\Services\AttendanceLogParser;
use App\Leave\LeaveLedger;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function travelActor(string $role): User
{
    $user = User::factory()->create(['role_id' => Role::firstOrCreate(['name' => $role, 'guard_name' => 'web'])->id]);
    if ($role === 'Employee') {
        $employee = Employee::factory()->create(['user_id' => $user->id, 'profile_review_status' => 'approved', 'employment_status' => 'active', 'appointment_status' => 'P']);
        $user->forceFill(['employee_id' => $employee->id])->save();
    }

    return $user;
}

/** @param list<array{date: string, portion: string}> $dates */
function travelInput(array $dates): array
{
    return ['location' => 'Fictional Cedar Hall', 'purpose' => 'Demo records workshop', 'dates' => $dates];
}

test('travel filing, per-date decisions, overlap checks and cancellation update DTR without charging credits', function () {
    $actor = travelActor('Employee');
    $other = travelActor('Employee');
    $officer = travelActor('HR Office');
    $head = travelActor('HRMO Head');
    $employee = $actor->employee;
    $employee->forceFill(['biometric_id' => 115])->save();
    LeaveLedger::adjust($employee, $head, 'vacation', 3000, 'Fictional opening balance');
    DB::table('attendance_holidays')->insert(['date' => '2026-11-06', 'name' => 'Fictional holiday']);
    $portal = '/hris/travel-requests/on-behalf';
    $dtr = "/hris/attendance/dtr/{$employee->id}?month=2026-11&period=full";
    $quote = '/hris/leave-applications/quote';
    $this->actingAs($actor)->post($portal)->assertForbidden();
    $this->actingAs($officer)->post($portal, travelInput([]) + ['employee_id' => $employee->id])->assertSessionHasErrors('dates');
    $this->postJson($quote, ['request_type' => 'travel', 'employee_id' => $employee->id, 'from' => '2026-11-06', 'to' => '2026-11-09'])
        ->assertJsonPath('days', 1)->assertJsonPath('dates.0.date', '2026-11-09')
        ->assertJsonPath('skipped.2026-11-06', 'Fictional holiday')->assertJsonPath('skipped.2026-11-07', 'Weekend')
        ->assertJsonMissingPath('balances');

    $this->post($portal, travelInput([
        ['date' => '2026-11-02', 'portion' => 'whole'],
        ['date' => '2026-11-03', 'portion' => 'am'],
        ['date' => '2026-11-05', 'portion' => 'whole'],
        ['date' => '2026-11-09', 'portion' => 'whole'],
    ]) + ['employee_id' => $employee->id])->assertSessionHasNoErrors();
    $travel = TravelOrder::query()->sole();
    expect($travel->employee_id)->toBe($employee->id)->and($travel->travel_order_no)->toBe('TO-0001');
    $this->assertDatabaseCount('leave_applications', 0);
    $this->post($portal, travelInput([['date' => '2026-11-03', 'portion' => 'am']]) + ['employee_id' => $employee->id])
        ->assertSessionHasErrors(['dates' => '2026-11-03: Overlaps travel request TO-0001.']);
    $this->actingAs($actor)->post('/hris/portal/my-leave-requests', [
        'leave_type_id' => LeaveType::where('name', 'Special Privilege Leave')->value('id'),
        'reason' => 'Within the Philippines', 'dates' => [['date' => '2026-11-03', 'portion' => 'am']],
    ])->assertSessionHasErrors(['dates' => '2026-11-03 overlaps travel request TO-0001.']);
    $this->get('/hris/portal/my-travel-requests')->assertForbidden();
    $this->actingAs($other)->get('/hris/travel-requests')->assertNotFound();
    $this->post("/hris/travel-requests/{$travel->id}/review", [])->assertForbidden();
    $this->post('/hris/portal/my-leave-requests', [
        'leave_type_id' => LeaveType::where('name', 'Special Privilege Leave')->value('id'),
        'reason' => 'Within the Philippines', 'dates' => [['date' => '2026-11-02', 'portion' => 'whole']],
    ])->assertSessionHasNoErrors();

    $this->actingAs($head)->getJson($dtr)->assertJsonMissingPath('records.2')->assertJsonPath('summary.absent', 0);
    $record = "/hris/travel-requests/{$travel->id}";
    $this->actingAs($officer)->post("$record/recommend", ['recommendation' => 'approval'])->assertForbidden();
    $this->get('/hris/leave-applications?request_type=travel')->assertInertia(fn (Assert $page) => $page
        ->where('requestType', 'travel')->where('records.data.0.request_type', 'Travel')->where('records.data.0.days_requested', 3.5)
        ->where("travelForms.{$travel->id}.location", 'Fictional Cedar Hall'));
    $this->get('/hris/leave-applications?request_type=leave')->assertInertia(fn (Assert $page) => $page
        ->has('records.data', 1)->where('records.data.0.request_type', 'Leave'));
    $this->get('/hris/leave-applications?request_type=all&date=2026-11-02')->assertInertia(fn (Assert $page) => $page
        ->has('records.data', 2)->where('leaveSummary.pending', 2));
    $this->get('/hris/leave-applications?request_type=all&q=Cedar')->assertInertia(fn (Assert $page) => $page
        ->has('records.data', 1)->where('records.data.0.request_type', 'Travel'));

    $choices = $travel->dates->map(fn ($day) => ['id' => $day->id, 'status' => $day->date === '2026-11-05' ? 'rejected' : 'approved'])->all();
    $this->actingAs($head)->post("$record/review", ['dates' => $choices])->assertSessionHasErrors('dates');
    expect($travel->dates()->where('status', 'pending')->count())->toBe(4);
    $choices[2]['reason'] = 'Fictional scheduling conflict';
    $this->post("$record/review", ['dates' => $choices])->assertSessionHasNoErrors();
    $this->getJson($dtr)->assertJsonPath('records.2.remarks', 'Travel')
        ->assertJsonPath('records.3.remarks', 'Travel (AM)')
        ->assertJsonMissingPath('records.4')->assertJsonMissingPath('records.5')
        ->assertJsonPath('records.6.remarks', 'Holiday')->assertJsonMissingPath('records.7')
        ->assertJsonPath('records.9.remarks', 'Travel')->assertJsonPath('summary.travel', 3);
    $this->actingAs($actor)->getJson($dtr)->assertOk()
        ->assertJsonPath('records.2.remarks', 'Travel')->assertJsonPath('records.2.source', null);
    $this->actingAs($head);
    $logs = "115\t2026-11-02 08:00:00\t1\t0\t1\t0\n115\t2026-11-03 13:10:00\t1\t0\t1\t0\n115\t2026-11-03 16:45:00\t1\t0\t1\t0\n116\t2026-11-06 08:00:00\t1\t0\t1\t0\n";
    app(AttendanceLogParser::class)->import(UploadedFile::fake()->createWithContent('fictional-travel.dat', $logs), $head);
    $this->getJson($dtr)->assertJsonPath('records.2.travelPunchReview', true)->assertJsonPath('punchTimes.2', ['08:00:00'])
        ->assertJsonPath('records.3.remarks', 'Travel (AM) / Late / Undertime')
        ->assertJsonPath('records.3.lateMinutes', 10)->assertJsonPath('records.3.undertimeMinutes', 15)
        ->assertJsonPath('records.5.remarks', 'Absent')->assertJsonPath('summary.absent', 2);
    $this->post("$record/cancel", ['date_id' => $travel->dates[3]->id, 'reason' => 'Fictional withdrawal'])->assertSessionHasNoErrors();
    $this->getJson($dtr)->assertJsonMissingPath('records.9')->assertJsonPath('summary.travel', 2);
    $this->post("$record/cancel", ['reason' => 'Fictional trip cancelled'])->assertSessionHasNoErrors();
    $this->getJson($dtr)->assertJsonPath('summary.travel', 0);
    expect($travel->refresh()->status)->toBe('cancelled')
        ->and(LeaveLedger::balances($employee->id)['vacation'])->toBe(3000);
    expect(DB::table('leave_credit_ledger')->where('employee_id', $employee->id)->count())->toBe(1);
    expect(DB::table('audit_logs')->where('action', 'attendance.dtr_remark_changed')->count())->toBe(6);
});

test('both HR roles can file travel on behalf and cannot review their own filing at their respective stage', function (string $role) {
    $employee = travelActor('Employee')->employee;
    $filer = travelActor($role);
    $officer = travelActor('HR Office');
    $head = travelActor('HRMO Head');
    $this->actingAs($filer)->get('/hris/leave-applications/create')->assertOk();
    $this->post('/hris/travel-requests/on-behalf', travelInput([['date' => '2026-12-23', 'portion' => 'pm']]) + ['employee_id' => $employee->id])
        ->assertSessionHasNoErrors();
    $travel = TravelOrder::query()->sole();
    expect($travel->filed_on_behalf_by)->toBe($filer->id);
    $this->get('/hris/leave-applications?request_type=travel')->assertInertia(fn (Assert $page) => $page
        ->where("travelForms.{$travel->id}.filedOnBehalf", true)->where("travelForms.{$travel->id}.filedBy", $filer->name));
    $record = "/hris/travel-requests/{$travel->id}";
    $this->post("$record/recommend", ['recommendation' => 'approval'])->assertForbidden();
    $this->actingAs($officer)->post("$record/recommend", ['recommendation' => 'approval'])->assertForbidden();
    $payload = ['dates' => [['id' => $travel->dates()->sole()->id, 'status' => 'approved']]];
    $this->actingAs($filer)->post("$record/review", $payload)->assertForbidden();
    $this->actingAs($head)->post("$record/review", $payload)->assertSessionHasNoErrors();
})->with(['HR Office', 'HRMO Head']);

test('travel blocks overlapping portions and accepts an opposite half', function () {
    $actor = travelActor('Employee');
    $head = travelActor('HRMO Head');
    $date = '2026-12-23';
    $this->actingAs($actor)->post('/hris/portal/my-leave-requests', [
        'leave_type_id' => LeaveType::where('name', 'Special Privilege Leave')->value('id'),
        'reason' => 'Within the Philippines', 'dates' => [['date' => $date, 'portion' => 'am']],
    ])->assertSessionHasNoErrors();
    $path = '/hris/travel-requests/on-behalf';
    $employee = ['employee_id' => $actor->employee_id];
    $this->actingAs($head)->post($path, travelInput([['date' => $date, 'portion' => 'am']]) + $employee)
        ->assertSessionHasErrors(['dates' => $date.': Overlaps employee-filed application LR-0001.']);
    $this->post($path, travelInput([['date' => $date, 'portion' => 'pm']]) + $employee)->assertSessionHasNoErrors();
});

test('Head-filed travel waits for authorized independent approval and role permissions can be revoked', function () {
    $owner = travelActor('Employee');
    $head = travelActor('HRMO Head');
    $officer = travelActor('HR Office');
    $date = '2026-12-23';
    $portal = '/hris/portal/my-travel-requests';
    $path = '/hris/travel-requests/on-behalf';
    $payload = travelInput([['date' => $date, 'portion' => 'whole']]) + ['employee_id' => $owner->employee_id];

    $this->actingAs($owner)->post($portal, $payload)->assertForbidden();
    $this->get($portal)->assertForbidden();
    $this->get('/hris/travel-requests/create')->assertNotFound();
    $this->postJson('/hris/leave-applications/quote', ['request_type' => 'travel'])->assertForbidden();
    $this->actingAs($head)->post($path, $payload)->assertSessionHasNoErrors();
    $travel = TravelOrder::query()->sole();
    $review = "/hris/travel-requests/{$travel->id}/review";
    $decision = ['dates' => [['id' => $travel->dates()->sole()->id, 'status' => 'approved']]];
    $this->post($review, $decision)->assertForbidden();
    $this->actingAs($officer)->get('/hris/leave-applications?request_type=travel')
        ->assertInertia(fn (Assert $page) => $page
            ->where("travelForms.{$travel->id}.canReview", false)
            ->where("travelForms.{$travel->id}.reviewNotice", 'Waiting for an authorized approver.'));
    $this->post($review, $decision)->assertForbidden();
    $permissions = '/hris/roles/'.$officer->role_id.'/permissions';
    $this->actingAs($head)->patch($permissions, ['create' => false, 'approve' => true])->assertSessionHasNoErrors();
    $this->actingAs($officer->fresh())->get('/hris/leave-applications?request_type=travel')
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewTravelRequests', true)
            ->where('canFileTravelOnBehalf', false)
            ->where("travelForms.{$travel->id}.canReview", true));
    $this->post($path, $payload)->assertForbidden();
    $this->post($review, $decision)->assertRedirect()->assertSessionHasNoErrors();
    $this->postJson($review, $decision)->assertUnprocessable()->assertJsonValidationErrors('dates');
    $this->actingAs($head)->patch($permissions, ['create' => false, 'approve' => false])->assertSessionHasNoErrors();
    $this->actingAs($officer->fresh())->get('/hris/travel-requests')->assertNotFound();
    $this->post($path, $payload)->assertForbidden();
    $this->get('/hris/leave-applications?request_type=travel')->assertForbidden();
    $this->get('/hris/leave-applications/create')->assertInertia(fn (Assert $page) => $page->where('travelAllowed', false));
    expect($travel->refresh()->decided_by)->toBe($officer->id);
    expect($owner->notifications()->where('type', 'travel')->orderBy('id')->pluck('title')->all())
        ->toBe(['Travel request filed', 'Travel decision recorded']);
    expect($officer->notifications()->where('type', 'travel')->exists())->toBeFalse();
});
