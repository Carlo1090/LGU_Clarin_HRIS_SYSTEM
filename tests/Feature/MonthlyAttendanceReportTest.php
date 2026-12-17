<?php

use App\Attendance\Models\EmployeeScheduleOverride;
use App\Models\AttendanceClockInRule;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('only the HRMO Head can change the mayor name used by Form 48', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $head = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create();
    $preview = route('hris.attendance.dtr', $employee);
    $settings = route('hris.attendance.dtr.mayor.update');

    $this->actingAs($hr)->getJson($preview)->assertOk()
        ->assertJsonPath('mayorName', 'Engr. Eugeniano E. Ibarra')
        ->assertJsonPath('mayorSettingsUrl', null);
    $this->patchJson($settings, ['mayor_name' => 'Example Mayor'])->assertForbidden();

    $this->actingAs($head)->getJson($preview)->assertOk()
        ->assertJsonPath('mayorSettingsUrl', route('hris.attendance.dtr.mayor.update', absolute: false));
    $this->patchJson($settings, ['mayor_name' => "Two\nLines"])->assertUnprocessable()
        ->assertJsonValidationErrors('mayor_name');
    $this->patchJson($settings, ['mayor_name' => 'Example Mayor'])->assertOk()
        ->assertJsonPath('mayorName', 'Example Mayor');

    $this->actingAs($hr)->getJson($preview)->assertOk()->assertJsonPath('mayorName', 'Example Mayor');
    $this->assertDatabaseHas('audit_logs', ['user_id' => $head->id, 'action' => 'attendance.dtr_mayor_updated']);
});

test('the monthly report groups linked punches by date and preserves unknown lateness when sorting', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $adams = Employee::factory()->create(['last_name' => 'Adams', 'date_hired' => '2020-01-01']);
    $brown = Employee::factory()->create(['last_name' => 'Brown', 'date_hired' => '2020-01-01']);
    $zulu = Employee::factory()->create(['last_name' => 'Zulu', 'date_hired' => '2020-01-01']);
    $withoutPunches = Employee::factory()->create(['last_name' => 'No punches', 'date_hired' => '2020-01-01']);
    AttendanceRecord::factory()->for($withoutPunches)->create(['attendance_date' => '2026-10-19']);
    $url = '/hris/attendance/monthly-report';
    $logs = '/hris/attendance/logs';
    $file = '';
    foreach ([
        [15, '2026-10-20', '08:05:01'],
        [16, '2026-10-19', '08:01:00'],
        [15, '2026-10-19', '08:05:00'],
        [16, '2026-10-21', '08:01:00'],
        [17, '2026-10-21', '08:01:00'],
    ] as [$id, $date, $start]) {
        foreach ([
            ['17:00:00', 1],
            [$start, 0],
            ['12:01:00', 2],
            ['13:00:00', 3],
        ] as [$time, $state]) {
            $file .= "{$id}\t{$date} {$time}\t1\t{$state}\t1\t0\n";
        }
    }
    $file .= "15\t2026-10-21 17:00:00\t1\t1\t1\t0\n99\t2026-10-21 08:00:00\t1\t0\t1\t0\n98\t2026-11-01 08:00:00\t1\t0\t1\t0\n";
    $this->actingAs($hr)->from($logs)->post($logs, [
        'file' => UploadedFile::fake()->createWithContent('monthly.dat', $file),
        'confirm' => true,
    ])->assertSessionHasNoErrors();

    foreach ([[$adams, 15, 5], [$brown, 16, 0], [$zulu, 17, null]] as [$employee, $biometricId, $grace]) {
        $this->from('/hris/employees')->put("/hris/employees/{$employee->id}/biometric-id", ['biometric_id' => $biometricId, 'effective_from' => '2026-10-19T00:00'])
            ->assertSessionHasNoErrors();
        if ($grace !== null) {
            $this->from($url)->put("{$url}/{$employee->id}/clock-in-rule", [
                'effective_from' => '2026-10-19', 'starts_at' => '08:00', 'grace_minutes' => $grace,
            ])->assertSessionHasNoErrors();
        }
    }

    $this->get($url."?month=2026-10&employee={$adams->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('hris/monthly-attendance-report')
        ->where('unlinkedIds', 1)
        ->where('summary.data.0.id', $adams->id)
        ->where('summary.data.0.employee_number', $adams->employee_number)
        ->where('summary.data.0.days_attended', 3)
        ->where('summary.data.0.late_arrivals', 1)
        ->where('summary.data.0.undetermined_days', 1)
        ->where('summary.data.3.days_attended', 0)
        ->has('detail.days', 3)
        ->where('detail.days.0.work_date', '2026-10-19')
        ->where('detail.days.0.clock_in', '08:05:00')
        ->where('detail.has_schedule', false)
        ->where('detail.days.0.slots.amIn', '08:05:00')
        ->where('detail.days.0.worked_minutes', 476)
        ->where('detail.days.0.punch_problem', false)
        ->where('detail.days.2.punch_problem', true)
        ->where('detail.days.2.worked_minutes', null)
        ->where('detail.days.0.lateness', 'on_time')
        ->where('detail.days.1.clock_in', '08:05:01')
        ->where('detail.days.1.starts_at', '08:00')
        ->where('detail.days.1.grace_minutes', 5)
        ->where('detail.days.1.lateness', 'late')
        ->where('detail.days.2.clock_in', null)
        ->where('detail.days.2.lateness', 'undetermined'));

    foreach ([
        ['days_attended', 'asc', [$withoutPunches, $zulu, $brown, $adams]],
        ['days_attended', 'desc', [$adams, $brown, $zulu, $withoutPunches]],
        ['late_arrivals', 'asc', [$withoutPunches, $adams, $brown, $zulu]],
        ['late_arrivals', 'desc', [$brown, $adams, $withoutPunches, $zulu]],
    ] as [$sort, $direction, $order]) {
        $this->get($url."?month=2026-10&sort={$sort}&direction={$direction}")->assertInertia(fn (Assert $page) => $page
            ->where('summary.data.0.id', $order[0]->id)
            ->where('summary.data.1.id', $order[1]->id)
            ->where('summary.data.2.id', $order[2]->id)
            ->where('summary.data.3.id', $order[3]->id));
    }
    $this->get($logs.'?month=2026-10&unassigned=1&biometric_id=99')->assertInertia(fn (Assert $page) => $page
        ->has('groups.data', 1)->where('groups.data.0.biometric_id', 99)
        ->where('punches.data.0.punched_at', '2026-10-21 08:00:00'));

    $this->from('/hris/employees')->put("/hris/employees/{$withoutPunches->id}/biometric-id", ['biometric_id' => 99, 'effective_from' => '2026-10-21T00:00'])
        ->assertSessionHasNoErrors();
    $this->from($logs)->post($logs, [
        'file' => UploadedFile::fake()->createWithContent('additional.dat', "99\t2026-10-22 08:00:00\t1\t0\t1\t0\n"),
        'confirm' => true,
    ])->assertSessionHasNoErrors();
    $this->get($url."?month=2026-10&employee={$withoutPunches->id}")->assertInertia(fn (Assert $page) => $page
        ->where('unlinkedIds', 0)->has('detail.days', 2));
});

