<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_accessible(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign In');
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/dashboard')
            ->assertRedirect('/login');
    }

    public function test_active_user_can_login(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
            'role' => 'requester',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'user_login',
        ]);
    }

    public function test_invalid_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_requester_cannot_access_admin(): void
    {
        $user = User::factory()->create([
            'role' => 'requester',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_requester_cannot_access_staff(): void
    {
        $user = User::factory()->create([
            'role' => 'requester',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/staff/dashboard')
            ->assertForbidden();
    }

    public function test_ict_officer_can_access_staff(): void
    {
        $user = User::factory()->create([
            'role' => 'ict_officer',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/staff/dashboard')
            ->assertOk();
    }

    public function test_ict_officer_cannot_access_admin(): void
    {
        $user = User::factory()->create([
            'role' => 'ict_officer',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/admin/dashboard')
            ->assertOk();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'user_logout',
        ]);
    }

    public function test_deactivated_session_is_terminated(): void
    {
        $user = User::factory()->create([
            'is_active' => false,
            'role' => 'requester',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
