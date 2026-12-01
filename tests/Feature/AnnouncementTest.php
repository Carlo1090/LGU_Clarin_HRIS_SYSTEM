<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\PayrollPeriod;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_portal_shows_the_latest_active_public_announcements(): void
    {
        $this->withoutVite();
        $this->seed();
        $this->travelTo(Date::parse('2026-11-24 04:00:00 UTC'));

        $older = Announcement::create(['title' => 'Earlier notice', 'content' => 'Earlier message', 'is_published' => true]);
        $this->travel(1)->hour();
        $latest = Announcement::create(['title' => 'New notice', 'content' => 'New message', 'is_published' => true]);

        foreach ([
            ['is_published' => false],
            ['starts_at' => now()->addHour()],
            ['ends_at' => now()],
            ['audience' => 'HR Officer'],
        ] as $attributes) {
            Announcement::create($attributes + ['title' => 'Hidden notice', 'content' => 'Hidden message', 'is_published' => true]);
        }

        foreach (Role::query()->get() as $role) {
            $this->actingAs(User::factory()->for($role)->create())
                ->get(route('dashboard'))->assertOk()
                ->assertInertia(fn ($page) => $page->component('dashboard')
                    ->has('announcements', 2)
                    ->where('announcements.0.id', $latest->id)
                    ->where('announcements.0.visible_at', '2026-11-24T05:00:00.000000Z')
                    ->where('announcements.1.id', $older->id)
                    ->where('canManageAnnouncements', in_array($role->name, ['Administrator', 'HR Officer', 'HRMO Head'], true)));
        }
    }

    public function test_hr_can_schedule_a_public_announcement_in_manila_time(): void
    {
        $this->withoutVite();
        $this->travelTo(Date::parse('2026-11-24 04:00:00 UTC'));
        $hr = User::factory()->for(Role::factory()->state(['name' => 'HR Officer']))->create(['avatar' => '/profile-photos/hr.jpg']);
        $employee = User::factory()->for(Role::factory()->state(['name' => 'Employee']))->create();
        $store = route('hris.resources.store', ['resource' => 'announcements']);
        $data = [
            'title' => 'Office assembly',
            'content' => 'Please report to the municipal hall.',
            'starts_at' => '2026-11-24T13:00',
            'ends_at' => '2026-11-24T15:00',
            'is_published' => true,
        ];

        $this->actingAs($employee)->post($store, $data)->assertForbidden();
        $this->actingAs($hr)
            ->post($store, array_replace($data, ['ends_at' => '2026-11-24T12:00']))
            ->assertSessionHasErrors('ends_at');
        $this->post($store, $data + ['posted_by' => $employee->id, 'audience' => 'Employee'])
            ->assertSessionHasNoErrors()->assertRedirect(route('hris.resources.index', ['resource' => 'announcements']));

        $notice = Announcement::sole();
        $this->assertEquals($hr->id, $notice->posted_by);
        $this->assertSame('all', $notice->audience);
        $this->assertTrue($notice->starts_at->equalTo(Date::parse('2026-11-24 05:00:00 UTC')));

        $this->get(route('hris.resources.index', ['resource' => 'announcements']))
            ->assertInertia(fn ($page) => $page->where('records.data.0.starts_at', '2026-11-24T13:00')
                ->where('scheduledReminders.0.title', 'Office assembly')
                ->where('scheduledReminders.0.deadline', '2026-11-24T07:00:00.000000Z'));

        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->has('announcements', 0)->where('scheduledAnnouncements.0.id', $notice->id));

        $this->actingAs($employee)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->has('announcements', 0)->has('scheduledAnnouncements', 0));

        $this->travel(1)->hour();
        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('announcements.0.title', 'Office assembly')
            ->where('announcements.0.author_avatar', '/profile-photos/hr.jpg')
            ->where('announcements.0.visible_at', '2026-11-24T05:00:00.000000Z'));
    }

    public function test_dashboard_includes_all_active_announcements_beyond_the_five_slides(): void
    {
        $this->withoutVite();
        $this->travelTo(Date::parse('2026-11-24 04:00:00 UTC'));
        $employee = User::factory()->for(Role::factory()->state(['name' => 'Employee']))->create();
        $notices = collect(range(1, 7))->map(fn ($number) => Announcement::create([
            'title' => 'Notice '.$number, 'content' => 'Public message', 'is_published' => true,
        ]));

        $this->actingAs($employee)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->has('announcements', 7)
                ->where('announcements.0.id', $notices->last()->id)
                ->where('announcements.6.id', $notices->first()->id));
    }

    public function test_reminders_filter_deadlines_and_respect_payroll_permissions_in_manila_time(): void
    {
        $this->withoutVite();
        // December 1 in Manila, while UTC is still November 30.
        $this->travelTo(Date::parse('2026-11-30 16:30:00 UTC'));
        $admin = User::factory()->for(Role::factory()->state(['name' => 'Administrator']))->create();
        $hr = User::factory()->for(Role::factory()->state(['name' => 'HR Officer']))->create();
        $employee = User::factory()->for(Role::factory()->state(['name' => 'Employee']))->create();

        $notice = Announcement::create([
            'title' => 'Assembly deadline', 'content' => 'Public message', 'is_published' => true,
            'ends_at' => now()->addHour(),
        ]);
        $scheduled = Announcement::create([
            'title' => 'Next assembly', 'content' => 'Public message', 'is_published' => true,
            'starts_at' => now()->addHours(2), 'ends_at' => now()->addHours(3),
        ]);
        foreach ([
            ['is_published' => false, 'ends_at' => now()->addDay()],
            ['ends_at' => now()],
            ['ends_at' => null],
            ['audience' => 'HR Officer', 'ends_at' => now()->addDay()],
        ] as $attributes) {
            Announcement::create($attributes + [
                'title' => 'Excluded deadline', 'content' => 'Hidden message', 'is_published' => true,
            ]);
        }

        $period = PayrollPeriod::factory()->create(['end_date' => '2026-12-01']);
        PayrollPeriod::factory()->create(['end_date' => '2026-11-30']);
        PayrollPeriod::factory()->create(['end_date' => '2026-12-02', 'released_at' => now()]);
        $url = route('hris.resources.index', ['resource' => 'announcements']);

        $this->actingAs($admin)->get($url.'?q=no-match')
            ->assertInertia(fn ($page) => $page->has('records.data', 0)->has('scheduledReminders', 3)
                ->where('scheduledReminders.0.id', 'announcement-'.$notice->id)
                ->where('scheduledReminders.1.id', 'announcement-'.$scheduled->id)
                ->where('scheduledReminders.2.id', 'payroll-'.$period->id)
                ->where('scheduledReminders.2.deadline', '2026-12-01T15:59:59.999999Z'));
        $this->actingAs($hr)->get($url)
            ->assertInertia(fn ($page) => $page->has('scheduledReminders', 2)
                ->where('scheduledReminders.0.id', 'announcement-'.$notice->id)
                ->where('scheduledReminders.1.id', 'announcement-'.$scheduled->id));
        $this->actingAs($employee)->get($url)->assertForbidden();
    }
}
