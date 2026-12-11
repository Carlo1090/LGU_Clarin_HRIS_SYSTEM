<?php

use App\Attendance\Models\DepartmentSchedule;
use App\Models\AttendanceImport;
use App\Models\AttendancePunch;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Models\PlantillaItem;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('employee portal returns only the signed-in employee records', function () {
    $this->withoutVite();
    $this->travelTo(Carbon::parse('2026-10-31 17:00:00 UTC'));
    $role = Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
    $user = User::factory()->create(['role_id' => $role->id]);
    $employee = Employee::factory()->create(['profile_review_status' => 'approved', 'user_id' => $user->id, 'biometric_id' => 1090]);
    $user->forceFill(['employee_id' => $employee->id])->save();

    AttendanceRecord::factory()->create(['employee_id' => $employee->id, 'attendance_date' => '2026-11-03']);
    AttendanceRecord::factory()->create(['attendance_date' => '2026-11-04']);
    $other = Employee::factory()->create(['biometric_id' => 1091, 'profile_review_status' => 'approved']);
    $batch = AttendanceImport::create(['file_name' => 'included.dat', 'status' => 'completed']);
    $excluded = AttendanceImport::create(['file_name' => 'excluded.dat', 'status' => 'completed']);
    $excluded->forceFill(['excluded_at' => now()])->save();
    foreach ([
        ['2026-11-03 08:00:00', 1090, $batch],
        ['2026-11-04 08:00:00', 1091, $batch],
        ['2026-11-05 08:00:00', 1090, $batch],
        ['2026-11-06 08:00:00', 1090, $batch],
        ['2026-11-06 12:00:00', 1090, $batch],
        ['2026-11-06 13:00:00', 1090, $batch],
        ['2026-11-06 17:00:00', 1090, $batch],
        ['2026-11-08 08:00:00', 1091, $batch],
        ['2026-11-09 08:00:00', 1090, $excluded],
    ] as [$timestamp, $biometricId, $import]) {
        AttendancePunch::create([
            'attendance_import_id' => $import->id,
            'biometric_id' => $biometricId,
            'machine_user_id' => $biometricId,
            'punched_at' => $timestamp,
        ]);
    }

    DB::table('attendance_holidays')->insert(['date' => '2026-11-07', 'name' => 'Demo holiday']);
    $path = '/hris/portal/my-attendance';
    $this->getJson($path)->assertUnauthorized();
    $this->actingAs($user)->get($path.'?month=2026-11&view=calendar&status=needs_review')
        ->assertInertia(fn (Assert $page) => $page
            ->component('hris/my-attendance')
            ->where('hrisNavigation.0.href', '/hris/portal/my-attendance')
            ->where('hrisNavigation.1.href', '/hris/portal/my-leave-requests')
            ->where('dtrPreviewUrl', "/hris/attendance/dtr/{$employee->id}")
            ->where('today', '2026-11-01')
            ->where('copy.title', 'My attendance'));

    $this->getJson($path)->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('month', '2026-11')
        ->assertJsonCount(3, 'days')
        ->assertJsonPath('days.0.date', '2026-11-06')
        ->assertJsonPath('days.0.minutes_worked', 480)
        ->assertJsonPath('days.0.status', 'complete')
        ->assertJsonPath('days.0.punches.2', ['time' => '13:00:00', 'slot' => 'pm_in'])
        ->assertJsonMissingPath('days.0.late_minutes')
        ->assertJsonPath('days.1.date', '2026-11-05')
        ->assertJsonPath('days.1.first_punch', '08:00:00')
        ->assertJsonPath('days.1.last_punch', null)
        ->assertJsonPath('days.1.minutes_worked', null)
        ->assertJsonPath('days.1.review_reason', 'no_afternoon')
        ->assertJsonPath('days.2.date', '2026-11-03')
        ->assertJsonPath('summary', ['days_with_punches' => 3, 'minutes_worked' => 960, 'needs_review' => 1, 'corrections_pending' => 0])
        ->assertJsonPath('meta.punctuality', false)
        ->assertJsonPath('meta.last_import_date', '2026-11-08')
        ->assertJsonPath('meta.holidays.2026-11-07', 'Demo holiday');

    $this->getJson($path.'?month=2026-10')->assertOk()->assertJsonCount(0, 'days');
    $this->getJson($path.'?month=2026-13')->assertUnprocessable()->assertJsonValidationErrors('month');
    $this->getJson($path."?month=2026-11&employee={$other->id}")->assertForbidden();
    $this->get('/hris/portal/staffing')->assertForbidden();
    app()->setLocale('fil');
    $this->get($path)->assertInertia(fn (Assert $page) => $page->where('copy.title', 'Aking pagpasok'));

    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $this->actingAs($hr)->getJson($path)->assertForbidden();
    $user->forceFill(['employee_id' => $other->id])->save();
    $this->actingAs($user->fresh())->getJson($path)->assertForbidden();
});

