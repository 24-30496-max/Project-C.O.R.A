<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_weak_passwords(): void
    {
        $this->post(route('register'), [
            'name' => 'Weak', 'email' => 'weak@example.com', 'password' => 'short', 'password_confirmation' => 'short', 'terms' => 1,
        ])->assertSessionHasErrors('password');
    }

    public function test_sign_in_and_sign_out(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'Secret123'])->assertRedirect();
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_wrong_password_shows_a_helpful_error(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_profile_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), ['name' => 'New Name', 'email' => $user->email])->assertRedirect();
        $this->assertSame('New Name', $user->fresh()->name);

        $this->actingAs($user)->put(route('profile.preferences'), ['chart_range' => '7d', 'temp_unit' => 'f'])->assertRedirect();
        $this->assertSame('f', $user->fresh()->pref('temp_unit'));
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'wrong', 'password' => 'Newpass123', 'password_confirmation' => 'Newpass123',
        ])->assertSessionHasErrors('current_password');
    }
}