test('August Form 48 flags irregular punch days outside approved leave', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create(['date_hired' => '2020-01-01']);
    $employee->forceFill(['biometric_id' => 15])->save();
    $file = '';
    foreach ([17 => 3, 18 => 4, 19 => 5, 20 => 4, 25 => 4, 26 => 5, 27 => 4, 28 => 4] as $day => $count) {
        foreach (array_slice(['07:32:10', '12:00:00', '12:58:00', '16:23:00', '18:00:00'], 0, $count) as $time) {
            $file .= "15\t2026-08-{$day} {$time}\t1\t0\t1\t0\n";
        }
    }
    $file .= "15\t2026-08-24 08:00:00\t1\t0\t1\t0\n";
    $this->actingAs($hr)->post('/hris/attendance/logs', [
        'file' => UploadedFile::fake()->createWithContent('august.dat', $file),
        'confirm' => true,
    ])->assertSessionHasNoErrors();
    $leaveType = LeaveType::factory()->create(['code' => 'VL']);
    LeaveApplication::factory()->for($employee)->for($leaveType)->create([
        'start_date' => '2026-08-17', 'end_date' => '2026-08-17', 'status' => 'approved', 'approved_by' => $hr->id,
    ]);
    LeaveApplication::factory()->for($employee)->for($leaveType)->create([
        'start_date' => '2026-08-26', 'end_date' => '2026-08-26', 'status' => 'pending',
    ]);

    $url = "/hris/attendance/dtr/{$employee->id}?month=2026-08&period=second";
    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('periodLabel', 'August 16–31, 2026')
        ->where('hasSchedule', false)
        ->has('punchTimes', 9)
        ->where('workspace.reviewDays', [
            '2026-08-17' => 'leave_with_punches',
            '2026-08-19' => 'incomplete',
            '2026-08-24' => 'incomplete',
            '2026-08-26' => 'incomplete',
        ])
        ->where('punchTimes.17', ['07:32:10', '12:00:00', '12:58:00'])
        ->has('punchTimes.19', 5)
        ->where('reviewSlots.24', ['am_in' => '08:00', 'am_out' => null, 'pm_in' => null, 'pm_out' => null])
        ->where('reviewSlots.17', ['am_in' => '07:32', 'am_out' => '12:00', 'pm_in' => '12:58', 'pm_out' => null])
        ->where('reviewSlots.19.pm_out', '18:00')
        ->missing('reviewSlots.18')
        ->where('records.17.amIn', '07:32')
        ->missing('punchProblems.17')
        ->where('records.17.approvedRemark', 'Leave')
        ->where('records.19.remarks', null)
        ->missing('records.26.approvedRemark')
        ->where('records.18.slotTimes.amIn', '07:32:10')
        ->where('records.18.pmOut', '16:23'));

    $this->get("/hris/attendance/corrections?employee={$employee->id}&month=2026-08&date=2026-08-19")
        ->assertInertia(fn (Assert $page) => $page->where('selectedDate', '2026-08-19'));

    EmployeeScheduleOverride::query()->create([
        'employee_id' => $employee->id,
        'effective_from' => '2026-08-18', 'effective_to' => '2026-08-18',
        'am_in' => '07:30', 'am_out' => '12:00', 'pm_in' => '13:00', 'pm_out' => '17:00',
        'grace_minutes' => 2, 'crosses_midnight' => false,
        'reason' => 'August schedule fixture',
    ]);

    $this->get("/hris/attendance/monthly-report?month=2026-08&employee={$employee->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('detail.has_schedule', true)
            ->where('detail.days.0.assigned_start', null)
            ->where('detail.days.1.assigned_start', '07:30')
            ->where('detail.days.1.assigned_lateness', 'late')
            ->where('detail.days.1.worked_minutes', 472));
});

