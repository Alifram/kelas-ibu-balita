<?php

namespace Tests\Feature;

use App\Models\IbuWali;
use App\Models\Kelas;
use App\Models\NilaiTes;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IbuAssessmentTest extends TestCase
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

    private function buatIbuWali(Posyandu $posyandu, string $nama): IbuWali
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

    private function buatAkunIbu(IbuWali $ibu): User
    {
        return User::factory()->create([
            'name' => $ibu->nama,
            'role' => 'ibu',
            'status' => 'aktif',
            'ibu_wali_id' => $ibu->id,
            'must_change_password' => false,
        ]);
    }

    private function buatNilai(
        Posyandu $posyandu,
        IbuWali $ibu,
        string $namaKelas,
        int $pertemuan,
        int $pretest,
        int $posttest
    ): NilaiTes {
        $kader = User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
            'must_change_password' => false,
        ]);

        $kelas = Kelas::create([
            'nama' => $namaKelas,
            'kelompok_usia' => '0-12',
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);

        $sesi = SesiKelas::create([
            'kelas_id' => $kelas->id,
            'pertemuan_ke' => $pertemuan,
            'topik' => 'Pendidikan kesehatan balita',
            'tanggal' => now()->subDays($pertemuan)->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => 'selesai',
        ]);

        return NilaiTes::create([
            'sesi_kelas_id' => $sesi->id,
            'ibu_wali_id' => $ibu->id,
            'pretest' => $pretest,
            'posttest' => $posttest,
        ]);
    }

    public function test_ibu_dapat_melihat_riwayat_nilai_miliknya(): void
    {
        $posyandu = $this->buatPosyandu();
        $ibu = $this->buatIbuWali($posyandu, 'Ibu Pengujian');
        $akun = $this->buatAkunIbu($ibu);

        $this->buatNilai(
            $posyandu,
            $ibu,
            'Kelas Melati',
            1,
            60,
            85
        );

        $response = $this->actingAs($akun)
            ->get(route('ibu.nilai'));

        $response->assertOk()
            ->assertSee('Nilai Terakhir')
            ->assertSee('Kelas Melati')
            ->assertSee('60.00')
            ->assertSee('85.00')
            ->assertSee('Riwayat Nilai');
    }

    public function test_ibu_tidak_dapat_melihat_nilai_milik_ibu_lain(): void
    {
        $posyandu = $this->buatPosyandu();

        $ibuPertama = $this->buatIbuWali(
            $posyandu,
            'Ibu Pemilik Akun'
        );

        $ibuKedua = $this->buatIbuWali(
            $posyandu,
            'Ibu Orang Lain'
        );

        $akun = $this->buatAkunIbu($ibuPertama);

        $this->buatNilai(
            $posyandu,
            $ibuPertama,
            'Kelas Pemilik',
            1,
            60,
            85
        );

        $this->buatNilai(
            $posyandu,
            $ibuKedua,
            'Kelas Orang Lain',
            2,
            40,
            50
        );

        $response = $this->actingAs($akun)
            ->get(route('ibu.nilai'));

        $response->assertOk()
            ->assertSee('Kelas Pemilik')
            ->assertDontSee('Kelas Orang Lain')
            ->assertDontSee('Ibu Orang Lain');
    }

    public function test_akun_ibu_tanpa_relasi_ibu_wali_tetap_dapat_membuka_halaman(): void
    {
        $akun = User::factory()->create([
            'role' => 'ibu',
            'status' => 'aktif',
            'ibu_wali_id' => null,
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($akun)
            ->get(route('ibu.nilai'));

        $response->assertOk()
            ->assertSee('Hasil evaluasi belum tersedia');
    }
}