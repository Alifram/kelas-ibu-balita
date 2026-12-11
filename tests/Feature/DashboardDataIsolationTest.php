<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kelas;
use App\Models\Posyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_kader_only_sees_data_from_own_posyandu(): void
    {
        $posyanduA = Posyandu::create([
            'nama' => 'Posyandu Melati',
            'desa' => 'Desa Melati',
        ]);

        $posyanduB = Posyandu::create([
            'nama' => 'Posyandu Mawar',
            'desa' => 'Desa Mawar',
        ]);

        $kaderA = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'must_change_password' => false,
            'posyandu_id' => $posyanduA->id,
        ]);

        $kaderB = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'must_change_password' => false,
            'posyandu_id' => $posyanduB->id,
        ]);

        $kelasA = Kelas::create([
            'nama' => 'Kelas Melati',
            'kelompok_usia' => '0-1 tahun',
            'posyandu_id' => $posyanduA->id,
            'kader_id' => $kaderA->id,
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);

        $kelasB = Kelas::create([
            'nama' => 'Kelas Mawar',
            'kelompok_usia' => '0-1 tahun',
            'posyandu_id' => $posyanduB->id,
            'kader_id' => $kaderB->id,
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);

        $kelasSilang = Kelas::create([
            'nama' => 'Kelas Silang',
            'kelompok_usia' => '1-2 tahun',
            'posyandu_id' => $posyanduB->id,
            'kader_id' => $kaderA->id,
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);

        $ibuA = IbuWali::create([
            'nik' => '3301000000000001',
            'nama' => 'Ibu Melati',
            'posyandu_id' => $posyanduA->id,
        ]);

        $ibuB = IbuWali::create([
            'nik' => '3301000000000002',
            'nama' => 'Ibu Mawar',
            'posyandu_id' => $posyanduB->id,
        ]);

        Balita::create([
            'ibu_wali_id' => $ibuA->id,
            'nama' => 'Anak Melati',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2025-01-01',
            'kelas_id' => $kelasA->id,
            'aktif' => true,
        ]);
        
        Balita::create([
            'ibu_wali_id' => $ibuB->id,
            'nama' => 'Anak Mawar',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2025-02-01',
            'kelas_id' => $kelasB->id,
            'aktif' => true,
        ]);
        
        Balita::create([
            'ibu_wali_id' => $ibuB->id,
            'nama' => 'Anak Kelas Silang',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2025-03-01',
            'kelas_id' => $kelasSilang->id,
            'aktif' => true,
        ]);

        $response = $this->actingAs($kaderA)
            ->get(route('kader.dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard.kader')
            ->assertViewHas('statistik', function ($statistik) {
                return $statistik['kelas'] === 1
                    && $statistik['peserta'] === 1;
            });
    }

    public function test_ibu_only_sees_her_own_children(): void
    {
        $posyandu = Posyandu::create([
            'nama' => 'Posyandu Sehat',
            'desa' => 'Desa Sehat',
        ]);

        $ibuA = IbuWali::create([
            'nik' => '3302000000000001',
            'nama' => 'Ibu Pertama',
            'posyandu_id' => $posyandu->id,
        ]);

        $ibuB = IbuWali::create([
            'nik' => '3302000000000002',
            'nama' => 'Ibu Kedua',
            'posyandu_id' => $posyandu->id,
        ]);

        $akunIbuA = User::factory()->create([
            'name' => 'Akun Ibu Pertama',
            'role' => 'ibu',
            'status' => 'aktif',
            'must_change_password' => false,
            'ibu_wali_id' => $ibuA->id,
        ]);

        User::factory()->create([
            'name' => 'Akun Ibu Kedua',
            'role' => 'ibu',
            'status' => 'aktif',
            'must_change_password' => false,
            'ibu_wali_id' => $ibuB->id,
        ]);

        // Membuat balita milik masing-masing Ibu/Wali.
        Balita::create([
            'ibu_wali_id' => $ibuA->id,
            'nama' => 'Anak Pertama',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2025-01-01',
            'aktif' => true,
        ]);

        Balita::create([
            'ibu_wali_id' => $ibuB->id,
            'nama' => 'Anak Kedua',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2025-02-01',
            'aktif' => true,
        ]);

        $response = $this->actingAs($akunIbuA)
            ->get(route('ibu.dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard.ibu')
            ->assertViewHas('ibu', function ($profil) use ($ibuA) {
                return $profil->id === $ibuA->id;
            })
            ->assertViewHas('anak', function ($anak) {
                return $anak->pluck('nama')->all() === [
                    'Anak Pertama',
                ];
            });
    }
}