test('clock-in rules are effective-dated, reversible and restricted to attendance managers', function () {
    $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
    $employee = Employee::factory()->create(['date_hired' => '2020-01-01']);
    $employee->forceFill(['biometric_id' => 15])->save();
    $url = '/hris/attendance/monthly-report';
    $rule = "{$url}/{$employee->id}/clock-in-rule";
    $file = '';
    foreach (['19', '20', '21', '22'] as $day) {
        foreach (['08:10:00', '12:00:00', '13:00:00', '17:00:00'] as $time) {
            $state = match ($time) {
                '08:10:00' => 0,
                '12:00:00' => 2,
                '13:00:00' => 3,
                default => 1,
            };
            $file .= "15\t2026-10-{$day} {$time}\t1\t{$state}\t1\t0\n";
        }
    }
    $this->actingAs($hr)->post('/hris/attendance/logs', [
        'file' => UploadedFile::fake()->createWithContent('rule-dates.dat', $file),
        'confirm' => true,
    ])->assertSessionHasNoErrors();
    $this->from($url)->put($rule, ['effective_from' => '2026-10-20', 'starts_at' => '08:00', 'grace_minutes' => 0])->assertSessionHasNoErrors();
    $this->put($rule, ['effective_from' => '2026-10-21', 'starts_at' => '08:00', 'grace_minutes' => 10])->assertSessionHasNoErrors();
    $this->put($rule, ['effective_from' => '2026-10-22', 'starts_at' => null, 'grace_minutes' => 10])->assertSessionHasNoErrors();
    $this->put($rule, ['effective_from' => '2026-10-22', 'starts_at' => '25:00', 'grace_minutes' => -1])
        ->assertSessionHasErrors(['starts_at', 'grace_minutes']);

    $this->get($url."?month=2026-10&employee={$employee->id}")->assertInertia(fn (Assert $page) => $page
        ->where('summary.data.0.days_attended', 4)
        ->where('summary.data.0.late_arrivals', 1)
        ->where('summary.data.0.undetermined_days', 2)
        ->where('detail.days.0.lateness', 'undetermined')
        ->where('detail.days.1.lateness', 'late')
        ->where('detail.days.2.lateness', 'on_time')
        ->where('detail.days.3.lateness', 'undetermined')
        ->where('detail.rule.starts_at', null));
    expect(AttendanceClockInRule::query()->count())->toBe(3);
    $this->assertDatabaseHas('audit_logs', ['user_id' => $hr->id, 'action' => 'attendance.clock_in_rule_saved']);

    $employee = User::factory()->for(Employee::factory()->state(['profile_review_status' => 'approved']))->create(['role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id]);
    $this->actingAs($employee)->get($url)->assertForbidden();
    $this->put($rule, ['effective_from' => '2026-10-22', 'starts_at' => '08:00', 'grace_minutes' => 0])->assertForbidden();
});
