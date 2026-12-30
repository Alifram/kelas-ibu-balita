<?php

namespace Tests\Feature;

use App\Models\Posyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaderPosyanduTest extends TestCase
{
    use RefreshDatabase;

    private function buatPosyandu(array $tambahan = []): Posyandu
    {
        return Posyandu::create(array_merge([
            'nama' => 'Posyandu Melati',
            'desa' => 'Silado',
            'alamat' => 'Jalan Raya Silado',
            'ketua' => 'Ibu Siti',
            'no_hp' => '081234567890',
            'jadwal_pelayanan' => 'Setiap tanggal 10',
        ], $tambahan));
    }

    public function test_kader_dapat_melihat_informasi_posyandu_miliknya(): void
    {
        $posyandu = $this->buatPosyandu();

        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($kader)
            ->get(route('kader.posyandu.edit'))
            ->assertOk()
            ->assertViewIs('kader.posyandu.edit')
            ->assertSee('Posyandu Melati')
            ->assertSee('Jalan Raya Silado')
            ->assertSee('Ibu Siti')
            ->assertSee('081234567890')
            ->assertSee('Setiap tanggal 10');
    }

    public function test_kader_tidak_dapat_melihat_posyandu_milik_kader_lain(): void
    {
        $posyandu = $this->buatPosyandu();

        $posyanduLain = $this->buatPosyandu([
            'nama' => 'Posyandu Mawar',
            'desa' => 'Sumbang',
        ]);

        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($kader)
            ->get(route('kader.posyandu.edit'))
            ->assertOk()
            ->assertSee('Posyandu Melati')
            ->assertDontSee('Posyandu Mawar');
    }

    public function test_kader_tanpa_posyandu_tidak_dapat_membuka_halaman(): void
    {
        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => null,
            'must_change_password' => false,
        ]);

        $this->actingAs($kader)
            ->get(route('kader.posyandu.edit'))
            ->assertNotFound();
    }

    public function test_admin_tidak_dapat_membuka_halaman_posyandu_kader(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('kader.posyandu.edit'))
            ->assertForbidden();
    }
}