test('the monthly attendance endpoint assigns overnight punches to their work date', function () {
    config(['attendance.self_service_punctuality' => true]);
    $role = Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
    $user = User::factory()->for($role)->create();
    $employee = Employee::factory()->create(['user_id' => $user->id, 'biometric_id' => 1090, 'profile_review_status' => 'approved']);
    $user->forceFill(['employee_id' => $employee->id])->save();
    DepartmentSchedule::create([
        'department_id' => $employee->department_id, 'effective_from' => '2026-10-01',
        'am_in' => '20:00', 'am_out' => '23:30', 'pm_in' => '00:30', 'pm_out' => '05:00',
        'crosses_midnight' => true, 'grace_minutes' => 5,
    ]);
    $import = AttendanceImport::create(['file_name' => 'shift.dat', 'status' => 'completed']);
    foreach (['2026-10-31 20:10:00', '2026-10-31 23:30:00', '2026-11-01 00:30:00', '2026-11-01 04:55:00'] as $timestamp) {
        AttendancePunch::create([
            'attendance_import_id' => $import->id, 'biometric_id' => 1090,
            'machine_user_id' => 1090, 'punched_at' => $timestamp,
        ]);
    }

    $path = '/hris/portal/my-attendance';
    $this->actingAs($user)->getJson($path.'?month=2026-10')->assertOk()
        ->assertJsonCount(1, 'days')
        ->assertJsonPath('days.0.date', '2026-10-31')
        ->assertJsonPath('days.0.status', 'complete')
        ->assertJsonPath('days.0.last_punch', '04:55:00')
        ->assertJsonPath('days.0.minutes_worked', 465)
        ->assertJsonPath('days.0.late_minutes', 5)
        ->assertJsonPath('days.0.undertime_minutes', 5)
        ->assertJsonPath('meta.last_import_date', '2026-11-01');
    $this->getJson($path.'?month=2026-11')->assertOk()->assertJsonCount(0, 'days');

    $dtr = "/hris/attendance/dtr/{$employee->id}";
    $this->getJson($dtr)->assertOk()
        ->assertJsonPath('month', '2026-10')
        ->assertJsonPath('records.31.amIn', '20:10')
        ->assertJsonPath('records.31.pmOut', '04:55')
        ->assertJsonPath('punchTimes.31', ['20:10:00', '23:30:00', '00:30:00', '04:55:00'])
        ->assertJsonMissingPath('punchProblems.31');
    $this->getJson($dtr.'?month=2026-11')->assertOk()->assertJsonMissingPath('punchTimes.1');
});

