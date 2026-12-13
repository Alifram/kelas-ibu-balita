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

class MeasurementManagementTest extends TestCase
{
    use RefreshDatabase;

    private int $nomorNik = 1;

    private function buatPosyandu(string $nama = 'Posyandu Melati'): Posyandu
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
        string $nama = 'Kelas Balita Melati'
    ): Kelas {
        return Kelas::create([
            'nama' => $nama,
            'kelompok_usia' => '0-12',
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);
    }

    private function buatSesi(
        Kelas $kelas,
        string $status = 'berlangsung',
        int $pertemuan = 1
    ): SesiKelas {
        return SesiKelas::create([
            'kelas_id' => $kelas->id,
            'pertemuan_ke' => $pertemuan,
            'topik' => 'Pemeriksaan tumbuh kembang balita',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => $status,
        ]);
    }

    private function buatBalita(
        Posyandu $posyandu,
        Kelas $kelas,
        string $nama = 'Balita Pengujian'
    ): Balita {
        $nik = '330201010101' . str_pad(
            (string) $this->nomorNik++,
            4,
            '0',
            STR_PAD_LEFT
        );

        $ibu = IbuWali::create([
            'nik' => $nik,
            'nama' => 'Ibu Pengujian',
            'hubungan' => 'Ibu kandung',
            'posyandu_id' => $posyandu->id,
            'aktif' => true,
        ]);

        return Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => $nama,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subMonths(6)->toDateString(),
            'kelas_id' => $kelas->id,
            'aktif' => true,
        ]);
    }

    private function catatKehadiran(
        SesiKelas $sesi,
        Balita $balita,
        string $status = 'hadir'
    ): void {
        Kehadiran::create([
            'sesi_kelas_id' => $sesi->id,
            'balita_id' => $balita->id,
            'status' => $status,
        ]);
    }

    private function dataPengukuran(array $balitaIds): array
    {
        $data = [];

        foreach ($balitaIds as $id) {
            $data[$id] = [
                'berat_badan' => 8.50,
                'tinggi_badan' => 68.00,
                'lingkar_kepala' => 43.00,
                'catatan' => 'Pengukuran pengujian',
            ];
        }

        return ['pengukuran' => $data];
    }

    public function test_kader_hanya_melihat_sesi_miliknya(): void
    {
        $posyandu = $this->buatPosyandu();

        $kaderPertama = $this->buatKader($posyandu);
        $kaderKedua = $this->buatKader($posyandu);

        $kelasPertama = $this->buatKelas(
            $posyandu,
            $kaderPertama,
            'Kelas Melati'
        );

        $kelasKedua = $this->buatKelas(
            $posyandu,
            $kaderKedua,
            'Kelas Mawar'
        );

        $this->buatSesi($kelasPertama);
        $this->buatSesi($kelasKedua);

        $response = $this->actingAs($kaderPertama)
            ->get(route('kader.pengukuran.index'));

        $response->assertOk()
            ->assertSee('Kelas Melati')
            ->assertDontSee('Kelas Mawar');
    }

    public function test_form_pengukuran_hanya_menampilkan_balita_yang_hadir(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $balitaHadir = $this->buatBalita(
            $posyandu,
            $kelas,
            'Anak Hadir'
        );

        $balitaTidakHadir = $this->buatBalita(
            $posyandu,
            $kelas,
            'Anak Tidak Hadir'
        );

        $this->catatKehadiran($sesi, $balitaHadir, 'hadir');
        $this->catatKehadiran($sesi, $balitaTidakHadir, 'sakit');

        $response = $this->actingAs($kader)
            ->get(route('kader.sesi.pengukuran.create', $sesi));

        $response->assertOk()
            ->assertSee('Anak Hadir')
            ->assertDontSee('Anak Tidak Hadir');
    }

    public function test_kader_dapat_menyimpan_pengukuran_balita_yang_hadir(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $balita = $this->buatBalita($posyandu, $kelas);

        $this->catatKehadiran($sesi, $balita);

        $response = $this->actingAs($kader)
            ->post(
                route('kader.sesi.pengukuran.store', $sesi),
                $this->dataPengukuran([$balita->id])
            );

        $response->assertRedirect(
            route('kader.sesi.pengukuran.create', $sesi)
        )->assertSessionHas('success');

        $this->assertDatabaseHas('pengukuran', [
            'balita_id' => $balita->id,
            'sesi_kelas_id' => $sesi->id,
            'berat_badan' => 8.50,
            'tinggi_badan' => 68.00,
            'status_risiko' => Pengukuran::STATUS_BELUM_DINILAI,
        ]);

        $this->assertDatabaseCount('pengukuran', 1);
    }

    public function test_pengukuran_lama_diperbarui_tanpa_membuat_duplikat(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $balita = $this->buatBalita($posyandu, $kelas);

        $this->catatKehadiran($sesi, $balita);

        Pengukuran::create([
            'balita_id' => $balita->id,
            'sesi_kelas_id' => $sesi->id,
            'tanggal' => $sesi->tanggal,
            'umur_bulan' => 6,
            'berat_badan' => 7.00,
            'tinggi_badan' => 65.00,
            'status_risiko' => Pengukuran::STATUS_NORMAL,
        ]);

        $response = $this->actingAs($kader)
            ->post(
                route('kader.sesi.pengukuran.store', $sesi),
                $this->dataPengukuran([$balita->id])
            );

        $response->assertRedirect(
            route('kader.sesi.pengukuran.create', $sesi)
        );

        $this->assertDatabaseHas('pengukuran', [
            'balita_id' => $balita->id,
            'sesi_kelas_id' => $sesi->id,
            'berat_badan' => 8.50,
            'tinggi_badan' => 68.00,
            'status_risiko' => Pengukuran::STATUS_BELUM_DINILAI,
        ]);

        $this->assertDatabaseCount('pengukuran', 1);
    }

    public function test_kader_tidak_dapat_mengukur_balita_yang_tidak_hadir(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $balita = $this->buatBalita($posyandu, $kelas);

        $this->catatKehadiran($sesi, $balita, 'sakit');

        $response = $this->actingAs($kader)
            ->post(
                route('kader.sesi.pengukuran.store', $sesi),
                $this->dataPengukuran([$balita->id])
            );

        $response->assertSessionHasErrors('pengukuran');

        $this->assertDatabaseCount('pengukuran', 0);
    }

    public function test_kader_tidak_dapat_mengakses_sesi_kader_lain(): void
    {
        $posyandu = $this->buatPosyandu();

        $kaderPertama = $this->buatKader($posyandu);
        $kaderKedua = $this->buatKader($posyandu);

        $kelasKedua = $this->buatKelas(
            $posyandu,
            $kaderKedua
        );

        $sesi = $this->buatSesi($kelasKedua);

        $response = $this->actingAs($kaderPertama)
            ->get(route('kader.sesi.pengukuran.create', $sesi));

        $response->assertForbidden();
    }

    public function test_pengukuran_hanya_dapat_disimpan_saat_sesi_berlangsung(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $balita = $this->buatBalita($posyandu, $kelas);

        foreach (['terjadwal', 'selesai', 'dibatalkan'] as $status) {
            $sesi = $this->buatSesi(
                $kelas,
                $status,
                count($this->assertStatusSementara ?? []) + 1
            );

            $this->catatKehadiran($sesi, $balita);

            $response = $this->actingAs($kader)
                ->post(
                    route('kader.sesi.pengukuran.store', $sesi),
                    $this->dataPengukuran([$balita->id])
                );

            $response->assertRedirect()
                ->assertSessionHas('error');
        }

        $this->assertDatabaseCount('pengukuran', 0);
    }

    public function test_validasi_menolak_berat_dan_tinggi_badan_di_luar_batas(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $balita = $this->buatBalita($posyandu, $kelas);
        $this->catatKehadiran($sesi, $balita);

        $data = $this->dataPengukuran([$balita->id]);

        $data['pengukuran'][$balita->id]['berat_badan'] = 0;
        $data['pengukuran'][$balita->id]['tinggi_badan'] = 200;

        $response = $this->actingAs($kader)
            ->post(
                route('kader.sesi.pengukuran.store', $sesi),
                $data
            );

        $response->assertSessionHasErrors([
            'pengukuran.' . $balita->id . '.berat_badan',
            'pengukuran.' . $balita->id . '.tinggi_badan',
        ]);

        $this->assertDatabaseCount('pengukuran', 0);
    }

    public function test_kader_tidak_dapat_mengakses_modul_tanpa_hak_akses(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);

        $kader->forceFill([
            'hak_akses' => ['kehadiran'],
        ])->save();

        $response = $this->actingAs($kader)
            ->get(route('kader.pengukuran.index'));

        $response->assertForbidden();
    }

    public function test_sesi_selesai_hanya_menampilkan_pengukuran_dalam_mode_baca(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas, 'selesai');

        $balita = $this->buatBalita($posyandu, $kelas);
        $this->catatKehadiran($sesi, $balita);

        Pengukuran::create([
            'balita_id' => $balita->id,
            'sesi_kelas_id' => $sesi->id,
            'tanggal' => $sesi->tanggal,
            'umur_bulan' => 6,
            'berat_badan' => 8.50,
            'tinggi_badan' => 68.00,
            'status_risiko' => Pengukuran::STATUS_BELUM_DINILAI,
        ]);

        $response = $this->actingAs($kader)
            ->get(route('kader.sesi.pengukuran.create', $sesi));

        $response->assertOk()
            ->assertSee($balita->nama)
            ->assertDontSee('Simpan Pengukuran');
    }

    public function test_balita_yang_dinonaktifkan_setelah_hadir_tetap_dapat_diukur(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $balita = $this->buatBalita($posyandu, $kelas);

        $this->catatKehadiran($sesi, $balita, 'hadir');

        $balita->update([
            'aktif' => false,
        ]);

        $response = $this->actingAs($kader)
            ->post(
                route('kader.sesi.pengukuran.store', $sesi),
                $this->dataPengukuran([$balita->id])
            );

        $response->assertRedirect(
            route('kader.sesi.pengukuran.create', $sesi)
        )->assertSessionHas('success');

        $this->assertDatabaseHas('pengukuran', [
            'balita_id' => $balita->id,
            'sesi_kelas_id' => $sesi->id,
            'berat_badan' => 8.50,
            'tinggi_badan' => 68.00,
            'status_risiko' => Pengukuran::STATUS_BELUM_DINILAI,
        ]);

        $this->assertDatabaseCount('pengukuran', 1);
    }
}
