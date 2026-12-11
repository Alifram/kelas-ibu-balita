<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_can_be_rendered(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.admin');
    }

    public function test_kader_dashboard_can_be_rendered(): void
    {
        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);

        $this->actingAs($kader)
            ->get(route('kader.dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.kader');
    }

    public function test_ibu_dashboard_can_be_rendered(): void
    {
        $ibu = User::factory()->create([
            'role' => 'ibu',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);

        $this->actingAs($ibu)
            ->get(route('ibu.dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.ibu');
    }
}
