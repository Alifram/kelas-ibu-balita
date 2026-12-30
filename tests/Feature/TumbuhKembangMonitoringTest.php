<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kelas;
use App\Models\Pengukuran;
use App\Models\Posyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TumbuhKembangMonitoringTest extends TestCase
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

    private function buatBalita(
        IbuWali $ibu,
        Kelas $kelas,
        string $nama
    ): Balita {
        return Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => $nama,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subMonths(8)->toDateString(),
            'kelas_id' => $kelas->id,
            'aktif' => true,
        ]);
    }

    private function buatPengukuran(
        Balita $balita,
        string $tanggal,
        string $status,
        float $berat = 8.0,
        float $tinggi = 70.0
    ): Pengukuran {
        return Pengukuran::create([
            'balita_id' => $balita->id,
            'sesi_kelas_id' => null,
            'tanggal' => $tanggal,
            'umur_bulan' => 8,
            'berat_badan' => $berat,
            'tinggi_badan' => $tinggi,
            'lingkar_kepala' => 43.0,
            'status_risiko' => $status,
        ]);
    }

    public function test_admin_dapat_melihat_daftar_monitoring_tumbuh_kembang(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader, 'Kelas Melati');
        $ibu = $this->buatIbu($posyandu, 'Ibu Melati');

        $balita = $this->buatBalita(
            $ibu,
            $kelas,
            'Anak Melati'
        );

        $this->buatPengukuran(
            $balita,
            now()->toDateString(),
            'normal'
        );

        $response = $this->actingAs($this->admin())
            ->get(route('admin.tumbuh-kembang.index'));

        $response->assertOk()
            ->assertViewIs('admin.tumbuh-kembang.index')
            ->assertSee('Data Pemantauan Balita')
            ->assertSee('Anak Melati')
            ->assertSee('Ibu Melati')
            ->assertSee('Posyandu Melati')
            ->assertSee('Normal');
    }

    public function test_filter_posyandu_hanya_menampilkan_balita_posyandu_terpilih(): void
    {
        $posyanduA = $this->buatPosyandu('Posyandu Melati');
        $kaderA = $this->buatKader($posyanduA);
        $kelasA = $this->buatKelas($posyanduA, $kaderA, 'Kelas Melati');
        $ibuA = $this->buatIbu($posyanduA, 'Ibu Melati');

        $balitaA = $this->buatBalita(
            $ibuA,
            $kelasA,
            'Anak Melati'
        );

        $posyanduB = $this->buatPosyandu('Posyandu Mawar');
        $kaderB = $this->buatKader($posyanduB);
        $kelasB = $this->buatKelas($posyanduB, $kaderB, 'Kelas Mawar');
        $ibuB = $this->buatIbu($posyanduB, 'Ibu Mawar');

        $balitaB = $this->buatBalita(
            $ibuB,
            $kelasB,
            'Anak Mawar'
        );

        $this->buatPengukuran(
            $balitaA,
            now()->toDateString(),
            'normal'
        );

        $this->buatPengukuran(
            $balitaB,
            now()->toDateString(),
            'berisiko'
        );

        $response = $this->actingAs($this->admin())
            ->get(route('admin.tumbuh-kembang.index', [
                'posyandu_id' => $posyanduA->id,
            ]));

        $response->assertOk()
            ->assertSee('Anak Melati')
            ->assertDontSee('Anak Mawar');
    }

    public function test_filter_status_berisiko_hanya_menampilkan_balita_berisiko(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader, 'Kelas Melati');

        $ibuNormal = $this->buatIbu($posyandu, 'Ibu Normal');
        $balitaNormal = $this->buatBalita(
            $ibuNormal,
            $kelas,
            'Anak Normal'
        );

        $ibuRisiko = $this->buatIbu($posyandu, 'Ibu Risiko');
        $balitaRisiko = $this->buatBalita(
            $ibuRisiko,
            $kelas,
            'Anak Berisiko'
        );

        $this->buatPengukuran(
            $balitaNormal,
            now()->toDateString(),
            'normal'
        );

        $this->buatPengukuran(
            $balitaRisiko,
            now()->toDateString(),
            'berisiko'
        );

        $response = $this->actingAs($this->admin())
            ->get(route('admin.tumbuh-kembang.index', [
                'status' => 'berisiko',
            ]));

        $response->assertOk()
            ->assertSee('Anak Berisiko')
            ->assertDontSee('Anak Normal');
    }

    public function test_status_monitoring_menggunakan_pengukuran_terakhir(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader, 'Kelas Melati');
        $ibu = $this->buatIbu($posyandu, 'Ibu Melati');

        $balita = $this->buatBalita(
            $ibu,
            $kelas,
            'Anak Melati'
        );

        $this->buatPengukuran(
            $balita,
            now()->subMonth()->toDateString(),
            'berisiko'
        );

        $this->buatPengukuran(
            $balita,
            now()->toDateString(),
            'normal'
        );

        $response = $this->actingAs($this->admin())
            ->get(route('admin.tumbuh-kembang.index', [
                'status' => 'normal',
            ]));

        $response->assertOk()
            ->assertSee('Anak Melati');

        $responseBerisiko = $this->get(
            route('admin.tumbuh-kembang.index', [
                'status' => 'berisiko',
            ])
        );

        $responseBerisiko->assertOk()
            ->assertDontSee('Anak Melati');
    }

    public function test_balita_tanpa_pengukuran_masuk_kategori_belum_dinilai(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader, 'Kelas Melati');
        $ibu = $this->buatIbu($posyandu, 'Ibu Melati');

        $this->buatBalita(
            $ibu,
            $kelas,
            'Anak Belum Diukur'
        );

        $response = $this->actingAs($this->admin())
            ->get(route('admin.tumbuh-kembang.index', [
                'status' => 'belum_dinilai',
            ]));

        $response->assertOk()
            ->assertSee('Anak Belum Diukur')
            ->assertSee('Belum Dinilai');
    }

    public function test_admin_dapat_melihat_riwayat_pengukuran_balita(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader, 'Kelas Melati');
        $ibu = $this->buatIbu($posyandu, 'Ibu Melati');

        $balita = $this->buatBalita(
            $ibu,
            $kelas,
            'Anak Melati'
        );

        $this->buatPengukuran(
            $balita,
            now()->toDateString(),
            'normal',
            8.5,
            72.0
        );

        $response = $this->actingAs($this->admin())
            ->get(route('admin.tumbuh-kembang.riwayat', $balita));

        $response->assertOk()
            ->assertViewIs('admin.tumbuh-kembang.riwayat')
            ->assertSee('Anak Melati')
            ->assertSee('Ibu Melati')
            ->assertSee('8.50')
            ->assertSee('72.00')
            ->assertSee('Normal');
    }

    public function test_pencarian_berdasarkan_nama_balita(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader, 'Kelas Melati');

        $ibu = $this->buatIbu($posyandu, 'Ibu Melati');

        $this->buatBalita($ibu, $kelas, 'Anak Melati');
        $this->buatBalita($ibu, $kelas, 'Anak Mawar');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.tumbuh-kembang.index', [
                'cari' => 'Anak Melati',
            ]));

        $response->assertOk()
            ->assertSee('Anak Melati')
            ->assertDontSee('Anak Mawar');
    }

    public function test_pencarian_berdasarkan_nama_ibu_wali(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader, 'Kelas Melati');

        $ibuMelati = $this->buatIbu($posyandu, 'Ibu Melati');
        $ibuMawar = $this->buatIbu($posyandu, 'Ibu Mawar');

        $this->buatBalita($ibuMelati, $kelas, 'Anak Melati');
        $this->buatBalita($ibuMawar, $kelas, 'Anak Mawar');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.tumbuh-kembang.index', [
                'cari' => 'Ibu Melati',
            ]));

        $response->assertOk()
            ->assertSee('Anak Melati')
            ->assertDontSee('Anak Mawar');
    }

    public function test_balita_tidak_aktif_tidak_muncul_di_monitoring(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader, 'Kelas Melati');
        $ibu = $this->buatIbu($posyandu, 'Ibu Melati');

        $balitaAktif = $this->buatBalita(
            $ibu,
            $kelas,
            'Anak Aktif'
        );

        $balitaTidakAktif = $this->buatBalita(
            $ibu,
            $kelas,
            'Anak Tidak Aktif'
        );

        $balitaTidakAktif->update([
            'aktif' => false,
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.tumbuh-kembang.index'));

        $response->assertOk()
            ->assertSee('Anak Aktif')
            ->assertDontSee('Anak Tidak Aktif');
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
            ->get(route('admin.tumbuh-kembang.index'))
            ->assertForbidden();

        $this->actingAs($ibu)
            ->get(route('admin.tumbuh-kembang.index'))
            ->assertForbidden();
    }

    public function test_filter_status_menolak_nilai_yang_tidak_valid(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.tumbuh-kembang.index', [
                'status' => 'status-tidak-valid',
            ]));

        $response->assertSessionHasErrors('status');
    }
}
