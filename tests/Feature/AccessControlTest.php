<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.analytics'))->assertRedirect(route('login'));
    }

    public function test_unapproved_members_cannot_open_the_dashboard(): void
    {
        $user = User::factory()->create(); // verified, staff, not approved

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.equipment'))->assertForbidden();
    }

    public function test_unverified_users_are_sent_to_verification(): void
    {
        $user = User::factory()->approvedStaff()->unverified()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    }

    public function test_approved_staff_see_the_dashboard_but_not_the_admin_area(): void
    {
        $staff = User::factory()->approvedStaff()->create();

        foreach (['dashboard', 'dashboard.history', 'dashboard.alerts', 'dashboard.equipment', 'dashboard.targets'] as $route) {
            $this->actingAs($staff)->get(route($route))->assertOk();
        }
        $this->actingAs($staff)->get(route('admin.analytics'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users'))->assertForbidden();
    }

    public function test_staff_cannot_change_target_ranges_or_unlock_the_emergency_stop(): void
    {
        $staff = User::factory()->approvedStaff()->create();

        $this->actingAs($staff)->put(route('dashboard.targets.update'), ['ranges' => []])->assertForbidden();
        $this->actingAs($staff)->post(route('dashboard.equipment.release'))->assertForbidden();
    }

    public function test_owner_can_open_every_admin_page(): void
    {
        $owner = User::factory()->owner()->create();

        foreach (['admin.analytics', 'admin.users', 'admin.articles.index', 'admin.articles.create', 'admin.faqs', 'admin.testimonials', 'admin.messages', 'admin.audit', 'admin.errors', 'admin.sms'] as $route) {
            $this->actingAs($owner)->get(route($route))->assertOk();
        }
    }

    public function test_owner_approves_a_new_member(): void
    {
        $owner = User::factory()->owner()->create();
        $member = User::factory()->create();

        $this->actingAs($owner)->patch(route('admin.users.update', $member), ['role' => 'staff', 'is_approved' => 1])->assertRedirect();

        $this->assertTrue($member->fresh()->canUseDashboard());
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.update']);
    }

    public function test_owner_cannot_remove_their_own_access(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->patch(route('admin.users.update', $owner), ['role' => 'staff', 'is_approved' => 1]);

        $this->assertTrue($owner->fresh()->isOwner());
    }

    public function test_role_cannot_be_set_through_registration(): void
    {
        $this->post(route('register'), [
            'name' => 'Sneaky Person', 'email' => 'sneaky@example.com', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
            'terms' => 1, 'role' => 'owner', 'is_approved' => 1,
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'sneaky@example.com')->first();
        $this->assertSame('staff', $user->role);
        $this->assertFalse($user->is_approved);
        $this->assertNotSame('Secret123', $user->password);
    }
}
