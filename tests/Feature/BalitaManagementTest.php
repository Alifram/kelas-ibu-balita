<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kelas;
use App\Models\Kehadiran;
use App\Models\Pengukuran;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalitaManagementTest extends TestCase
{
    use RefreshDatabase;

    private function buatPosyandu(string $nama): Posyandu
    {
        return Posyandu::create([
            'nama' => $nama,
            'desa' => 'Sumbang',
        ]);
    }

    private function buatKader(Posyandu $posyandu): User
    {
        return User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
            'must_change_password' => false,
        ]);
    }

    private function buatIbu(Posyandu $posyandu, string $nik = '3301234567890001'): IbuWali
    {
        return IbuWali::create([
            'nik' => $nik,
            'nama' => 'Ibu Contoh',
            'posyandu_id' => $posyandu->id,
            'aktif' => true,
        ]);
    }

    private function buatKelas(
        Posyandu $posyandu,
        User $kader,
        string $kelompokUsia = '0-12',
        int $kapasitas = 20,
        string $status = 'aktif'
    ): Kelas {
        return Kelas::create([
            'nama' => 'Kelas Contoh',
            'kelompok_usia' => $kelompokUsia,
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
            'kapasitas' => $kapasitas,
            'status' => $status,
        ]);
    }

    private function dataBalita(array $tambahan = []): array
    {
        return array_merge([
            'ibu_wali_id' => null,
            'nama' => 'Anak Contoh',
            'nik' => '3301234567890002',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subMonths(6)->toDateString(),
            'berat_lahir' => 3.2,
            'panjang_lahir' => 49,
            'kelas_id' => null,
            'aktif' => 1,
        ], $tambahan);
    }

    public function test_kader_hanya_melihat_balita_dari_posyandunya(): void
    {
        $posyanduA = $this->buatPosyandu('Posyandu Melati');
        $posyanduB = $this->buatPosyandu('Posyandu Mawar');

        $kader = $this->buatKader($posyanduA);

        $ibuA = $this->buatIbu($posyanduA);
        $ibuB = $this->buatIbu($posyanduB, '3301234567890003');

        Balita::create([
            'ibu_wali_id' => $ibuA->id,
            'nama' => 'Anak Melati',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2025-01-01',
        ]);

        Balita::create([
            'ibu_wali_id' => $ibuB->id,
            'nama' => 'Anak Mawar',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2025-02-01',
        ]);

        $response = $this->actingAs($kader)
            ->get(route('kader.balita.index'));

        $response->assertOk()
            ->assertSee('Anak Melati')
            ->assertDontSee('Anak Mawar');
    }

    public function test_kader_dapat_membuat_balita_dan_kelas_dipilih_otomatis(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $ibu = $this->buatIbu($posyandu);

        $kelas = $this->buatKelas($posyandu, $kader, '0-12');

        $data = $this->dataBalita([
            'ibu_wali_id' => $ibu->id,
        ]);

        $response = $this->actingAs($kader)
            ->post(route('kader.balita.store'), $data);

        $response->assertRedirect(route('kader.balita.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('balita', [
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Anak Contoh',
            'kelas_id' => $kelas->id,
            'aktif' => true,
        ]);
    }

    public function test_kader_tidak_dapat_mendaftarkan_balita_ke_ibu_dari_posyandu_lain(): void
    {
        $posyanduA = $this->buatPosyandu('Posyandu Melati');
        $posyanduB = $this->buatPosyandu('Posyandu Mawar');

        $kader = $this->buatKader($posyanduA);
        $ibuB = $this->buatIbu($posyanduB);

        $response = $this->actingAs($kader)
            ->post(
                route('kader.balita.store'),
                $this->dataBalita([
                    'ibu_wali_id' => $ibuB->id,
                ])
            );

        $response->assertSessionHasErrors('ibu_wali_id');

        $this->assertDatabaseMissing('balita', [
            'nama' => 'Anak Contoh',
        ]);
    }

    public function test_validasi_menolak_kelas_dengan_kelompok_usia_yang_tidak_sesuai(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $ibu = $this->buatIbu($posyandu);

        $kelas = $this->buatKelas($posyandu, $kader, '12-24');

        $response = $this->actingAs($kader)
            ->post(
                route('kader.balita.store'),
                $this->dataBalita([
                    'ibu_wali_id' => $ibu->id,
                    'kelas_id' => $kelas->id,
                ])
            );

        $response->assertSessionHasErrors('kelas_id');

        $this->assertDatabaseMissing('balita', [
            'nama' => 'Anak Contoh',
        ]);
    }

    public function test_validasi_menolak_kelas_yang_sudah_penuh(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $ibuPertama = $this->buatIbu($posyandu);
        $ibuKedua = $this->buatIbu($posyandu, '3301234567890003');

        $kelas = $this->buatKelas($posyandu, $kader, '0-12', 1);

        Balita::create([
            'ibu_wali_id' => $ibuPertama->id,
            'nama' => 'Anak Pertama',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subMonths(6)->toDateString(),
            'kelas_id' => $kelas->id,
            'aktif' => true,
        ]);

        $response = $this->actingAs($kader)
            ->post(
                route('kader.balita.store'),
                $this->dataBalita([
                    'ibu_wali_id' => $ibuKedua->id,
                    'nik' => '3301234567890004',
                    'kelas_id' => $kelas->id,
                ])
            );

        $response->assertSessionHasErrors('kelas_id');

        $this->assertDatabaseMissing('balita', [
            'nama' => 'Anak Contoh',
        ]);
    }

    public function test_validasi_menolak_tanggal_lahir_di_masa_depan(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $ibu = $this->buatIbu($posyandu);

        $response = $this->actingAs($kader)
            ->post(
                route('kader.balita.store'),
                $this->dataBalita([
                    'ibu_wali_id' => $ibu->id,
                    'tanggal_lahir' => now()->addDay()->toDateString(),
                ])
            );

        $response->assertSessionHasErrors('tanggal_lahir');

        $this->assertDatabaseMissing('balita', [
            'nama' => 'Anak Contoh',
        ]);
    }

    public function test_kader_tidak_dapat_mengakses_balita_milik_posyandu_lain(): void
    {
        $posyanduA = $this->buatPosyandu('Posyandu Melati');
        $posyanduB = $this->buatPosyandu('Posyandu Mawar');

        $kader = $this->buatKader($posyanduA);
        $ibuB = $this->buatIbu($posyanduB);

        $balita = Balita::create([
            'ibu_wali_id' => $ibuB->id,
            'nama' => 'Anak Mawar',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2025-01-01',
        ]);

        $this->actingAs($kader)
            ->get(route('kader.balita.edit', $balita))
            ->assertForbidden();

        $this->actingAs($kader)
            ->get(route('kader.balita.show', $balita))
            ->assertForbidden();

        $this->actingAs($kader)
            ->put(route('kader.balita.update', $balita), [])
            ->assertForbidden();

        $this->actingAs($kader)
            ->delete(route('kader.balita.destroy', $balita))
            ->assertForbidden();

        $this->assertDatabaseHas('balita', [
            'id' => $balita->id,
            'nama' => 'Anak Mawar',
        ]);
    }

    public function test_balita_tanpa_riwayat_dapat_dihapus(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $ibu = $this->buatIbu($posyandu);

        $balita = Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Anak Tanpa Riwayat',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2025-01-01',
        ]);

        $response = $this->actingAs($kader)
            ->delete(route('kader.balita.destroy', $balita));

        $response->assertRedirect();

        $this->assertDatabaseMissing('balita', [
            'id' => $balita->id,
        ]);
    }

    public function test_balita_dengan_riwayat_kehadiran_dinonaktifkan(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $ibu = $this->buatIbu($posyandu);

        $kelas = $this->buatKelas($posyandu, $kader);

        $balita = Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Anak Memiliki Kehadiran',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2025-01-01',
            'kelas_id' => $kelas->id,
        ]);

        $sesi = SesiKelas::create([
            'kelas_id' => $kelas->id,
            'pertemuan_ke' => 1,
            'tanggal' => now()->toDateString(),
            'status' => 'selesai',
        ]);

        Kehadiran::create([
            'sesi_kelas_id' => $sesi->id,
            'balita_id' => $balita->id,
            'status' => 'hadir',
        ]);

        $response = $this->actingAs($kader)
            ->delete(route('kader.balita.destroy', $balita));

        $response->assertRedirect();

        $this->assertDatabaseHas('balita', [
            'id' => $balita->id,
            'aktif' => false,
            'kelas_id' => null,
        ]);

        $this->assertDatabaseHas('kehadiran', [
            'balita_id' => $balita->id,
            'status' => 'hadir',
        ]);
    }

    public function test_balita_dengan_riwayat_pengukuran_dinonaktifkan(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $ibu = $this->buatIbu($posyandu);

        $balita = Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Anak Memiliki Pengukuran',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2025-01-01',
        ]);

        Pengukuran::create([
            'balita_id' => $balita->id,
            'tanggal' => now()->toDateString(),
            'umur_bulan' => 12,
            'berat_badan' => 9.5,
            'tinggi_badan' => 75,
            'status_risiko' => 'normal',
        ]);

        $response = $this->actingAs($kader)
            ->delete(route('kader.balita.destroy', $balita));

        $response->assertRedirect();

        $this->assertDatabaseHas('balita', [
            'id' => $balita->id,
            'aktif' => false,
        ]);

        $this->assertDatabaseHas('pengukuran', [
            'balita_id' => $balita->id,
            'berat_badan' => 9.5,
        ]);
    }
}
