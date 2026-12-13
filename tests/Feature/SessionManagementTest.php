<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kehadiran;
use App\Models\Kelas;
use App\Models\LaporanKelas;
use App\Models\NilaiTes;
use App\Models\Pengukuran;
use App\Models\Pengumuman;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionManagementTest extends TestCase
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

    private function buatPosyandu(): Posyandu
    {
        return Posyandu::create([
            'nama' => 'Posyandu Melati',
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
        User $kader
    ): Kelas {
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

    private function buatSesi(
        Kelas $kelas,
        array $data = []
    ): SesiKelas {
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

    private function buatIbuWali(Posyandu $posyandu): IbuWali
    {
        return IbuWali::create([
            'nik' => '3302010101010001',
            'nama' => 'Ibu Pengujian',
            'hubungan' => 'Ibu kandung',
            'posyandu_id' => $posyandu->id,
            'aktif' => true,
        ]);
    }

    private function buatBalita(IbuWali $ibu): Balita
    {
        return Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Balita Pengujian',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subMonths(6)->toDateString(),
            'aktif' => true,
        ]);
    }

    private function buatDataRiwayat(
        string $jenis,
        SesiKelas $sesi,
        User $kader,
        Posyandu $posyandu
    ): void {
        $ibu = $this->buatIbuWali($posyandu);
        $balita = $this->buatBalita($ibu);

        if ($jenis === 'kehadiran') {
            Kehadiran::create([
                'sesi_kelas_id' => $sesi->id,
                'balita_id' => $balita->id,
                'status' => 'hadir',
            ]);
        }

        if ($jenis === 'nilai_tes') {
            NilaiTes::create([
                'sesi_kelas_id' => $sesi->id,
                'ibu_wali_id' => $ibu->id,
                'pretest' => 60,
                'posttest' => 80,
            ]);
        }

        if ($jenis === 'pengukuran') {
            Pengukuran::create([
                'balita_id' => $balita->id,
                'sesi_kelas_id' => $sesi->id,
                'tanggal' => now()->toDateString(),
                'umur_bulan' => 6,
                'berat_badan' => 7.50,
                'tinggi_badan' => 65.00,
                'status_risiko' => 'normal',
            ]);
        }

        if ($jenis === 'laporan') {
            LaporanKelas::create([
                'sesi_kelas_id' => $sesi->id,
                'kader_id' => $kader->id,
                'jumlah_hadir' => 1,
                'jumlah_tidak_hadir' => 0,
                'jumlah_diukur' => 1,
                'jumlah_berisiko' => 0,
                'status' => 'draf',
            ]);
        }
    }

    public function test_admin_dapat_membuka_form_edit_sesi_terjadwal(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.sesi.edit', $sesi));

        $response->assertOk();
        $response->assertViewIs('admin.kelas.sesi-edit');
    }

    public function test_admin_dapat_menambahkan_sesi_baru_ke_kelas(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);

        $sesiPertama = $this->buatSesi($kelas);

        $response = $this->actingAs($this->admin())
            ->post(route('admin.kelas.sesi.store', $kelas), [
                'topik' => 'Pemberian makanan bergizi',
                'tanggal' => now()->addDays(5)->toDateString(),
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
            ]);

        $response->assertRedirect(route('admin.kelas.edit', $kelas));

        $this->assertDatabaseHas('sesi_kelas', [
            'kelas_id' => $kelas->id,
            'pertemuan_ke' => 2,
            'topik' => 'Pemberian makanan bergizi',
            'status' => 'terjadwal',
        ]);

        $this->assertDatabaseCount('sesi_kelas', 2);
        $this->assertGreaterThan(0, Pengumuman::count());
    }

    public function test_admin_tidak_dapat_menambahkan_sesi_dengan_tanggal_lampau(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);

        $response = $this->actingAs($this->admin())
            ->post(route('admin.kelas.sesi.store', $kelas), [
                'topik' => 'Materi pengujian',
                'tanggal' => now()->subDay()->toDateString(),
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
            ]);

        $response->assertSessionHasErrors('tanggal');
        $this->assertDatabaseCount('sesi_kelas', 0);
    }

    public function test_admin_dapat_mengubah_sesi_yang_masih_terjadwal(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $tanggalBaru = now()->addDays(7)->toDateString();

        $response = $this->actingAs($this->admin())
            ->put(route('admin.sesi.update', $sesi), [
                'topik' => 'Perubahan materi kelas',
                'tanggal' => $tanggalBaru,
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
            ]);

        $response->assertRedirect(route('admin.kelas.edit', $kelas));

        $this->assertDatabaseHas('sesi_kelas', [
            'id' => $sesi->id,
            'topik' => 'Perubahan materi kelas',
            'tanggal' => $tanggalBaru . ' 00:00:00',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ]);

        $this->assertGreaterThan(0, Pengumuman::count());
    }

    public function test_admin_tidak_dapat_mengedit_sesi_yang_sudah_berlangsung(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas, [
            'status' => 'berlangsung',
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.sesi.edit', $sesi));

        $response->assertForbidden();
    }

    public function test_admin_tidak_dapat_memperbarui_sesi_yang_sudah_berlangsung(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas, [
            'status' => 'berlangsung',
        ]);

        $response = $this->actingAs($this->admin())
            ->put(route('admin.sesi.update', $sesi), [
                'topik' => 'Materi yang diubah',
                'tanggal' => now()->addDays(5)->toDateString(),
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('sesi_kelas', [
            'id' => $sesi->id,
            'topik' => 'Pengenalan kesehatan balita',
            'status' => 'berlangsung',
        ]);
    }

    public function test_admin_dapat_menghapus_sesi_terjadwal_tanpa_riwayat(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.sesi.destroy', $sesi));

        $response->assertRedirect(route('admin.kelas.edit', $kelas));

        $this->assertDatabaseMissing('sesi_kelas', [
            'id' => $sesi->id,
        ]);
    }

    public function test_admin_tidak_dapat_menghapus_sesi_yang_memiliki_riwayat_kehadiran(): void
    {
        $this->ujiPenghapusanSesiDenganRiwayat('kehadiran');
    }

    public function test_admin_tidak_dapat_menghapus_sesi_yang_memiliki_riwayat_nilai_tes(): void
    {
        $this->ujiPenghapusanSesiDenganRiwayat('nilai_tes');
    }

    public function test_admin_tidak_dapat_menghapus_sesi_yang_memiliki_riwayat_pengukuran(): void
    {
        $this->ujiPenghapusanSesiDenganRiwayat('pengukuran');
    }

    public function test_admin_tidak_dapat_menghapus_sesi_yang_memiliki_laporan(): void
    {
        $this->ujiPenghapusanSesiDenganRiwayat('laporan');
    }

    private function ujiPenghapusanSesiDenganRiwayat(string $jenis): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $this->buatDataRiwayat($jenis, $sesi, $kader, $posyandu);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.sesi.destroy', $sesi));

        $response->assertRedirect(route('admin.kelas.edit', $kelas));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('sesi_kelas', [
            'id' => $sesi->id,
        ]);
    }

    public function test_kader_dapat_melihat_detail_sesi_miliknya(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $response = $this->actingAs($kader)
            ->get(route('kader.sesi.show', $sesi));

        $response->assertOk();
        $response->assertViewIs('kader.sesi.show');
    }

    public function test_kader_tidak_dapat_melihat_sesi_milik_kader_lain(): void
    {
        $posyandu = $this->buatPosyandu();

        $kaderPertama = $this->buatKader($posyandu);
        $kaderKedua = $this->buatKader($posyandu);

        $kelasKedua = $this->buatKelas($posyandu, $kaderKedua);
        $sesi = $this->buatSesi($kelasKedua);

        $response = $this->actingAs($kaderPertama)
            ->get(route('kader.sesi.show', $sesi));

        $response->assertForbidden();
    }

    public function test_kader_dapat_memulai_sesi_pada_tanggal_pelaksanaan(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);

        $sesi = $this->buatSesi($kelas, [
            'tanggal' => now()->toDateString(),
        ]);

        $response = $this->actingAs($kader)
            ->post(route('kader.sesi.mulai', $sesi));

        $response->assertRedirect();

        $this->assertDatabaseHas('sesi_kelas', [
            'id' => $sesi->id,
            'status' => 'berlangsung',
        ]);
    }

    public function test_kader_tidak_dapat_memulai_sesi_sebelum_tanggal_pelaksanaan(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);

        $sesi = $this->buatSesi($kelas, [
            'tanggal' => now()->addDays(2)->toDateString(),
        ]);

        $response = $this->actingAs($kader)
            ->post(route('kader.sesi.mulai', $sesi));

        $response->assertSessionHas('error');

        $this->assertDatabaseHas('sesi_kelas', [
            'id' => $sesi->id,
            'status' => 'terjadwal',
        ]);
    }

    public function test_kader_tidak_dapat_memulai_sesi_jika_sesi_lain_sedang_berlangsung(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);

        $sesiBerlangsung = $this->buatSesi($kelas, [
            'pertemuan_ke' => 1,
            'tanggal' => now()->toDateString(),
            'status' => 'berlangsung',
        ]);

        $sesiBaru = $this->buatSesi($kelas, [
            'pertemuan_ke' => 2,
            'tanggal' => now()->toDateString(),
            'status' => 'terjadwal',
        ]);

        $response = $this->actingAs($kader)
            ->post(route('kader.sesi.mulai', $sesiBaru));

        $response->assertSessionHas('error');

        $this->assertDatabaseHas('sesi_kelas', [
            'id' => $sesiBerlangsung->id,
            'status' => 'berlangsung',
        ]);

        $this->assertDatabaseHas('sesi_kelas', [
            'id' => $sesiBaru->id,
            'status' => 'terjadwal',
        ]);
    }

    public function test_kader_tidak_dapat_memulai_sesi_milik_kader_lain(): void
    {
        $posyandu = $this->buatPosyandu();

        $kaderPertama = $this->buatKader($posyandu);
        $kaderKedua = $this->buatKader($posyandu);

        $kelasKedua = $this->buatKelas($posyandu, $kaderKedua);
        $sesi = $this->buatSesi($kelasKedua, [
            'tanggal' => now()->toDateString(),
        ]);

        $response = $this->actingAs($kaderPertama)
            ->post(route('kader.sesi.mulai', $sesi));

        $response->assertForbidden();

        $this->assertDatabaseHas('sesi_kelas', [
            'id' => $sesi->id,
            'status' => 'terjadwal',
        ]);
    }

    public function test_kader_tidak_dapat_mengakhiri_sesi_tanpa_kehadiran(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);

        $sesi = $this->buatSesi($kelas, [
            'tanggal' => now()->toDateString(),
            'status' => 'berlangsung',
        ]);

        $response = $this->actingAs($kader)
            ->post(route('kader.sesi.akhiri', $sesi));

        $response->assertSessionHas('error');

        $this->assertDatabaseHas('sesi_kelas', [
            'id' => $sesi->id,
            'status' => 'berlangsung',
        ]);
    }

    public function test_kader_dapat_mengakhiri_sesi_setelah_kehadiran_dicatat(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);

        $sesi = $this->buatSesi($kelas, [
            'tanggal' => now()->toDateString(),
            'status' => 'berlangsung',
        ]);

        $ibu = $this->buatIbuWali($posyandu);
        $balita = $this->buatBalita($ibu);

        Kehadiran::create([
            'sesi_kelas_id' => $sesi->id,
            'balita_id' => $balita->id,
            'status' => 'hadir',
        ]);

        $response = $this->actingAs($kader)
            ->post(route('kader.sesi.akhiri', $sesi));

        $response->assertRedirect();

        $this->assertDatabaseHas('sesi_kelas', [
            'id' => $sesi->id,
            'status' => 'selesai',
        ]);

        $this->assertNotNull($sesi->fresh()->selesai_at);
    }

    public function test_kader_tidak_dapat_mengakhiri_sesi_milik_kader_lain(): void
    {
        $posyandu = $this->buatPosyandu();

        $kaderPertama = $this->buatKader($posyandu);
        $kaderKedua = $this->buatKader($posyandu);

        $kelasKedua = $this->buatKelas($posyandu, $kaderKedua);
        $sesi = $this->buatSesi($kelasKedua, [
            'tanggal' => now()->toDateString(),
            'status' => 'berlangsung',
        ]);

        $response = $this->actingAs($kaderPertama)
            ->post(route('kader.sesi.akhiri', $sesi));

        $response->assertForbidden();

        $this->assertDatabaseHas('sesi_kelas', [
            'id' => $sesi->id,
            'status' => 'berlangsung',
        ]);
    }
}
