<?php

namespace Tests\Feature;

use App\Models\IbuWali;
use App\Models\Kelas;
use App\Models\Posyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosyanduManagementTest extends TestCase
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

    private function dataPosyandu(array $tambahan = []): array
    {
        return array_merge([
            'nama' => 'Posyandu Melati',
            'desa' => 'Silado',
            'alamat' => 'Jalan Raya Silado',
            'ketua' => 'Ibu Siti',
            'no_hp' => '081234567890',
            'jadwal_pelayanan' => 'Setiap tanggal 10',
        ], $tambahan);
    }

    public function test_admin_can_view_posyandu_pages(): void
    {
        $admin = $this->admin();
        $posyandu = Posyandu::create($this->dataPosyandu());

        $this->actingAs($admin)
            ->get(route('admin.posyandu.index'))
            ->assertOk()
            ->assertViewIs('admin.posyandu.index');

        $this->get(route('admin.posyandu.create'))
            ->assertOk()
            ->assertViewIs('admin.posyandu.form');

        $this->get(route('admin.posyandu.show', $posyandu))
            ->assertOk()
            ->assertViewIs('admin.posyandu.show');

        $this->get(route('admin.posyandu.edit', $posyandu))
            ->assertOk()
            ->assertViewIs('admin.posyandu.form');
    }

    public function test_admin_can_create_posyandu(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.posyandu.store'), $this->dataPosyandu())
            ->assertRedirect(route('admin.posyandu.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('posyandu', [
            'nama' => 'Posyandu Melati',
            'desa' => 'Silado',
        ]);
    }

    public function test_admin_can_update_posyandu(): void
    {
        $posyandu = Posyandu::create($this->dataPosyandu());

        $this->actingAs($this->admin())
            ->put(route('admin.posyandu.update', $posyandu), $this->dataPosyandu([
                'nama' => 'Posyandu Mawar',
                'desa' => 'Sumbang',
            ]))
            ->assertRedirect(route('admin.posyandu.show', $posyandu))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('posyandu', [
            'id' => $posyandu->id,
            'nama' => 'Posyandu Mawar',
            'desa' => 'Sumbang',
        ]);
    }

    public function test_admin_can_delete_empty_posyandu(): void
    {
        $posyandu = Posyandu::create($this->dataPosyandu());

        $this->actingAs($this->admin())
            ->delete(route('admin.posyandu.destroy', $posyandu))
            ->assertRedirect(route('admin.posyandu.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('posyandu', [
            'id' => $posyandu->id,
        ]);
    }

    public function test_admin_cannot_delete_posyandu_that_has_a_kader(): void
    {
        $posyandu = Posyandu::create($this->dataPosyandu());

        User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.posyandu.destroy', $posyandu))
            ->assertRedirect(route('admin.posyandu.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('posyandu', [
            'id' => $posyandu->id,
        ]);
    }

    public function test_admin_cannot_delete_posyandu_that_has_an_ibu_wali(): void
    {
        $posyandu = Posyandu::create($this->dataPosyandu());

        IbuWali::create([
            'nik' => '3301000000000001',
            'nama' => 'Ibu Melati',
            'posyandu_id' => $posyandu->id,
        ]);

        $this->actingAs($this->admin())
            ->delete(route('admin.posyandu.destroy', $posyandu))
            ->assertRedirect(route('admin.posyandu.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('posyandu', [
            'id' => $posyandu->id,
        ]);
    }

    public function test_admin_cannot_delete_posyandu_that_has_a_class(): void
    {
        $posyandu = Posyandu::create($this->dataPosyandu());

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
            ->delete(route('admin.posyandu.destroy', $posyandu))
            ->assertRedirect(route('admin.posyandu.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('posyandu', [
            'id' => $posyandu->id,
        ]);
    }

    public function test_posyandu_form_rejects_invalid_data(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.posyandu.store'), $this->dataPosyandu([
                'nama' => '',
                'desa' => 'Desa Tidak Terdaftar',
                'alamat' => '',
                'no_hp' => 'abc',
            ]))
            ->assertSessionHasErrors([
                'nama',
                'desa',
                'alamat',
                'no_hp',
            ]);

        $this->assertDatabaseCount('posyandu', 0);
    }

    public function test_kader_cannot_access_posyandu_management(): void
    {
        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);

        $this->actingAs($kader)
            ->get(route('admin.posyandu.index'))
            ->assertForbidden();
    }

    public function test_ibu_cannot_access_posyandu_management(): void
    {
        $ibu = User::factory()->create([
            'role' => 'ibu',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);

        $this->actingAs($ibu)
            ->get(route('admin.posyandu.index'))
            ->assertForbidden();
    }
}