<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kelas;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IbuScheduleTest extends TestCase
{
    use RefreshDatabase;

    private int $nomorNik = 1;

    private function buatPosyandu(): Posyandu
    {
        return Posyandu::create([
            'nama' => 'Posyandu Melati',
            'desa' => 'Sumbang',
        ]);
    }

    private function buatIbu(Posyandu $posyandu, string $nama): IbuWali
    {
        $nik = '330201010101' . str_pad(
            (string) $this->nomorNik++,
            4,
            '0',
            STR_PAD_LEFT
        );

        return IbuWali::create([
            'nik' => $nik,
            'nama' => $nama,
            'hubungan' => 'Ibu kandung',
            'posyandu_id' => $posyandu->id,
            'aktif' => true,
        ]);
    }

    private function buatAkun(IbuWali $ibu): User
    {
        return User::factory()->create([
            'name' => $ibu->nama,
            'role' => 'ibu',
            'status' => 'aktif',
            'ibu_wali_id' => $ibu->id,
            'must_change_password' => false,
        ]);
    }

    private function buatKelas(Posyandu $posyandu): Kelas
    {
        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
            'must_change_password' => false,
        ]);

        return Kelas::create([
            'nama' => 'Kelas Balita Melati',
            'kelompok_usia' => '0-12',
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
            'lokasi' => 'Balai Desa Sumbang',
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);
    }

    private function buatBalita(IbuWali $ibu, Kelas $kelas): Balita
    {
        return Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Anak Pengujian',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subMonths(8)->toDateString(),
            'kelas_id' => $kelas->id,
            'aktif' => true,
        ]);
    }

    private function buatSesi(Kelas $kelas, array $data = []): SesiKelas
    {
        return SesiKelas::create(array_merge([
            'kelas_id' => $kelas->id,
            'pertemuan_ke' => 1,
            'topik' => 'Pengenalan kesehatan balita',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => 'terjadwal',
        ], $data));
    }

    public function test_ibu_dapat_melihat_jadwal_kelas_anaknya(): void
    {
        $posyandu = $this->buatPosyandu();
        $ibu = $this->buatIbu($posyandu, 'Ibu Pengujian');
        $akun = $this->buatAkun($ibu);
        $kelas = $this->buatKelas($posyandu);

        $this->buatBalita($ibu, $kelas);

        $this->buatSesi($kelas, [
            'topik' => 'Edukasi Gizi Balita',
        ]);

        $response = $this->actingAs($akun)
            ->get(route('ibu.jadwal'));

        $response->assertOk()
            ->assertViewIs('ibu.jadwal')
            ->assertSee('Edukasi Gizi Balita')
            ->assertSee('Jadwal Mendatang');
    }

    public function test_ibu_tidak_dapat_melihat_jadwal_kelas_ibu_lain(): void
    {
        $posyandu = $this->buatPosyandu();

        $ibuPertama = $this->buatIbu($posyandu, 'Ibu Pemilik Akun');
        $ibuKedua = $this->buatIbu($posyandu, 'Ibu Orang Lain');

        $akun = $this->buatAkun($ibuPertama);

        $kelasPertama = $this->buatKelas($posyandu);
        $kelasKedua = $this->buatKelas($posyandu);

        $this->buatBalita($ibuPertama, $kelasPertama);
        $this->buatBalita($ibuKedua, $kelasKedua);

        $this->buatSesi($kelasPertama, [
            'topik' => 'Jadwal Milik Sendiri',
        ]);

        $this->buatSesi($kelasKedua, [
            'topik' => 'Jadwal Milik Ibu Lain',
        ]);

        $response = $this->actingAs($akun)
            ->get(route('ibu.jadwal'));

        $response->assertOk()
            ->assertSee('Jadwal Milik Sendiri')
            ->assertDontSee('Jadwal Milik Ibu Lain');
    }

    public function test_jadwal_yang_dibatalkan_tidak_ditampilkan(): void
    {
        $posyandu = $this->buatPosyandu();
        $ibu = $this->buatIbu($posyandu, 'Ibu Pengujian');
        $akun = $this->buatAkun($ibu);
        $kelas = $this->buatKelas($posyandu);

        $this->buatBalita($ibu, $kelas);

        $this->buatSesi($kelas, [
            'topik' => 'Jadwal Aktif',
            'status' => 'terjadwal',
        ]);

        $this->buatSesi($kelas, [
            'topik' => 'Jadwal Dibatalkan',
            'pertemuan_ke' => 2,
            'status' => 'dibatalkan',
        ]);

        $response = $this->actingAs($akun)
            ->get(route('ibu.jadwal'));

        $response->assertOk()
            ->assertSee('Jadwal Aktif')
            ->assertDontSee('Jadwal Dibatalkan');
    }
}