test('attendance corrections use device-local time for the same day and reject future times', function () {
    $this->travelTo(Carbon::parse('2026-11-25 22:00:00 UTC'));
    $role = Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
    $user = User::factory()->for($role)->create();
    $employee = Employee::factory()->create([
        'user_id' => $user->id, 'biometric_id' => 1090, 'profile_review_status' => 'approved',
    ]);
    $user->forceFill(['employee_id' => $employee->id])->save();
    $import = AttendanceImport::create(['file_name' => 'early-shift.dat', 'status' => 'completed']);
    AttendancePunch::create([
        'attendance_import_id' => $import->id, 'biometric_id' => 1090,
        'machine_user_id' => 1090, 'punched_at' => '2026-11-26 05:00:00',
    ]);
    $path = '/hris/attendance/corrections';
    $request = [
        'work_date' => '2026-11-26', 'slot' => 'am_in', 'proposed_at' => '2026-11-26T05:30',
        'reason' => 'Entry time needs correction', 'evidence' => 'Memo for early shift',
    ];

    $this->actingAs($user)->post($path, array_replace($request, ['proposed_at' => '2026-11-26T06:01']))
        ->assertSessionHasErrors('proposed_at');
    $this->post($path, $request)->assertRedirect($path.'?month=2026-11');
    $this->assertDatabaseHas('attendance_corrections', ['employee_id' => $employee->id, 'proposed_at' => '2026-11-26 05:30:00']);
});

test('HR navigation includes attendance records and omits a separate corrections entry', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);

    $this->actingAs($hr)->get('/hris/attendance')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('hrisNavigation.0.href', '/hris/attendance')
            ->where('hrisNavigation.1.href', '/hris/employees')
            ->where('hrisNavigation.2.href', '/hris/leave-applications')
            ->where('canViewAttendanceCorrections', true)
            ->where('hrisNavigation', fn ($items) => ! collect($items)->contains('title', 'Attendance corrections')));

    $this->get('/hris/attendance-corrections')->assertRedirect('/hris/attendance/corrections');
});

test('DTR preview returns the selected cutoff and respects attendance access', function () {
    $this->withoutVite();

    $employeeRole = Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
    $user = User::factory()->create(['role_id' => $employeeRole->id]);
    $employee = Employee::factory()->create(['profile_review_status' => 'approved', 'user_id' => $user->id]);
    $user->forceFill(['employee_id' => $employee->id])->save();
    $other = Employee::factory()->create();

    foreach (['2026-10-15', '2026-10-16', '2026-11-01'] as $date) {
        AttendanceRecord::factory()->create([
            'employee_id' => $employee->id,
            'attendance_date' => $date,
            'time_in' => $date.' 07:35:21',
            'time_out' => null,
            'status' => 'on_leave',
        ]);
    }

    $url = "/hris/attendance/dtr/{$employee->id}?month=2026-10&period=second";
    $this->actingAs($user)->get($url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('hris/daily-time-record')
            ->where('periodLabel', 'October 16–31, 2026')
            ->has('records', 1)
            ->where('records.16.amIn', '07:35')
            ->where('records.16.pmOut', null)
            ->where('records.16.remarks', 'On leave'));
    $this->getJson($url)
        ->assertOk()
        ->assertJsonPath('period', 'second')
        ->assertJsonCount(1, 'records')
        ->assertJsonPath('records.16.amIn', '07:35');
    $this->getJson("/hris/attendance/dtr/{$employee->id}?period=invalid")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('period');
    $this->get("/hris/attendance/dtr/{$other->id}")->assertForbidden();
    $this->getJson("/hris/attendance/dtr/{$other->id}")->assertForbidden();

    $departmentHeadRole = Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web']);
    $head = User::factory()->create(['role_id' => $departmentHeadRole->id, 'employee_id' => $employee->id]);
    $this->actingAs($head)->get($url)->assertOk();
    $this->get("/hris/attendance/dtr/{$other->id}")->assertOk();

    $hrRole = Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web']);
    $hr = User::factory()->create(['role_id' => $hrRole->id]);
    $this->actingAs($hr)
        ->get("/hris/attendance/dtr/{$employee->id}?month=2026-10")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('hris/daily-time-record')
            ->where('period', 'second')
            ->where('workspace.employeeNumber', $employee->employee_number)
            ->has('workspace.reviewDays', 0)
            ->has('records', 1));
});

