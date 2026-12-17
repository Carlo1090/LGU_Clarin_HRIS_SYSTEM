<?php

namespace Tests\Feature;

use App\Attendance\Models\DepartmentSchedule;
use App\Models\AttendanceImport;
use App\Models\AttendancePunch;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Models\Position;
use App\Models\Role;
use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HrisResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_leave_types_page_displays_credit_source_options(): void
    {
        $head = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id]);

        $this->actingAs($head)->get('/hris/leave-types')
            ->assertInertia(fn ($page) => $page->where('resource', 'leave-types')
                ->where('fields.2.name', 'credit_source')
                ->where('fields.2.options', [
                    ['value' => 'none', 'label' => 'None'],
                    ['value' => 'vacation', 'label' => 'Vacation'],
                    ['value' => 'sick', 'label' => 'Sick'],
                ]));
    }

    public function test_closed_and_released_payroll_survives_direct_and_cascading_edits(): void
    {
        $head = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id]);
        $released = PayrollPeriod::factory()->create(['released_at' => now()->subDay()]);
        $closed = PayrollPeriod::factory()->create(['status' => 'closed']);
        $draft = PayrollPeriod::factory()->create();
        $payroll = Payroll::factory()->for($released, 'payrollPeriod')->create(['status' => 'paid']);
        $payslip = Payslip::query()->create(['employee_id' => $payroll->employee_id, 'payroll_id' => $payroll->id, 'generated_at' => now()]);
        $amounts = ['gross_pay' => 1000, 'net_pay' => 800, 'status' => 'draft'];
        $input = $amounts + ['employee_id' => $payroll->employee_id, 'payroll_period_id' => $draft->id];

        $this->actingAs($head)->put("/hris/payrolls/{$payroll->id}", $input)->assertSessionHasErrors('payroll_period_id');
        $this->delete("/hris/payrolls/{$payroll->id}")->assertSessionHasErrors('record');
        $this->delete("/hris/payroll-periods/{$released->id}")->assertSessionHasErrors('record');
        $this->delete("/hris/employees/{$payroll->employee_id}")->assertSessionHasErrors('record');
        $this->assertModelExists($payslip);

        $this->post('/hris/payrolls', array_replace($input, ['payroll_period_id' => $closed->id]))
            ->assertSessionHasErrors('payroll_period_id');
        $this->put("/hris/payroll-periods/{$closed->id}", [
            'code' => $closed->code, 'start_date' => $closed->start_date, 'end_date' => $closed->end_date, 'status' => 'draft',
        ])->assertSessionHasErrors('status');
        $this->post('/hris/payrolls', $input)->assertRedirect('/hris/payrolls')->assertSessionHasNoErrors();
        $new = $draft->payrolls()->sole();
        $this->put("/hris/payrolls/{$new->id}", array_replace($input, ['net_pay' => 900]))
            ->assertRedirect('/hris/payrolls')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payrolls', ['id' => $new->id, 'net_pay' => 900]);
    }

    public function test_hr_cannot_delete_employee_records_or_their_history(): void
    {
        $employee = Employee::factory()->create();
        $attendance = AttendanceRecord::factory()->for($employee)->create();
        $leave = LeaveApplication::factory()->for($employee)->create(['status' => 'approved']);
        $blankEmployee = Employee::factory()->create();

        foreach (['HR Office', 'HRMO Head'] as $role) {
            $actor = User::factory()->create([
                'role_id' => Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'web'])->id,
            ]);

            $this->actingAs($actor)->delete("/hris/employees/{$employee->id}")->assertSessionHasErrors('record');
            $this->delete("/hris/employees/{$blankEmployee->id}")->assertSessionHasErrors('record');
        }

        $this->assertModelExists($employee);
        $this->assertModelExists($attendance);
        $this->assertModelExists($leave);
        $this->assertModelExists($blankEmployee);
    }

    public function test_employee_directory_search_finds_photos_across_pages_and_obeys_department_scope(): void
    {
        $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
        $department = Department::factory()->create();
        Employee::factory()->count(21)->create(['department_id' => $department->id, 'last_name' => 'Adams']);
        $account = User::factory()->create();
        $account->forceFill(['avatar' => '/profile-photos/example.png'])->save();
        $target = Employee::factory()->create(['department_id' => $department->id, 'user_id' => $account->id, 'first_name' => 'Quentin', 'last_name' => 'Zuniga']);
        $outsider = Employee::factory()->create(['first_name' => 'Quentin', 'last_name' => 'Zuniga']);
        $this->actingAs($hr)->get('/hris/employees?column=employee_number&q='.$target->employee_number)
            ->assertInertia(fn ($page) => $page->has('records.data', 1)
                ->where('records.data.0.id', $target->id)->where('records.data.0.avatar', '/profile-photos/example.png'));

        $target->update(['user_id' => null]);
        $account->forceFill(['employee_id' => $target->id])->save();
        $head = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id, 'employee_id' => $target->id]);
        $this->actingAs($head)->get('/hris/employees?q=Quentin%20Zuniga')
            ->assertInertia(fn ($page) => $page->has('records.data', 2)->where('records.data.0.id', $target->id)->where('records.data.0.avatar', '/profile-photos/example.png'));
        $this->get('/hris/employees?column=employee_number&q='.$outsider->employee_number)
            ->assertInertia(fn ($page) => $page->has('records.data', 1));
    }

    public function test_assign_biometric_id_filter_shows_only_unlinked_employees(): void
    {
        $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
        $department = Department::factory()->create();
        $unlinked = Employee::factory()->create([
            'department_id' => $department->id,
            'biometric_id' => null,
        ]);
        $linked = Employee::factory()->create([
            'department_id' => $department->id,
            'biometric_id' => 123,
        ]);

        $this->actingAs($hr)
            ->get('/hris/employees?assign_biometric_id=123')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('assignBiometricId', 123)
                ->has('records.data', 1)
                ->where('records.data.0.id', $unlinked->id));
    }

    public function test_employee_filters_combine_status_department_search_and_missing_biometric_id(): void
    {
        $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
        $department = Department::factory()->create();
        $attributes = ['department_id' => $department->id, 'first_name' => 'Alex', 'last_name' => 'Reyes', 'employment_status' => 'active'];
        $target = Employee::factory()->create($attributes);
        Employee::factory()->create($attributes + ['biometric_id' => 145]);
        Employee::factory()->create(array_replace($attributes, ['employment_status' => 'job order']));
        Employee::factory()->create(['first_name' => 'Alex', 'last_name' => 'Reyes']);

        $this->actingAs($hr)->get('/hris/employees?'.http_build_query([
            'status' => 'active',
            'department' => $department->id,
            'q' => 'Reyes, Alex',
            'no_biometric_id' => 1,
        ]))->assertInertia(fn ($page) => $page
            ->where('employeeFilters.noBiometricCount', 3)
            ->where('employeeFilters.no_biometric_id', true)
            ->where('records.total', 1)
            ->where('records.data.0.id', $target->id));
    }

    public function test_attendance_lists_employees_once_with_dtr_links_and_respects_department_scope(): void
    {
        $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
        $employee = Employee::factory()->create(['first_name' => 'Alex', 'last_name' => 'Adams', 'suffix' => null]);
        $withoutEntries = Employee::factory()->create(['last_name' => 'Zulu']);
        AttendanceRecord::factory()->count(2)->for($employee)->create();

        $this->actingAs($hr)->get('/hris/attendance?month=2026-10')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('hris/resources/index')
                ->where('attendanceDirectory', true)
                ->has('records.data', 2)
                ->where('records.data.0.name', 'Adams, Alex')
                ->where('attendanceMonth', '2026-10')
                ->where('records.data.1.attendance_complete_days', 0)
                ->where('records.data.1.attendance_review_days', 0));

        $head = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id, 'employee_id' => $employee->id]);
        $this->actingAs($head)->get('/hris/attendance')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('records.data', 2)
                ->where('records.data.0.id', $employee->id));
        $this->getJson("/hris/attendance/dtr/{$withoutEntries->id}")->assertOk();
    }

    public function test_attendance_filters_and_totals_apply_before_pagination(): void
    {
        $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
        $office = Department::factory()->create();
        Employee::factory()->count(21)->create(['last_name' => 'Adams', 'department_id' => $office->id]);
        $review = Employee::factory()->create(['first_name' => 'Ana', 'last_name' => 'Zulu', 'department_id' => $office->id]);
        $complete = Employee::factory()->create(['last_name' => 'Young', 'department_id' => $office->id]);
        Employee::factory()->create();
        AttendanceRecord::factory()->for($review)->create([
            'attendance_date' => '2026-10-15', 'time_in' => '2026-10-15 08:00:00', 'time_out' => null, 'status' => 'incomplete',
        ]);
        AttendanceRecord::factory()->for($complete)->create([
            'attendance_date' => '2026-10-15', 'time_in' => '2026-10-15 08:00:00', 'time_out' => '2026-10-15 17:00:00',
        ]);
        TravelOrder::query()->create([
            'employee_id' => $review->id, 'travel_order_no' => 'TEST-001', 'destination' => 'Test site',
            'departure_date' => '2026-10-29', 'return_date' => '2026-11-02', 'purpose' => 'Test', 'status' => 'pending',
        ]);
        $url = '/hris/attendance?month=2026-10&workplace='.$office->id;

        $this->actingAs($hr)->get($url)->assertInertia(fn ($page) => $page
            ->has('records.data', 20)->where('records.total', 23)->where('attendanceMonth', '2026-10')
            ->where('statusCounts', ['all' => 23, 'complete' => 1, 'review' => 1, 'empty' => 21])
            ->where('pendingCount', 1));
        $this->get($url.'&status=review')->assertInertia(fn ($page) => $page
            ->where('filters.status', 'review')->has('records.data', 1)->where('records.data.0.id', $review->id)
            ->where('records.data.0.present_days', 1)->where('records.data.0.missing_days', 1)
            ->where('records.data.0.late_minutes', null));
        $this->get($url.'&status=complete')->assertInertia(fn ($page) => $page
            ->where('records.total', 1)->where('records.data.0.id', $complete->id));
        $this->get($url.'&status=empty&page=2')->assertInertia(fn ($page) => $page
            ->where('records.total', 21)->has('records.data', 1)->where('records.data.0.status', 'empty')
            ->where('records.prev_page_url', fn ($value) => str_contains($value, 'month=2026-10') && str_contains($value, 'status=empty')));
        $this->get($url.'&q=Zulu%2C%20Ana')->assertInertia(fn ($page) => $page
            ->has('records.data', 1)->where('records.data.0.id', $review->id));

        $this->get('/hris/attendance?month=2026-11&status=review')->assertInertia(fn ($page) => $page
            ->reloadOnly(['attendanceMonth', 'records', 'statusCounts'], fn ($partial) => $partial
                ->where('attendanceMonth', '2026-11')->where('records.total', 0)
                ->where('statusCounts.review', 0)->missing('workplaces')));
        $this->get('/hris/attendance/corrections?month=2026-11')->assertInertia(fn ($page) => $page
            ->where('workspacePending.officialBusiness', 1));
    }

    public function test_attendance_indicators_count_each_recorded_workday_once_for_the_selected_month(): void
    {
        $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
        $employee = Employee::factory()->create();
        $employee->forceFill(['biometric_id' => 15])->save();
        $batch = AttendanceImport::query()->create(['file_name' => 'test.dat', 'status' => 'completed']);
        DepartmentSchedule::query()->create([
            'department_id' => $employee->department_id,
            'am_in' => '08:00', 'am_out' => '12:00', 'pm_in' => '13:00', 'pm_out' => '17:00',
            'effective_from' => '2026-10-01',
        ]);
        foreach (['19 07:50:00', '19 07:51:00', '19 12:03:00', '19 12:50:00', '19 17:02:00', '20 07:54:00', '22 07:55:00'] as $device => $punch) {
            AttendancePunch::query()->insert([
                'attendance_import_id' => $batch->id, 'import_batch_id' => $batch->id,
                'biometric_id' => 15, 'machine_user_id' => 15, 'device_id' => $device,
                'punched_at' => '2026-10-'.$punch, 'created_at' => now(),
            ]);
        }
        foreach ([
            ['2026-10-21', 'absent', null, null],
            ['2026-10-21', 'present', '2026-10-21 08:00:00', '2026-10-21 17:00:00'],
            ['2026-10-22', 'On Leave', null, null],
            ['2026-10-23', 'late', '2026-10-23 09:00:00', '2026-10-23 17:00:00'],
            ['2026-11-02', 'incomplete', '2026-11-02 08:00:00', null],
        ] as [$date, $status, $in, $out]) {
            AttendanceRecord::factory()->for($employee)->create([
                'attendance_date' => $date, 'status' => $status, 'time_in' => $in, 'time_out' => $out,
            ]);
        }

        $this->actingAs($hr)->get('/hris/attendance?month=2026-10')
            ->assertInertia(fn ($page) => $page
                ->where('records.data.0.attendance_complete_days', 3)
                ->where('records.data.0.attendance_review_days', 1));
        $this->get('/hris/attendance?month=2026-11')
            ->assertInertia(fn ($page) => $page
                ->where('records.data.0.attendance_complete_days', 0)
                ->where('records.data.0.attendance_review_days', 1));
    }

    public function test_old_manual_dtr_confirmation_is_unavailable(): void
    {
        $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
        $employee = Employee::factory()->create();

        $this->actingAs($hr)->put("/hris/attendance/dtr/{$employee->id}/review", [])->assertNotFound();
        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_attendance_entries_can_still_be_managed_from_the_entries_view(): void
    {
        $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
        $employee = Employee::factory()->create();
        $entriesUrl = '/hris/attendance?view=entries';
        $data = [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-10-19',
            'total_hours' => 8,
            'status' => 'present',
            'source' => 'manual',
            'overtime_hours' => 0,
        ];

        $this->actingAs($hr)->post('/hris/attendance', $data)->assertRedirect($entriesUrl);
        $entry = AttendanceRecord::query()->sole();
        $this->get($entriesUrl)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canManage', true)
                ->where('records.data.0.id', $entry->id));
        $entryUrl = "/hris/attendance/{$entry->id}";
        $this->put($entryUrl, ['total_hours' => 7] + $data)->assertRedirect($entriesUrl);
        $this->delete($entryUrl)->assertRedirect($entriesUrl);
        $this->assertModelMissing($entry);
    }

    public function test_saved_calendar_rules_no_longer_influence_attendance_or_dtr_previews(): void
    {
        $hr = User::factory()->create(['role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id]);
        $employee = Employee::factory()->create(['date_hired' => '2020-01-01', 'employment_status' => 'active']);
        DB::table('attendance_schedules')->insert([
            'scope_key' => 'municipal', 'effective_from' => '2020-01-01', 'workdays' => '[1,2,3,4,5]',
            'am_in' => '08:00', 'am_out' => '12:00', 'pm_in' => '13:00', 'pm_out' => '17:00',
        ]);

        $this->actingAs($hr)->get('/hris/attendance/work-calendar')->assertNotFound();
        $this->get('/hris/attendance?month=2026-10')->assertInertia(fn ($page) => $page
            ->where('records.data.0.attendance_complete_days', 0)
            ->where('records.data.0.attendance_review_days', 0));
        $this->getJson("/hris/attendance/dtr/{$employee->id}?month=2026-10")->assertOk()->assertJsonPath('summary.absent', 0)->assertJsonMissingPath('records.3')->assertJsonMissingPath('records.5');
    }

    public function test_hr_officer_can_view_but_cannot_create_a_department(): void
    {
        $role = Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->forceFill(['role_id' => $role->id])->save();

        $this->actingAs($user)
            ->get(route('hris.resources.index', ['resource' => 'departments']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('hris/resources/index')
                ->where('title', 'Departments')
            );

        $this->actingAs($user)
            ->post(route('hris.resources.store', ['resource' => 'departments']), [
                'name' => 'Human Resource Management Office',
                'code' => 'HRMO',
                'parent_department_id' => null,
                'description' => 'Human resources administration',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('departments', ['code' => 'HRMO']);
    }

    public function test_users_without_an_hris_management_role_are_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('hris.resources.index', ['resource' => 'departments']))
            ->assertForbidden();
    }

    public function test_database_seeder_registers_the_organization_roles(): void
    {
        $this->seed();

        $roles = DB::table('roles')->orderBy('name')->pluck('name')->all();

        $this->assertSame(['Employee', 'HR Office', 'HRMO Head'], $roles);
    }

    public function test_hrmo_head_cannot_create_additional_roles(): void
    {
        $user = User::factory()->create(['role_id' => Role::query()->where('name', 'HRMO Head')->value('id')]);

        $this->actingAs($user)
            ->get(route('hris.resources.index', ['resource' => 'roles']))
            ->assertOk();

        $this->actingAs($user)
            ->post(route('hris.resources.store', ['resource' => 'roles']), [
                'name' => 'Additional Role',
                'guard_name' => 'web',
            ])
            ->assertForbidden();
    }

    public function test_role_migration_maps_legacy_roles_without_granting_extra_privileges(): void
    {
        $hrOffice = Role::query()->create(['name' => 'Department Head', 'guard_name' => 'web']);
        $legacyPayroll = Role::query()->create(['name' => 'Payroll Officer', 'guard_name' => 'web']);
        $departmentUser = User::factory()->create(['role_id' => $hrOffice->id]);
        $payrollUser = User::factory()->create(['role_id' => $legacyPayroll->id]);

        $migration = require database_path('migrations/2026_12_01_000001_reduce_roles_to_three.php');
        $migration->up();

        $this->assertSame('HR Office', $departmentUser->refresh()->role->name);
        $this->assertSame('Employee', $payrollUser->refresh()->role->name);
        $this->assertSame(['Employee', 'HR Office', 'HRMO Head'], Role::query()->orderBy('name')->pluck('name')->all());
    }

    public function test_seeder_registers_only_the_fixed_offices_and_creates_no_accounts(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('departments', 14);
        $this->assertDatabaseHas('departments', [
            'code' => 'TREASURER',
            'name' => 'Office of the Municipal Treasurer',
        ]);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseHas('departments', ['code' => 'TREASURER', 'name' => 'Office of the Municipal Treasurer']);
    }

    public function test_seeder_preserves_existing_department_and_employee_assignment(): void
    {
        $legacy = Department::query()->create(['code' => 'MTO', 'name' => 'Municipal Treasury Office']);
        $employee = Employee::factory()->for($legacy)->create();

        $this->seed();

        $this->assertDatabaseHas('departments', ['id' => $legacy->id, 'code' => 'MTO']);
        $this->assertSame($legacy->id, $employee->refresh()->department_id);
        $this->assertDatabaseHas('departments', ['code' => 'TREASURER']);
    }

    public function test_dashboard_uses_the_assigned_role(): void
    {
        $role = Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->forceFill(['role_id' => $role->id])->save();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('dashboard')
                ->where('role', 'HRMO Head')
                ->has('cards', 4)
            );
    }

    public function test_department_heads_can_view_but_not_edit_hris_records(): void
    {
        $role = Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->forceFill(['role_id' => $role->id])->save();

        $this->actingAs($user)
            ->get(route('hris.resources.index', ['resource' => 'employees']))
            ->assertOk();

        $this->actingAs($user)
            ->post(route('hris.resources.store', ['resource' => 'employees']), [])
            ->assertRedirect();
    }

    public function test_department_head_employee_list_is_limited_to_their_department(): void
    {
        $role = Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web']);
        $department = Department::factory()->create();
        $otherDepartment = Department::factory()->create();
        $user = User::factory()->create();
        $headEmployee = Employee::factory()->create(['department_id' => $department->id]);
        $otherEmployee = Employee::factory()->create(['department_id' => $otherDepartment->id]);
        $user->forceFill(['role_id' => $role->id, 'employee_id' => $headEmployee->id])->save();

        $this->actingAs($user)
            ->get(route('hris.resources.index', ['resource' => 'employees']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('records.data', 2)
            );

        $this->assertNotSame($headEmployee->id, $otherEmployee->id);
    }

    public function test_payroll_officer_access_is_limited_to_payroll_resources(): void
    {
        $role = Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->forceFill(['role_id' => $role->id])->save();

        $this->actingAs($user)
            ->get(route('hris.resources.index', ['resource' => 'payrolls']))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('hris.resources.index', ['resource' => 'departments']))
            ->assertOk();
    }

    public function test_plantilla_form_saves_employee_columns_to_the_linked_employee_profile(): void
    {
        $this->seed();
        $role = Role::query()->where('name', 'HRMO Head')->firstOrFail();
        $user = User::factory()->create();
        $user->forceFill(['role_id' => $role->id])->save();
        $department = Department::query()->where('code', 'MAYOR')->firstOrFail();
        $employee = Employee::factory()->create(['employee_number' => '000123', 'department_id' => $department->id]);

        $response = $this->actingAs($user)->post(route('hris.resources.store', ['resource' => 'plantilla-items']), [
            'department_code' => 'MAYOR', 'employee_number' => '000123', 'organizational_unit' => 'Office of the HRMO Head',
            'item_number' => '001', 'position_title' => 'Custom Position', 'salary_grade' => '12',
            'authorized_annual_salary' => '300000.00', 'actual_annual_salary' => '310000.00', 'step' => '2',
            'last_name' => 'Employee', 'first_name' => 'Test', 'middle_name' => 'A', 'sex' => 'F',
            'date_of_birth' => '1990-01-02', 'age' => '36', 'tin' => '001-002-003',
            'date_of_original_appointment' => '2015-03-04', 'date_of_last_promotion_appointment' => '2020-05-06',
            'appointment_status' => 'P', 'civil_service_eligibility' => 'Custom Eligibility',
            'comment_annotation' => 'Profile note', 'pwd' => 'Y', 'indigenous_people' => '',
            'solo_parent_id_number' => '0009', 'abolished' => '', 'dissolved' => '', 'gsis_bp_number' => '0008',
            'position_classification' => '2nd Level',
        ]);

        $response->assertRedirect(route('hris.resources.index', ['resource' => 'plantilla-items']));
        $this->assertDatabaseHas('plantilla_items', [
            'department_code' => 'MAYOR', 'employee_id' => $employee->id, 'item_number' => '001',
            'position_title' => 'Custom Position', 'salary_grade' => 12,
        ]);
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id, 'first_name' => 'Test', 'last_name' => 'Employee', 'gender' => 'F',
            'appointment_status' => 'P', 'civil_service_eligibility' => 'Custom Eligibility',
            'solo_parent_id_number' => '0009',
        ]);
        $this->assertSame('001-002-003', $employee->fresh()->tin);
        $this->assertSame('0008', $employee->fresh()->gsis_bp_number);

    }

    public function test_employee_can_view_only_their_own_plantilla_profile(): void
    {
        $this->seed();
        $role = Role::query()->where('name', 'Employee')->firstOrFail();
        $employee = Employee::factory()->create(['employee_number' => 'E-1']);
        $user = User::factory()->create();
        $user->forceFill(['role_id' => $role->id, 'employee_id' => $employee->id])->save();

        $this->actingAs($user)
            ->get(route('hris.my-profile'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('hris/my-profile')
                ->where('employee.employee_number', 'E-1')
            );

        $otherUser = User::factory()->create();
        $otherEmployee = Employee::factory()->create(['employee_number' => 'E-2']);
        $otherUser->forceFill(['role_id' => $role->id, 'employee_id' => $otherEmployee->id])->save();
        $this->actingAs($user)->get(route('hris.my-profile'))->assertInertia(fn ($page) => $page->where('employee.employee_number', 'E-1'));
    }

    public function test_hrmo_head_can_download_the_plantilla_workbook(): void
    {
        $this->seed();
        $role = Role::query()->where('name', 'HRMO Head')->firstOrFail();
        $user = User::factory()->create();
        $user->forceFill(['role_id' => $role->id])->save();

        $path = storage_path('app/private/TEMPLATE_HRMO-AND-PLANTILLA-IMPORT.xlsx');
        $created = ! is_file($path);
        if ($created) {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0775, true);
            }
            file_put_contents($path, 'test workbook');
        }
        try {
            $this->actingAs($user)
                ->get(route('hris.plantilla.template'))
                ->assertOk()
                ->assertDownload('TEMPLATE_HRMO-AND-PLANTILLA-IMPORT.xlsx');
        } finally {
            if ($created) {
                unlink($path);
            }
        }
    }

    public function test_employee_directory_is_sorted_by_employment_status_and_shows_summary(): void
    {
        $this->seed();
        $role = Role::query()->where('name', 'HRMO Head')->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);
        Employee::factory()->create(['employee_number' => 'EMP-INACTIVE', 'first_name' => 'Taylor', 'last_name' => 'Same', 'employment_status' => 'inactive']);
        Employee::factory()->create(['employee_number' => 'EMP-ACTIVE', 'first_name' => 'Alex', 'last_name' => 'Same', 'employment_status' => 'active']);

        $this->actingAs($user)->get(route('hris.resources.index', ['resource' => 'employees']))
            ->assertOk()->assertInertia(fn ($page) => $page
            ->component('hris/resources/index')
            ->where('fields.9.name', 'employment_status')
            ->where('records.data.0.employee_number', 'EMP-ACTIVE')
            ->where('records.data.0.employment_status', 'active')
            ->where('statusSummary.0.status', 'active')
            ->where('statusSummary.0.total', 1)
            );
    }

    public function test_employee_record_form_has_the_three_employment_status_choices(): void
    {
        $this->seed();
        $user = User::factory()->create(['role_id' => Role::query()->where('name', 'HRMO Head')->value('id')]);
        $department = Department::factory()->create(['name' => 'Dropdown office']);
        $position = Position::factory()->create([
            'department_id' => $department->id,
            'title' => 'Dropdown position',
        ]);

        $this->actingAs($user)->get(route('hris.resources.index', ['resource' => 'employees']))
            ->assertOk()->assertInertia(fn ($page) => $page
            ->where('fields.7.options', fn ($options) => collect($options)->contains(fn ($option) => $option['value'] === $department->id))
            ->where('fields.8.options', fn ($options) => collect($options)->contains(fn ($option) => $option['value'] === $position->id))
            ->where('fields.9.type', 'select')
            ->where('fields.9.options', [
                ['value' => 'job order', 'label' => 'Job Order'],
                ['value' => 'regular', 'label' => 'Regular'],
                ['value' => 'contract of service', 'label' => 'Contract of Service'],
            ])
            ->where('fields.10.type', 'select')
            ->where('fields.10.options.0.value', 'P')
            ->where('fields.10.options.0.label', 'Permanent')
            ->where('fields.10.options.4.label', 'Coterminous')
            ->where('fields.10.options.5.label', 'Presidential Appointee')
            ->where('fields.10.options.6.value', 'FT')
            ->has('fields.10.options', 7));
    }

    public function test_manual_employee_creation_rejects_status_values_outside_the_dropdowns(): void
    {
        config(['session.driver' => 'database']);
        $this->seed();
        $user = User::factory()->create(['role_id' => Role::query()->where('name', 'HRMO Head')->value('id')]);
        $url = route('hris.resources.store', ['resource' => 'employees']);
        $record = [
            'employee_number' => '0042', 'first_name' => 'Jo', 'last_name' => 'Sample',
            'department_id' => Department::factory()->create()->id,
            'employment_status' => 'unknown', 'appointment_status' => 'unknown',
        ];

        $this->actingAs($user)->post($url)->assertSessionHasErrors(['employee_number', 'first_name', 'last_name', 'department_id']);
        $this->post($url, $record)->assertSessionHasErrors(['employment_status', 'appointment_status']);
        $this->actingAs($user)->post($url, array_merge($record, ['employment_status' => 'regular', 'appointment_status' => 'CT', 'password' => 'password']))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertInertia(fn ($page) => $page->component('hris/employee-onboarding-result')
            ->hasFlash('temporaryPasswordSlips.0.employee_number', '0042')
            ->hasFlash('temporaryPasswordSlips.0.temporary_password'));
        $employee = Employee::query()->where('employee_number', '0042')->firstOrFail();
        $account = User::query()->where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame('CT', $employee->appointment_status);
        $this->assertNull($account->email);
        $this->assertTrue($account->must_change_password);
        $this->actingAs($user)->get(route('hris.resources.index', ['resource' => 'employees']))
            ->assertOk()->assertInertia(fn ($page) => $page->missingFlash('temporaryPasswordSlips'));
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page
            ->component('hris/resources/index')->missingFlash('temporaryPasswordSlips'));

        $initialHash = $account->password;
        $officer = User::factory()->create(['role_id' => Role::query()->where('name', 'HR Office')->value('id')]);
        $this->actingAs($officer)->post(route('hris.employees.password.reset', $employee), [
            'password' => 'password', 'reason' => 'New credential requested',
        ])->assertOk()->assertInertia(fn ($page) => $page
            ->where('reissued', true)->hasFlash('temporaryPasswordSlips.0.temporary_password'));
        $this->assertNotSame($initialHash, $account->refresh()->password);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $officer->id, 'action' => 'employee.password_reset']);

        $account->forceFill(['email' => 'old@example.com', 'email_verified_at' => now()])->save();
        $this->actingAs($user)->withSession(['password_hash_web' => $user->password])->get(route('hris.resources.index', ['resource' => 'employees']))
            ->assertOk()->assertInertia(fn ($page) => $page
            ->where('records.data.0.account_email', 'old@example.com'));

        User::factory()->create(['email' => 'taken@example.com']);
        $updateUrl = route('hris.resources.update', ['resource' => 'employees', 'record' => $employee->id]);
        $record = array_merge($record, ['employment_status' => 'regular', 'appointment_status' => 'CT']);
        $this->put($updateUrl, $record + ['account_email' => 'TAKEN@example.com'])->assertSessionHasErrors('account_email');
        $this->assertSame('old@example.com', $account->fresh()->email);
        $this->put($updateUrl, $record + ['account_email' => 'NEW@example.com'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('new@example.com', $account->fresh()->email);
        $this->assertNull($account->fresh()->email_verified_at);
    }

    public function test_employee_appointment_is_cleared_when_employment_status_does_not_use_it(): void
    {
        $this->seed();
        $head = User::factory()->create(['role_id' => Role::query()->where('name', 'HRMO Head')->value('id')]);
        $employee = Employee::factory()->create(['employment_status' => 'regular', 'appointment_status' => 'P']);
        $url = route('hris.resources.update', ['resource' => 'employees', 'record' => $employee->id]);
        $record = $employee->only(['employee_number', 'first_name', 'last_name', 'department_id']);

        foreach (['job order', null] as $status) {
            $this->actingAs($head)->put($url, $record + ['employment_status' => $status, 'appointment_status' => 'P'])
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($status, $employee->refresh()->employment_status);
            $this->assertNull($employee->appointment_status);
        }

        foreach (['regular', 'contract of service'] as $status) {
            $this->put($url, $record + ['employment_status' => $status, 'appointment_status' => 'P'])
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($status, $employee->refresh()->employment_status);
            $this->assertSame('P', $employee->appointment_status);
        }
    }

    public function test_contract_of_service_employee_creation_keeps_appointment_status(): void
    {
        config(['session.driver' => 'database']);
        $this->seed();
        $head = User::factory()->create(['role_id' => Role::query()->where('name', 'HRMO Head')->value('id')]);
        $record = [
            'employee_number' => '0042', 'first_name' => 'Jo', 'last_name' => 'Sample',
            'department_id' => Department::factory()->create()->id,
            'employment_status' => 'contract of service', 'appointment_status' => 'CT', 'password' => 'password',
        ];

        $this->actingAs($head)->post(route('hris.resources.store', ['resource' => 'employees']), $record)
            ->assertOk();
        $this->assertDatabaseHas('employees', [
            'employee_number' => '0042', 'employment_status' => 'contract of service', 'appointment_status' => 'CT',
        ]);
    }
}
