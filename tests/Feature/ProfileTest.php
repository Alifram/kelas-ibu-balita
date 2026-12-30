<?php

namespace Tests\Feature;

use App\Models\IbuWali;
use App\Models\Posyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function buatPosyandu(): Posyandu
    {
        return Posyandu::create([
            'nama' => 'Posyandu Melati',
            'desa' => 'Sumbang',
        ]);
    }

    public function test_kader_dapat_melihat_dan_memperbarui_profilnya(): void
    {
        $posyandu = $this->buatPosyandu();

        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($kader)
            ->get(route('profil.edit'))
            ->assertOk()
            ->assertViewIs('profil.edit')
            ->assertSee('Posyandu Melati');

        $this->put(route('profil.update'), [
            'name' => 'Kader Baru',
            'email' => 'kader.baru@example.com',
            'phone' => '081234567890',
            'address' => 'Desa Sumbang',
        ])->assertRedirect(route('profil.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $kader->id,
            'name' => 'Kader Baru',
            'email' => 'kader.baru@example.com',
            'phone' => '081234567890',
            'address' => 'Desa Sumbang',
        ]);
    }

    public function test_ibu_dapat_memperbarui_profil_dan_biodatanya(): void
    {
        $posyandu = $this->buatPosyandu();

        $ibu = IbuWali::create([
            'nik' => '3301234567890001',
            'nama' => 'Ibu Lama',
            'email' => 'ibu.lama@example.com',
            'no_hp' => '081111111111',
            'alamat' => 'Alamat Lama',
            'posyandu_id' => $posyandu->id,
        ]);

        $user = User::factory()->create([
            'role' => 'ibu',
            'status' => 'aktif',
            'ibu_wali_id' => $ibu->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($user)
            ->get(route('profil.edit'))
            ->assertOk()
            ->assertViewIs('profil.edit')
            ->assertSee('Posyandu Melati');

        $this->put(route('profil.update'), [
            'name' => 'Ibu Baru',
            'email' => 'ibu.baru@example.com',
            'phone' => '082222222222',
            'address' => 'Alamat Baru',
        ])->assertRedirect(route('profil.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Ibu Baru',
            'email' => 'ibu.baru@example.com',
            'phone' => '082222222222',
            'address' => 'Alamat Baru',
        ]);

        $this->assertDatabaseHas('ibu_wali', [
            'id' => $ibu->id,
            'nama' => 'Ibu Baru',
            'email' => 'ibu.baru@example.com',
            'no_hp' => '082222222222',
            'alamat' => 'Alamat Baru',
        ]);
    }

    public function test_profil_menolak_email_yang_sudah_digunakan_akun_lain(): void
    {
        $kader = User::factory()->create([
            'role' => 'kader',
            'must_change_password' => false,
        ]);

        User::factory()->create([
            'email' => 'sudah.dipakai@example.com',
        ]);

        $this->actingAs($kader)
            ->put(route('profil.update'), [
                'name' => 'Kader Contoh',
                'email' => 'sudah.dipakai@example.com',
                'phone' => '081234567890',
                'address' => 'Desa Sumbang',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', [
            'id' => $kader->id,
            'email' => 'sudah.dipakai@example.com',
        ]);
    }

    public function test_admin_tidak_dapat_mengakses_halaman_profil(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('profil.edit'))
            ->assertForbidden();
    }

    public function test_ibu_tanpa_data_ibu_wali_tidak_dapat_memperbarui_profil(): void
    {
        $user = User::factory()->create([
            'role' => 'ibu',
            'ibu_wali_id' => null,
            'must_change_password' => false,
        ]);

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'name' => 'Ibu Tanpa Data',
                'email' => 'tanpa.data@example.com',
                'phone' => '081234567890',
                'address' => 'Desa Sumbang',
            ])
            ->assertNotFound();
    }
}