test('DTR demo shows a sample workday, undertime and leave without creating attendance', function () {
    $this->withoutVite();
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);

    $this->actingAs($hr)->get('/hris/attendance/dtr/demo')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('hris/daily-time-record')
            ->where('demo', true)
            ->where('officialHours', '08:00–12:00 / 13:00–17:00')
            ->where('records.19', ['amIn' => '07:55', 'amOut' => '12:02', 'pmIn' => '12:58', 'pmOut' => '17:05'])
            ->where('records.20.undertimeHours', 0)
            ->where('records.20.undertimeMinutes', 20)
            ->where('records.21.remarks', 'PM vacation leave')
            ->missing('records.21.pmIn'));
    $this->assertDatabaseCount('attendance_records', 0);
    $this->getJson('/hris/attendance/dtr/demo')
        ->assertOk()
        ->assertJsonPath('demo', true)
        ->assertJsonPath('records.20.undertimeMinutes', 20);

    $other = User::factory()->for(Employee::factory()->state(['profile_review_status' => 'approved']))->create(['role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id]);
    $this->actingAs($other)->getJson('/hris/attendance/dtr/demo')->assertOk();
});

test('mayor staffing shows summary counts and employee pages are forbidden', function () {
    $role = Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web']);
    $user = User::factory()->create(['role_id' => $role->id]);
    $department = Department::factory()->create(['name' => 'Treasury']);
    $position = Position::factory()->create(['department_id' => $department->id]);
    Employee::factory()->create(['department_id' => $department->id, 'position_id' => $position->id]);

    $this->actingAs($user)->get('/hris/portal/staffing')
        ->assertInertia(fn (Assert $page) => $page
            ->component('hris/portal')
            ->has('records.data', 1)
            ->where('records.data.0', ['Treasury', $department->code, 1, 0]));

    PlantillaItem::create([
        'department_id' => $department->id,
        'position_id' => $position->id,
        'item_number' => 'MTO-1',
        'allocated_count' => 4,
        'filled_count' => 1,
        'fiscal_year' => now()->year,
        'status' => 'active',
    ]);

    $this->get('/hris/portal/plantilla-summary')
        ->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0', ['Treasury', 4, 1, 3]));

    $this->get('/hris/portal/my-profile')->assertForbidden();
});

test('employees see only generated payslips for their own released payroll', function () {
    $role = Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
    $user = User::factory()->create(['role_id' => $role->id]);
    $employee = Employee::factory()->create(['profile_review_status' => 'approved', 'user_id' => $user->id]);
    $user->forceFill(['employee_id' => $employee->id])->save();

    $released = PayrollPeriod::factory()->create(['code' => 'RELEASED', 'released_at' => now()->subDay()]);
    $unreleased = PayrollPeriod::factory()->create();
    foreach ([[$employee, $released], [$employee, $unreleased], [Employee::factory()->create(), $released]] as [$owner, $period]) {
        $payroll = Payroll::factory()->create([
            'employee_id' => $owner->id,
            'payroll_period_id' => $period->id,
            'status' => 'approved',
        ]);
        Payslip::create([
            'payroll_id' => $payroll->id,
            'employee_id' => $owner->id,
            'generated_at' => now(),
        ]);
    }

    $this->actingAs($user)->get('/hris/portal/my-payslips')
        ->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 1)
            ->where('records.data.0.0', 'RELEASED'));
});

