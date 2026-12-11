<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => false,
            'password' => 'PasswordAman123!',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'PasswordAman123!',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_kader_login_redirects_to_kader_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'must_change_password' => false,
            'password' => 'PasswordAman123!',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'PasswordAman123!',
        ]);

        $response->assertRedirect(route('kader.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_ibu_login_redirects_to_ibu_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'ibu',
            'status' => 'aktif',
            'must_change_password' => false,
            'password' => 'PasswordAman123!',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'PasswordAman123!',
        ]);

        $response->assertRedirect(route('ibu.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_users_cannot_access_other_roles_dashboards(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'must_change_password' => false,
        ]);

        $kader = User::factory()->create([
            'role' => 'kader',
            'must_change_password' => false,
        ]);

        $ibu = User::factory()->create([
            'role' => 'ibu',
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('kader.dashboard'))
            ->assertForbidden();

        $this->actingAs($kader)
            ->get(route('ibu.dashboard'))
            ->assertForbidden();

        $this->actingAs($ibu)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_user_must_change_password_before_accessing_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => true,
            'password' => 'PasswordSementara123!',
        ]);

        $loginResponse = $this->post('/login', [
            'email' => $user->email,
            'password' => 'PasswordSementara123!',
        ]);

        $loginResponse->assertRedirect(route('password.edit'));
        $this->assertAuthenticatedAs($user);

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('password.edit'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'role' => 'kader',
            'status' => 'nonaktif',
            'password' => 'PasswordAman123!',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'PasswordAman123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
