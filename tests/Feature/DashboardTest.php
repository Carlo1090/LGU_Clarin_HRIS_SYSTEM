<?php

namespace Tests\Feature;

use App\Models\Employee;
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
}
