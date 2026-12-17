<?php

namespace Tests\Feature;

use App\Leave\LeaveLedger;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_each_approved_role_has_an_initial_dashboard(): void
    {
        $this->withoutVite();
        $this->seed();

        foreach (Role::query()->get() as $role) {
            $factory = User::factory()->for($role);
            if ($role->name === 'Employee') {
                $factory = $factory->for(Employee::factory()->state(['profile_review_status' => 'approved']));
            }
            $this->actingAs($factory->create())
                ->get(route('dashboard'))->assertOk()
                ->assertInertia(fn ($page) => $page->component('dashboard')
                    ->where('role', $role->name)
                    ->has('cards', match ($role->name) {
                        default => 4,
                    })
                );
        }
    }

    public function test_dashboards_show_fractional_leave_credits_and_requests_awaiting_decision(): void
    {
        $this->withoutVite();
        $employee = Employee::factory()->create(['profile_review_status' => 'approved']);
        $account = User::factory()->for($employee)->create(['role_id' => Role::query()->where('name', 'Employee')->value('id')]);
        $employee->forceFill(['user_id' => $account->id])->save();
        LeaveApplication::factory()->for($employee)->create(['status' => 'hr_validated']);
        LeaveApplication::factory()->for($employee)->create(['status' => 'approved']);
        LeaveApplication::factory()->create(['status' => 'department_reviewed']);
        LeaveLedger::post($employee->id, 'vacation', 'adjustment', 562);

        $this->actingAs($account)->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('cards.1.value', '0.562')
            ->where('cards.3.value', '1')
            ->has('auth.user', 5)
            ->where('auth.user.id', $account->id)
            ->missing('auth.user.employee')
            ->missing('auth.user.role'));

        foreach (['HR Office' => 3, 'HRMO Head' => 2] as $role => $card) {
            $actor = User::factory()->create(['role_id' => Role::query()->where('name', $role)->value('id')]);
            $this->actingAs($actor)->get(route('dashboard'))->assertInertia(fn ($page) => $page
                ->where("cards.{$card}.label", 'Pending leave requests')
                ->where("cards.{$card}.value", '2'));
        }
    }
}
