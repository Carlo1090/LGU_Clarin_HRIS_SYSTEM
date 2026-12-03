<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireIdleHrisSession;
use App\Models\Announcement;
use App\Models\Employee;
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
            ['audience' => 'HR Office'],
        ] as $attributes) {
            Announcement::create($attributes + ['title' => 'Hidden notice', 'content' => 'Hidden message', 'is_published' => true]);
        }

        foreach (Role::query()->get() as $role) {
            $factory = User::factory()->for($role);
            if ($role->name === 'Employee') {
                $factory = $factory->for(Employee::factory()->state(['profile_review_status' => 'approved']));
            }
            $this->actingAs($factory->create())
                ->get(route('dashboard'))->assertOk()
                ->assertInertia(fn ($page) => $page->component('dashboard')
                    ->has('announcements', 2)
                    ->where('announcements.0.id', $latest->id)
                    ->where('announcements.0.visible_at', '2026-11-24T05:00:00.000000Z')
                    ->where('announcements.1.id', $older->id)
                    ->where('canManageAnnouncements', in_array($role->name, ['HRMO Head', 'HR Office', 'HRMO Head'], true)));
        }
    }

    public function test_hr_can_schedule_a_public_announcement_in_manila_time(): void
    {
        $this->withoutVite();
        $this->travelTo(Date::parse('2026-11-24 04:00:00 UTC'));
        $hr = User::factory()->create([
            'role_id' => Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web'])->id,
            'avatar' => '/profile-photos/hr.jpg',
        ]);
        $employee = User::factory()->for(Employee::factory()->state(['profile_review_status' => 'approved']))->create(['role_id' => Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web'])->id]);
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
        $this->withSession([ExpireIdleHrisSession::LAST_ACTIVITY => now()->timestamp])
            ->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('announcements.0.title', 'Office assembly')
            ->where('announcements.0.author_avatar', '/profile-photos/hr.jpg')
            ->where('announcements.0.visible_at', '2026-11-24T05:00:00.000000Z'));
    }

    public function test_active_announcements_appear_once_in_each_recipients_bell_and_can_be_read(): void
    {
        $this->withoutVite();
        $this->travelTo(Date::parse('2026-11-25 00:00:00 UTC'));
        $first = User::factory()->create();
        $second = User::factory()->create();
        $note = Announcement::create([
            'title' => 'Scheduled office notice',
            'content' => 'See the dashboard.',
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
            'is_published' => true,
        ]);

        $this->actingAs($first)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('notifications.unreadCount', 0));

        $this->travel(1)->hour();
        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('notifications.unreadCount', 1)
            ->where('notifications.items.0.title', $note->title)
            ->where('notifications.items.0.type', 'announcement')
            ->where('notifications.items.0.createdAt', '2026-11-25T01:00:00+00:00'));

        $notification = $first->notifications()->sole();
        $this->post(route('notifications.read', $notification))->assertStatus(303);
        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('notifications.unreadCount', 0)
            ->where('notifications.items.0.isRead', true));
        $this->assertDatabaseCount('notifications', 1);

        $this->actingAs($second)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('notifications.unreadCount', 1));
        $this->travel(1)->hour();
        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('notifications.unreadCount', 0)
            ->has('notifications.items', 0));
    }

    public function test_dashboard_includes_all_active_announcements_beyond_the_five_slides(): void
    {
        $this->withoutVite();
        $this->travelTo(Date::parse('2026-11-24 04:00:00 UTC'));
        $employeeRole = Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
        $employee = User::factory()->for($employeeRole)
            ->for(Employee::factory()->state(['profile_review_status' => 'approved']))->create();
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
        $headRole = Role::query()->firstOrCreate(['name' => 'HRMO Head', 'guard_name' => 'web']);
        $admin = User::factory()->for($headRole)->create();
        $hrRole = Role::query()->firstOrCreate(['name' => 'HR Office', 'guard_name' => 'web']);
        $hr = User::factory()->for($hrRole)->create();
        $employeeRole = Role::query()->firstOrCreate(['name' => 'Employee', 'guard_name' => 'web']);
        $employee = User::factory()->for($employeeRole)
            ->for(Employee::factory()->state(['profile_review_status' => 'approved']))->create();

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
