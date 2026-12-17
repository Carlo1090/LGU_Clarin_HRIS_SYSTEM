<?php

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('HRMO Head sees only eligible regular employees and can restrict the list to unlinked employees', function () {
    $hrmo = User::factory()->create([
        'role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id,
    ]);
    $employee = Employee::factory()->create(['employment_status' => 'regular']);
    $linked = Employee::factory()->create(['appointment_status' => 'P', 'user_id' => User::factory()->create()->id]);
    Employee::factory()->create(['appointment_status' => 'T']);
    Employee::factory()->create(['employment_status' => 'inactive', 'user_id' => User::factory()->create()->id]);

    $this->actingAs($hrmo)->get('/hris/leave-applications/create')
        ->assertInertia(fn (Assert $page) => $page
            ->has('employees', 2)
            ->where('unlinkedOnly', false)
            ->where('employees', fn ($rows) => $rows->pluck('id')->contains($linked->id)));

    config(['leave.hrmo_can_file_for_any_employee' => false]);
    $type = LeaveType::factory()->create(['name' => 'A Custom Leave', 'is_active' => true]);
    LeaveType::factory()->create(['is_active' => false]);

    $this->actingAs($hrmo)->get('/hris/leave-applications/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('hris/leave-applications/create')
            ->has('employees', 1)
            ->where('employees.0.id', $employee->id)
            ->has('leaveTypes', 15)
            ->where('leaveTypes.1.id', $type->id)
            ->where('leaveTypes.1.description', $type->description)
            ->where('leaveTypes.2.name', 'Adoption Leave')
            ->where('leaveTypes.2.description', fn (string $description) => str_contains($description, 'R.A. No. 8552')));

    $officer = User::factory()->create([
        'role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id,
    ]);
    $this->actingAs($officer)->get('/hris/leave-applications/create')
        ->assertInertia(fn (Assert $page) => $page->where('leaveAllowed', true));
    $this->post('/hris/leave-applications/on-behalf')->assertSessionHasErrors('employee_id');
});

test('HRMO Head can create an on-behalf leave request for an unlinked employee', function () {
    $hrmo = User::factory()->create([
        'role_id' => Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web'])->id,
    ]);
    $employee = Employee::factory()->create(['employment_status' => 'active', 'appointment_status' => 'P']);
    config(['leave.hrmo_can_file_for_any_employee' => false]);
    $linkedEmployee = Employee::factory()->create([
        'appointment_status' => 'P',
        'user_id' => User::factory()->create()->id,
    ]);
    $temporary = Employee::factory()->create(['appointment_status' => 'T']);
    $type = LeaveType::query()->where('name', 'Special Privilege Leave')->sole();
    $payload = [
        'employee_id' => $employee->id,
        'leave_type_id' => $type->id,
        'dates' => [['date' => '2026-11-23', 'portion' => 'whole'], ['date' => '2026-11-24', 'portion' => 'pm']],
        'reason' => 'Abroad',
        'reason_details' => 'Fictional destination',
        'commutation' => true,
    ];

    $this->actingAs($hrmo)->post('/hris/leave-applications/on-behalf', $payload)
        ->assertRedirect('/hris/leave-applications');

    $leave = LeaveApplication::query()->sole();
    expect($leave->employee_id)->toBe($employee->id)
        ->and($leave->status)->toBe('pending')
        ->and($leave->reason)->toBe('Abroad - Fictional destination')
        ->and($leave->commutation)->toBeTrue();
    expect(AuditLog::query()->pluck('user_id')->unique()->all())->toBe([$hrmo->id]);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'leave.created_on_behalf',
        'model_type' => LeaveApplication::class,
        'model_id' => $leave->id,
    ]);

    $this->post('/hris/leave-applications/on-behalf', $payload)
        ->assertSessionHasErrors('dates');
    $this->post('/hris/leave-applications/on-behalf', array_replace($payload, [
        'employee_id' => $linkedEmployee->id,
    ]))->assertSessionHasErrors('employee_id');
    $this->post('/hris/leave-applications/on-behalf', array_replace($payload, [
        'employee_id' => $temporary->id,
    ]))->assertSessionHasErrors('employee_id');
    $this->post('/hris/leave-applications/on-behalf', array_replace($payload, [
        'reason_details' => '',
    ]))->assertSessionHasErrors('reason_details');
    $this->assertDatabaseCount('leave_applications', 1);
});
