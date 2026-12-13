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

class AdminAssessmentMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private int $nomorNik = 1;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
    }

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

    private function buatKelas(
        Posyandu $posyandu,
        User $kader,
        string $nama
    ): Kelas {
        return Kelas::create([
            'nama' => $nama,
            'kelompok_usia' => '0-12',
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
            'lokasi' => 'Balai Posyandu',
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);
    }

    private function buatIbu(
        Posyandu $posyandu,
        string $nama
    ): IbuWali {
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

    private function buatNilai(
        Kelas $kelas,
        IbuWali $ibu,
        string $tanggal,
        int $pertemuan,
        float $pretest,
        float $posttest
    ): NilaiTes {
        $sesi = SesiKelas::create([
            'kelas_id' => $kelas->id,
            'pertemuan_ke' => $pertemuan,
            'topik' => 'Pendidikan kesehatan balita',
            'tanggal' => $tanggal,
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

    public function test_admin_dapat_melihat_ringkasan_monitoring_nilai(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Melati'
        );

        $ibuPertama = $this->buatIbu($posyandu, 'Ibu Pertama');
        $ibuKedua = $this->buatIbu($posyandu, 'Ibu Kedua');

        $tanggal = now()->toDateString();

        $this->buatNilai(
            $kelas,
            $ibuPertama,
            $tanggal,
            1,
            60,
            80
        );

        $this->buatNilai(
            $kelas,
            $ibuKedua,
            $tanggal,
            2,
            80,
            90
        );

        $response = $this->actingAs($this->admin())
            ->get(route('admin.nilai.index'));

        $response->assertOk()
            ->assertViewIs('admin.nilai.index')
            ->assertSee('Monitoring Pre-test')
            ->assertSee('Kelas Melati')
            ->assertSee('Posyandu Melati')
            ->assertSee('2')
            ->assertSee('70,0')
            ->assertSee('85,0')
            ->assertSee('+15,0');
    }

    public function test_filter_posyandu_kelas_dan_bulan_bekerja(): void
    {
        $posyanduA = $this->buatPosyandu('Posyandu Melati');
        $kaderA = $this->buatKader($posyanduA);
        $kelasA = $this->buatKelas(
            $posyanduA,
            $kaderA,
            'Kelas Melati'
        );

        $ibuA = $this->buatIbu($posyanduA, 'Ibu Melati');

        $posyanduB = $this->buatPosyandu('Posyandu Mawar');
        $kaderB = $this->buatKader($posyanduB);
        $kelasB = $this->buatKelas(
            $posyanduB,
            $kaderB,
            'Kelas Mawar'
        );

        $ibuB = $this->buatIbu($posyanduB, 'Ibu Mawar');

        $bulanDipilih = now()->startOfMonth()->toDateString();
        $bulanLain = now()->subMonths(2)->startOfMonth()->toDateString();

        $this->buatNilai(
            $kelasA,
            $ibuA,
            $bulanDipilih,
            1,
            60,
            80
        );

        $this->buatNilai(
            $kelasB,
            $ibuB,
            $bulanDipilih,
            1,
            50,
            70
        );

        $ibuBulanLama = $this->buatIbu(
            $posyanduB,
            'Ibu Mawar Bulan Lama'
        );

        $this->buatNilai(
            $kelasB,
            $ibuBulanLama,
            $bulanLain,
            2,
            40,
            60
        );

        $response = $this->actingAs($this->admin())
            ->get(route('admin.nilai.index', [
                'posyandu_id' => $posyanduA->id,
                'kelas_id' => $kelasA->id,
                'bulan' => now()->format('Y-m'),
            ]));

        $response->assertOk()
            ->assertSee('Kelas Melati')
            ->assertDontSee('Kelas Mawar');

        $responseBulan = $this->get(route('admin.nilai.index', [
            'bulan' => \Illuminate\Support\Carbon::parse($bulanLain)->format('Y-m'),
        ]));

        $responseBulan->assertOk()
            ->assertSee('Ibu dinilai')
            ->assertSee('40,0')
            ->assertSee('60,0')
            ->assertSee('+20,0');
    }

    public function test_rincian_hanya_menampilkan_peserta_kelas_terpilih(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $kelasA = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Melati'
        );

        $kelasB = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Mawar'
        );

        $ibuA = $this->buatIbu($posyandu, 'Ibu Peserta Melati');
        $ibuB = $this->buatIbu($posyandu, 'Ibu Peserta Mawar');

        $tanggal = now()->toDateString();

        $this->buatNilai(
            $kelasA,
            $ibuA,
            $tanggal,
            1,
            60,
            85
        );

        $this->buatNilai(
            $kelasB,
            $ibuB,
            $tanggal,
            1,
            50,
            70
        );

        $response = $this->actingAs($this->admin())
            ->get(route('admin.nilai.index', [
                'kelas_id' => $kelasA->id,
            ]));

        $response->assertOk()
            ->assertSee('Rincian Nilai Peserta')
            ->assertSee('Ibu Peserta Melati')
            ->assertDontSee('Ibu Peserta Mawar');
    }

    public function test_kader_dan_ibu_tidak_dapat_membuka_monitoring_admin(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');

        $kader = $this->buatKader($posyandu);

        $ibu = User::factory()->create([
            'role' => 'ibu',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);

        $this->actingAs($kader)
            ->get(route('admin.nilai.index'))
            ->assertForbidden();

        $this->actingAs($ibu)
            ->get(route('admin.nilai.index'))
            ->assertForbidden();
    }

    public function test_filter_bulan_menolak_format_yang_tidak_valid(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.nilai.index', [
                'bulan' => 'bulan-tidak-valid',
            ]));

        $response->assertSessionHasErrors('bulan');
    }
}