test('employees can submit pending leave for themselves and cannot submit overlapping requests', function () {
    $role = Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
    $user = User::factory()->create(['role_id' => $role->id]);
    $employee = Employee::factory()->create(['profile_review_status' => 'approved', 'user_id' => $user->id]);
    $user->forceFill(['employee_id' => $employee->id])->save();
    $other = Employee::factory()->create();
    $type = LeaveType::factory()->create(['name' => 'A Custom Leave', 'is_active' => true]);
    $url = '/hris/portal/my-leave-requests';
    $data = [
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-23',
        'end_date' => '2026-11-24',
        'days_requested' => 2,
        'reason' => 'Personal leave',
        'commutation' => true,
        'employee_id' => $other->id,
        'status' => 'approved',
    ];

    $this->actingAs($user)->post($url, $data)->assertRedirect($url);
    $this->assertDatabaseHas('leave_applications', [
        'employee_id' => $employee->id,
        'status' => 'pending',
        'approved_by' => null,
        'commutation' => true,
    ]);
    $this->post($url, $data)->assertSessionHasErrors('start_date');
    $this->assertDatabaseCount('leave_applications', 1);
    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('leaveApplicant.firstName', $employee->first_name)
        ->where('leaveApplicant.lastName', $employee->last_name)
        ->has('leaveTypes', 14)
        ->where('leaveTypes.1.id', $type->id)
        ->where('leaveTypes.1.description', $type->description)
        ->where('leaveTypes.2.name', 'Adoption Leave')
        ->where('leaveTypes.2.description', fn (string $description) => str_contains($description, 'R.A. No. 8552'))
        ->has('records.data', 1)
        ->where('records.data.0.4', 'pending'));
});

test('only HR Office and HRMO Head can approve leave and each approval charges the balance once', function () {
    $employee = Employee::factory()->create();
    $type = LeaveType::factory()->create(['is_paid' => true]);
    $leave = $employee->leaveApplications()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-23',
        'end_date' => '2026-11-24',
        'days_requested' => 2,
        'reason' => 'Personal leave',
        'status' => 'pending',
    ]);

    $hrOffice = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $hrmo = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id]);
    $employeeUser = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id]);
    $employeeProfile = Employee::factory()->create(['profile_review_status' => 'approved', 'user_id' => $employeeUser->id]);
    $employeeUser->forceFill(['employee_id' => $employeeProfile->id])->save();
    $url = "/hris/leave-applications/{$leave->id}/review";

    $this->actingAs($employeeUser)->post($url, ['decision' => 'advance'])->assertForbidden();
    $this->actingAs($hrmo)->get('/hris/leave-applications')->assertInertia(fn (Assert $page) => $page
        ->where('leaveReviewStages.hr_validated.1', 'Approve leave')
        ->where('leaveReviewStages.pending.1', 'Approve leave')
        ->where('records.data.0.status', 'pending')
        ->where("leaveForms.{$leave->id}.applicant.firstName", $employee->first_name)
        ->where("leaveForms.{$leave->id}.leaveType", $type->name)
        ->where("leaveForms.{$leave->id}.reason", $leave->reason)
        ->where("leaveForms.{$leave->id}.startDate", $leave->start_date)
        ->where("leaveForms.{$leave->id}.daysRequested", '2'));
    $this->actingAs($hrOffice)->get('/hris/leave-applications')->assertInertia(fn (Assert $page) => $page
        ->where('leaveReviewStages.pending.1', 'Approve leave')
        ->where('records.data.0.status', 'pending'));
    $this->post($url, ['decision' => 'advance'])->assertSessionHasErrors([
        'decision' => "No 2026 leave-credit balance is recorded for this employee's {$type->name}. The request requires 2 days. Verify and record the employee's balance before retrying approval.",
    ]);
    $credit = $employee->leaveCredits()->create([
        'leave_type_id' => $type->id,
        'year' => 2026,
        'earned_days' => 5,
        'used_days' => 0,
        'remaining_days' => 1,
    ]);
    $this->post($url, ['decision' => 'advance'])->assertSessionHasErrors([
        'decision' => "The 2026 {$type->name} balance covers 1 of the 2 days requested. The request exceeds the balance by 1. Verify the balance or ask the employee to submit a request within their available days.",
    ]);
    expect($leave->refresh()->status)->toBe('pending');
    $credit->update(['remaining_days' => 5]);
    $this->actingAs($hrOffice)->post($url, ['decision' => 'advance'])->assertRedirect();
    expect($leave->refresh()->status)->toBe('approved');
    expect($leave->approved_by)->toBe($hrOffice->id);
    expect($credit->refresh()->remaining_days)->toBe(3);

    $this->post($url, ['decision' => 'advance'])->assertSessionHasErrors('decision');
    $this->put("/hris/leave-applications/{$leave->id}", ['status' => 'pending'])->assertForbidden();
    expect($credit->refresh()->remaining_days)->toBe(3);
    $this->assertDatabaseCount('audit_logs', 1);

    $pending = $leave->replicate()->fill([
        'start_date' => '2026-11-25',
        'end_date' => '2026-11-26',
        'status' => 'pending',
        'approved_by' => null,
    ]);
    $pending->save();

    $this->actingAs($hrmo)->get('/hris/leave-applications')->assertInertia(fn (Assert $page) => $page
        ->where('leaveReviewStages.pending.1', 'Approve leave'));
    $this->post("/hris/leave-applications/{$pending->id}/review", ['decision' => 'advance'])->assertRedirect();
    expect($pending->refresh()->status)->toBe('approved');
    expect($pending->approved_by)->toBe($hrmo->id);
    expect($credit->refresh()->remaining_days)->toBe(1);

    $rejected = $pending->replicate()->fill(['status' => 'pending', 'approved_by' => null]);
    $rejected->save();
    $awaiting = $rejected->replicate()->fill(['status' => 'hr_validated']);
    $awaiting->save();

    $list = '/hris/leave-applications';
    $this->post("/hris/leave-applications/{$rejected->id}/review", ['decision' => 'reject'])->assertRedirect();
    $this->get($list)->assertInertia(fn (Assert $page) => $page
        ->where('leaveStatus', 'pending')
        ->has('records.data', 1)
        ->where('records.data.0.id', $awaiting->id));
    $this->get($list.'?status=approved')->assertInertia(fn (Assert $page) => $page
        ->where('leaveStatus', 'approved')
        ->has('records.data', 2)
        ->where('records.data.0.id', $pending->id)
        ->where('records.data.1.id', $leave->id));
    $this->get($list.'?status=rejected')->assertInertia(fn (Assert $page) => $page
        ->where('leaveStatus', 'rejected')
        ->has('records.data', 1)
        ->where('records.data.0.id', $rejected->id));
});

