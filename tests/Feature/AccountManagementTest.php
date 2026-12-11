<?php

namespace Tests\Feature;

use App\Models\Posyandu;
use App\Models\Kelas;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
    }

    private function posyandu(): Posyandu
    {
        return Posyandu::create([
            'nama' => 'Posyandu Melati',
            'desa' => 'Silado',
            'alamat' => 'Jalan Raya Silado',
            'ketua' => 'Ibu Siti',
            'no_hp' => '081234567890',
            'jadwal_pelayanan' => 'Setiap tanggal 10',
        ]);
    }

    private function dataKader(array $tambahan = []): array
    {
        return array_merge([
            'name' => 'Budi Kader',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'posyandu_id' => $this->posyandu()->id,
            'status' => 'aktif',
            'password' => 'PasswordAwal123!',
            'hak_akses' => [
                'data_peserta',
                'kehadiran',
                'nilai',
            ],
        ], $tambahan);
    }

    public function test_admin_can_view_account_management_pages(): void
    {
        $admin = $this->admin();
        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $this->posyandu()->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.akun.index'))
            ->assertOk()
            ->assertViewIs('admin.akun.index');

        $this->get(route('admin.akun.create'))
            ->assertOk()
            ->assertViewIs('admin.akun.form');

        $this->get(route('admin.akun.edit', $kader))
            ->assertOk()
            ->assertViewIs('admin.akun.form');
    }

    public function test_admin_can_create_kader_account(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.akun.store'), $this->dataKader())
            ->assertRedirect(route('admin.akun.index'))
            ->assertSessionHas('success');

        $kader = User::where('email', 'budi@example.com')->firstOrFail();

        $this->assertSame('kader', $kader->role);
        $this->assertSame('aktif', $kader->status);
        $this->assertTrue($kader->must_change_password);
        $this->assertTrue(Hash::check('PasswordAwal123!', $kader->password));
        $this->assertSame(
            ['data_peserta', 'kehadiran', 'nilai'],
            $kader->hak_akses
        );
    }

    public function test_admin_cannot_create_kader_with_invalid_data(): void
    {
        $data = $this->dataKader([
            'email' => 'budi@example.com',
            'phone' => 'nomor-tidak-valid',
            'password' => 'pendek',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.akun.store'), $data)
            ->assertSessionHasErrors([
                'phone',
                'password',
            ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'budi@example.com',
        ]);
    }

    public function test_admin_can_update_kader_account(): void
    {
        $posyandu = $this->posyandu();

        $kader = User::factory()->create([
            'name' => 'Budi Lama',
            'email' => 'budi@example.com',
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.akun.update', $kader), [
                'name' => 'Budi Baru',
                'email' => 'budi.baru@example.com',
                'phone' => '081234567891',
                'posyandu_id' => $posyandu->id,
                'status' => 'menunggu',
                'hak_akses' => ['kehadiran', 'laporan'],
            ])
            ->assertRedirect(route('admin.akun.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $kader->id,
            'name' => 'Budi Baru',
            'email' => 'budi.baru@example.com',
            'status' => 'menunggu',
        ]);
    }

    public function test_admin_can_reset_kader_password_and_force_password_change(): void
    {
        $posyandu = $this->posyandu();

        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.akun.update', $kader), [
                'name' => $kader->name,
                'email' => $kader->email,
                'posyandu_id' => $posyandu->id,
                'status' => 'aktif',
                'password' => 'PasswordBaru123!',
            ])
            ->assertRedirect(route('admin.akun.index'));

        $kader->refresh();

        $this->assertTrue(Hash::check('PasswordBaru123!', $kader->password));
        $this->assertTrue($kader->must_change_password);
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.akun.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'status' => 'nonaktif',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'status' => 'aktif',
        ]);
    }

    public function test_admin_cannot_deactivate_kader_with_ongoing_session(): void
    {
        $posyandu = $this->posyandu();

        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
        ]);

        $kelas = Kelas::create([
            'nama' => 'Kelas Balita Melati',
            'kelompok_usia' => '0-1 tahun',
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);

        SesiKelas::create([
            'kelas_id' => $kelas->id,
            'pertemuan_ke' => 1,
            'topik' => 'Pengenalan Kesehatan Balita',
            'tanggal' => now()->toDateString(),
            'status' => 'berlangsung',
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.akun.update', $kader), [
                'name' => $kader->name,
                'email' => $kader->email,
                'posyandu_id' => $posyandu->id,
                'status' => 'nonaktif',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $kader->id,
            'status' => 'aktif',
        ]);
    }

    public function test_admin_cannot_delete_kader_that_is_assigned_to_a_class(): void
    {
        $posyandu = $this->posyandu();

        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
        ]);

        Kelas::create([
            'nama' => 'Kelas Balita Melati',
            'kelompok_usia' => '0-1 tahun',
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.akun.destroy', $kader))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $kader->id,
        ]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete(route('admin.akun.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
        ]);
    }

    public function test_kader_and_ibu_cannot_access_account_management(): void
    {
        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);

        $ibu = User::factory()->create([
            'role' => 'ibu',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);

        $this->actingAs($kader)
            ->get(route('admin.akun.index'))
            ->assertForbidden();

        $this->actingAs($ibu)
            ->get(route('admin.akun.index'))
            ->assertForbidden();
    }

    public function test_admin_cannot_manage_ibu_account_through_account_module(): void
    {
        $ibu = User::factory()->create([
            'role' => 'ibu',
            'status' => 'aktif',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.akun.edit', $ibu))
            ->assertNotFound();

        $this->get(route('admin.akun.show', $ibu))
            ->assertNotFound();

        $this->put(route('admin.akun.update', $ibu), [
            'name' => 'Ibu Baru',
            'email' => 'ibu@example.com',
            'status' => 'aktif',
        ])->assertNotFound();

        $this->delete(route('admin.akun.destroy', $ibu))
            ->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id' => $ibu->id,
        ]);
    }
}