test('approved employees and HR officers file slot corrections for HRMO decision without editing punches', function () {
    $this->withoutVite();
    $this->travelTo(Carbon::parse('2026-11-26 12:00:00'));
    $role = Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
    $user = User::factory()->for($role)->create();
    $employee = Employee::factory()->create(['profile_review_status' => 'approved', 'user_id' => $user->id, 'last_name' => 'Zulu', 'biometric_id' => 1090, 'date_hired' => '2020-01-01']);
    $user->forceFill(['employee_id' => $employee->id])->save();
    $other = Employee::factory()->create(['last_name' => 'Adams']);
    $officer = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $hrmo = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id]);
    DepartmentSchedule::create([
        'department_id' => $employee->department_id,
        'am_in' => '08:00', 'am_out' => '12:00', 'pm_in' => '13:00', 'pm_out' => '17:00',
        'effective_from' => '2026-11-01',
    ]);
    $batch = AttendanceImport::create(['file_name' => 'test.dat', 'status' => 'completed']);
    foreach (['08:00:00', '12:00:00', '17:00:00'] as $time) {
        AttendancePunch::create([
            'attendance_import_id' => $batch->id, 'import_batch_id' => $batch->id,
            'biometric_id' => 1090, 'machine_user_id' => 1090, 'device_id' => 1,
            'punched_at' => '2026-11-18 '.$time, 'created_at' => now(),
        ]);
    }
    $raw = AttendancePunch::orderBy('id')->get()->toArray();
    $path = '/hris/attendance/corrections';
    $data = [
        'work_date' => '2026-11-18',
        'slot' => 'pm_in',
        'proposed_at' => '2026-11-18T13:05',
        'reason' => 'Missed lunch return punch',
        'evidence' => 'Memo 18',
    ];

    $this->actingAs($user)->get('/hris/portal/my-attendance')->assertInertia(fn (Assert $page) => $page->where('correctionsUrl', $path));
    $monthUrl = '/hris/portal/my-attendance?month=2026-11';
    $this->getJson($monthUrl)->assertOk()
        ->assertJsonPath('days.0.status', 'needs_review')
        ->assertJsonPath('days.0.punches.2.slot', 'pm_out')
        ->assertJsonPath('days.0.slots.pm_in', null);
    $this->get($path.'?month=2026-11&date=2026-11-18')->assertInertia(fn (Assert $page) => $page->where('selectedDate', '2026-11-18'));
    $this->get($path."?employee={$other->id}")->assertForbidden();
    $this->get($path)->assertInertia(fn (Assert $page) => $page
        ->where('employeeId', $employee->id)
        ->has('employees', 0)
        ->where('flagged.2026-11-18', 'incomplete')
        ->has('punches.2026-11-18', 3));
    $this->post($path, $data + ['employee' => $other->id])->assertForbidden();
    $this->post($path, array_replace($data, ['reason' => '']))->assertSessionHasErrors('reason');
    $this->post($path, array_replace($data, ['evidence' => '']))->assertSessionHasErrors('evidence');
    $this->post($path, array_replace($data, ['work_date' => '2026-11-19', 'proposed_at' => '2026-11-19T13:05']))
        ->assertSessionHasErrors('work_date');
    $this->post($path, $data)->assertRedirect($path.'?month=2026-11');
    $this->post($path, $data)->assertSessionHasErrors('slot');
    $withdrawn = $employee->attendanceCorrections()->sole();
    $this->getJson($monthUrl)->assertOk()
        ->assertJsonPath('days.0.status', 'correction_pending')
        ->assertJsonPath('days.0.correction', ['id' => $withdrawn->id, 'status' => 'pending'])
        ->assertJsonPath('summary.corrections_pending', 1);
    $withdrawUrl = "{$path}/{$withdrawn->id}/withdraw";
    $this->actingAs($officer)->post($withdrawUrl)->assertForbidden();
    $this->actingAs($user)->post($withdrawUrl)->assertRedirect();
    $this->post($withdrawUrl)->assertSessionHasErrors('withdraw');
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance_correction.withdrawn', 'user_id' => $user->id, 'model_id' => $withdrawn->id]);
    $this->post($path, $data)->assertRedirect();
    $original = $employee->attendanceCorrections()->where('status', 'pending')->sole();
    $review = "{$path}/{$original->id}/review";
    $this->post($review, ['decision' => 'approve'])->assertForbidden();
    $this->actingAs($officer)->post($review, ['decision' => 'approve'])->assertForbidden();
    $this->get($path.'?employee=&month=2026-11')->assertInertia(fn (Assert $page) => $page
        ->where('employeeId', null)
        ->where('employees.0.id', $other->id)
        ->where('employees.1.id', $employee->id)
        ->where('records.data.0.id', $original->id));
    $this->get($path.'?month=2026-10')->assertInertia(fn (Assert $page) => $page
        ->has('records.data', 0));

    $this->actingAs($hrmo)->post($path, $data + ['employee' => $employee->id])->assertForbidden();
    $this->get($path.'?request='.$original->id)->assertInertia(fn (Assert $page) => $page
        ->where('selected.canReview', true)->where('selected.evidence', 'Memo 18')
        ->where('selected.hasRawSlot', false)->has('selected.punches', 3));
    $this->post($review, ['decision' => 'return'])->assertSessionHasErrors('comment');
    $this->post($review, ['decision' => 'return', 'comment' => 'Please confirm the return time.'])->assertRedirect();
    $this->actingAs($user)->get($path.'?request='.$original->id)->assertInertia(fn (Assert $page) => $page
        ->where('selected.status', 'returned')->where('selected.comment', 'Please confirm the return time.'));

    $this->post($path, array_replace($data, ['slot' => 'am_in', 'proposed_at' => '2026-11-18T08:05', 'evidence' => '']))->assertRedirect();
    $rejected = $employee->attendanceCorrections()->where('status', 'pending')->sole();
    $this->actingAs($hrmo)->post("{$path}/{$rejected->id}/review", ['decision' => 'reject'])->assertRedirect();
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance_correction.rejected', 'user_id' => $hrmo->id, 'model_id' => $rejected->id]);

    $officerData = $data + ['employee' => $employee->id];
    $this->actingAs($officer)->post($path, $officerData)->assertRedirect();
    $entry = $employee->attendanceCorrections()->where('status', 'pending')->sole();
    $this->assertSame($officer->id, $entry->filed_by);
    $attendanceUrl = '/hris/attendance?month=2026-11&q='.$employee->employee_number;
    $this->actingAs($hrmo)->get($attendanceUrl)
        ->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0.requests_pending', 1)
            ->where('records.data.0.review_days.0.state', 'Requested'));
    $entry->update(['filed_by' => $hrmo->id]);
    $this->post("{$path}/{$entry->id}/review", ['decision' => 'approve'])->assertForbidden();
    $entry->update(['filed_by' => $officer->id, 'proposed_at' => '2026-11-18 18:00:00']);
    $this->post("{$path}/{$entry->id}/review", ['decision' => 'approve'])->assertSessionHasErrors('decision');
    expect($entry->refresh()->status)->toBe('pending');
    $entry->update(['proposed_at' => '2026-11-18 13:05:00']);
    $this->post("{$path}/{$entry->id}/review", ['decision' => 'approve'])->assertRedirect();
    $this->post("{$path}/{$entry->id}/review", ['decision' => 'approve'])->assertSessionHasErrors('decision');
    $this->assertDatabaseHas('attendance_daily', [
        'employee_id' => $employee->id, 'work_date' => '2026-11-18',
        'status' => 'complete', 'pm_in_at' => '2026-11-18 13:05:00', 'late_minutes_pm' => 5,
    ]);
    $this->assertDatabaseCount('attendance_records', 0);
    $this->assertSame($raw, AttendancePunch::orderBy('id')->get()->toArray());
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance_correction.filed', 'user_id' => $officer->id, 'model_id' => $entry->id]);
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance_correction.returned', 'user_id' => $hrmo->id, 'model_id' => $original->id]);
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance_correction.approved', 'user_id' => $hrmo->id, 'model_id' => $entry->id]);

    $this->get($attendanceUrl)->assertInertia(fn (Assert $page) => $page
        ->where('records.data.0.attendance_review_days', 0)
        ->where('records.data.0.requests_pending', 0)
        ->where('records.data.0.review_days.0.state', 'Approved'));
    $this->get('/hris/attendance/daily-punches?start_date=2026-11-18&end_date=2026-11-18&employee='.$employee->id)
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.data.0.correction_times.PM_IN', '13:05:00')->has('rows.data.0.punches', 3));

    $this->actingAs($user)->get($path.'?request='.$entry->id)
        ->assertInertia(fn (Assert $page) => $page->where('selected.status', 'approved'));
    $this->getJson($monthUrl)->assertOk()
        ->assertJsonPath('days.0.status', 'correction_approved')
        ->assertJsonPath('days.0.slots.pm_in', '13:05:00')
        ->assertJsonCount(3, 'days.0.punches')
        ->assertJsonPath('days.0.minutes_worked', 475)
        ->assertJsonMissingPath('days.0.correction.evidence');
    $this->getJson("/hris/attendance/dtr/{$employee->id}?month=2026-11")
        ->assertOk()
        ->assertJsonPath('records.18.pmIn', '13:05')
        ->assertJsonPath('records.18.correctionNotes.pm_in', "PM in 13:05 corrected by {$hrmo->name} on 2026-11-26");
});
