<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kehadiran;
use App\Models\Kelas;
use App\Models\LaporanKelas;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportManagementTest extends TestCase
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
        string $nama = 'Kelas Melati'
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

    private function buatSesi(
        Kelas $kelas,
        string $status = 'selesai',
        int $pertemuan = 1
    ): SesiKelas {
        return SesiKelas::create([
            'kelas_id' => $kelas->id,
            'pertemuan_ke' => $pertemuan,
            'topik' => 'Pendidikan kesehatan balita',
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

    public function test_kader_hanya_melihat_sesi_milik_kelasnya(): void
    {
        $posyanduA = $this->buatPosyandu('Posyandu Melati');
        $kaderA = $this->buatKader($posyanduA);
        $kelasA = $this->buatKelas($posyanduA, $kaderA);

        $posyanduB = $this->buatPosyandu('Posyandu Mawar');
        $kaderB = $this->buatKader($posyanduB);
        $kelasB = $this->buatKelas(
            $posyanduB,
            $kaderB,
            'Kelas Mawar'
        );

        $sesiA = $this->buatSesi($kelasA);
        $sesiB = $this->buatSesi($kelasB);

        $response = $this->actingAs($kaderA)
            ->get(route('kader.laporan.index'));

        $response->assertOk()
            ->assertViewIs('kader.laporan.index')
            ->assertViewHas('sesi', function ($sesi) use ($sesiA, $sesiB) {
                return $sesi->getCollection()->contains('id', $sesiA->id)
                    && ! $sesi->getCollection()->contains('id', $sesiB->id);
            });
    }

    public function test_kader_tidak_dapat_membuat_laporan_untuk_sesi_belum_selesai(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas, 'berlangsung');

        $this->actingAs($kader)
            ->get(route('kader.laporan.create', $sesi))
            ->assertForbidden();

        $this->actingAs($kader)
            ->post(route('kader.laporan.store', $sesi), [
                'catatan' => 'Kegiatan pengujian.',
                'kendala' => null,
                'aksi' => 'draf',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('laporan_kelas', [
            'sesi_kelas_id' => $sesi->id,
        ]);
    }

    public function test_kader_tidak_dapat_mengakses_laporan_sesi_milik_kader_lain(): void
    {
        $posyanduA = $this->buatPosyandu('Posyandu Melati');
        $kaderA = $this->buatKader($posyanduA);

        $posyanduB = $this->buatPosyandu('Posyandu Mawar');
        $kaderB = $this->buatKader($posyanduB);

        $kelasB = $this->buatKelas($posyanduB, $kaderB);
        $sesiB = $this->buatSesi($kelasB);

        $this->actingAs($kaderA)
            ->get(route('kader.laporan.create', $sesiB))
            ->assertForbidden();

        $this->actingAs($kaderA)
            ->post(route('kader.laporan.store', $sesiB), [
                'catatan' => 'Percobaan akses laporan milik Kader lain.',
                'kendala' => null,
                'aksi' => 'draf',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('laporan_kelas', [
            'sesi_kelas_id' => $sesiB->id,
        ]);
    }

    public function test_kader_dapat_menyimpan_draf_laporan(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $response = $this->actingAs($kader)
            ->post(route('kader.laporan.store', $sesi), [
                'catatan' => 'Kegiatan berjalan dengan baik.',
                'kendala' => 'Tidak ada kendala berarti.',
                'aksi' => 'draf',
            ]);

        $response->assertRedirect(route('kader.laporan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laporan_kelas', [
            'sesi_kelas_id' => $sesi->id,
            'kader_id' => $kader->id,
            'catatan' => 'Kegiatan berjalan dengan baik.',
            'kendala' => 'Tidak ada kendala berarti.',
            'status' => 'draf',
            'dikirim_at' => null,
        ]);
    }

    public function test_laporan_tidak_dapat_dikirim_tanpa_data_kehadiran(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $response = $this->actingAs($kader)
            ->post(route('kader.laporan.store', $sesi), [
                'catatan' => 'Kegiatan sudah dilaksanakan.',
                'kendala' => null,
                'aksi' => 'kirim',
            ]);

        $response->assertSessionHasErrors('aksi');

        $this->assertDatabaseMissing('laporan_kelas', [
            'sesi_kelas_id' => $sesi->id,
        ]);
    }

    public function test_kader_dapat_mengirim_laporan_dengan_data_kehadiran(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $balitaHadir = $this->buatBalita(
            $posyandu,
            $kelas,
            'Balita Hadir'
        );

        $balitaTidakHadir = $this->buatBalita(
            $posyandu,
            $kelas,
            'Balita Tidak Hadir'
        );

        $this->catatKehadiran($sesi, $balitaHadir, 'hadir');
        $this->catatKehadiran($sesi, $balitaTidakHadir, 'izin');

        $response = $this->actingAs($kader)
            ->post(route('kader.laporan.store', $sesi), [
                'catatan' => 'Kegiatan berjalan lancar.',
                'kendala' => null,
                'aksi' => 'kirim',
            ]);

        $response->assertRedirect(route('kader.laporan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laporan_kelas', [
            'sesi_kelas_id' => $sesi->id,
            'kader_id' => $kader->id,
            'jumlah_hadir' => 1,
            'jumlah_tidak_hadir' => 1,
            'status' => 'terkirim',
        ]);

        $laporan = LaporanKelas::where(
            'sesi_kelas_id',
            $sesi->id
        )->firstOrFail();

        $this->assertNotNull($laporan->dikirim_at);
    }

    public function test_laporan_terkirim_tidak_dapat_diubah_kader(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $balita = $this->buatBalita($posyandu, $kelas);
        $this->catatKehadiran($sesi, $balita);

        $laporan = LaporanKelas::create([
            'sesi_kelas_id' => $sesi->id,
            'kader_id' => $kader->id,
            'jumlah_hadir' => 1,
            'jumlah_tidak_hadir' => 0,
            'jumlah_diukur' => 0,
            'jumlah_berisiko' => 0,
            'catatan' => 'Catatan awal.',
            'status' => 'terkirim',
            'dikirim_at' => now(),
        ]);

        $response = $this->actingAs($kader)
            ->post(route('kader.laporan.store', $sesi), [
                'catatan' => 'Catatan yang seharusnya tidak tersimpan.',
                'kendala' => 'Perubahan setelah dikirim.',
                'aksi' => 'draf',
            ]);

        $response->assertRedirect(route('kader.laporan.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('laporan_kelas', [
            'id' => $laporan->id,
            'catatan' => 'Catatan awal.',
            'status' => 'terkirim',
        ]);
    }

    public function test_admin_dapat_melihat_daftar_laporan_terkirim(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $laporan = LaporanKelas::create([
            'sesi_kelas_id' => $sesi->id,
            'kader_id' => $kader->id,
            'jumlah_hadir' => 5,
            'jumlah_tidak_hadir' => 1,
            'jumlah_diukur' => 5,
            'jumlah_berisiko' => 1,
            'catatan' => 'Kegiatan berjalan lancar.',
            'status' => 'terkirim',
            'dikirim_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.laporan.index'));

        $response->assertOk()
            ->assertViewIs('admin.laporan.index')
            ->assertViewHas('laporan', function ($laporanList) use ($laporan) {
                return $laporanList->contains('id', $laporan->id);
            });
    }

    public function test_admin_dapat_melihat_detail_laporan_terkirim(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $laporan = LaporanKelas::create([
            'sesi_kelas_id' => $sesi->id,
            'kader_id' => $kader->id,
            'jumlah_hadir' => 5,
            'jumlah_tidak_hadir' => 1,
            'jumlah_diukur' => 5,
            'jumlah_berisiko' => 1,
            'catatan' => 'Detail kegiatan untuk pemeriksaan.',
            'status' => 'terkirim',
            'dikirim_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.laporan.show', $laporan));

        $response->assertOk()
            ->assertViewIs('admin.laporan.show')
            ->assertViewHas('laporan', function ($data) use ($laporan) {
                return $data->is($laporan);
            })
            ->assertSee('Detail kegiatan untuk pemeriksaan.');
    }

    public function test_admin_dapat_mengunduh_rekap_laporan_dalam_format_csv(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $this->buatSesi($kelas);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.laporan.index', [
                'jenis' => 'pelaksanaan',
                'format' => 'csv',
            ]));

        $response->assertOk();

        $this->assertStringContainsString(
            'laporan-pelaksanaan-semua.csv',
            $response->headers->get('content-disposition')
        );

        $this->assertStringContainsString(
            'text/csv',
            $response->headers->get('content-type')
        );

        $konten = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $konten);
        $this->assertStringContainsString('Posyandu Melati', $konten);
        $this->assertStringContainsString('Sesi direncanakan', $konten);
        $this->assertStringContainsString('Sesi selesai', $konten);
    }

    public function test_admin_dapat_melihat_laporan_dengan_pagination_dan_filter(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);

        for ($i = 1; $i <= 12; $i++) {
            $sesi = $this->buatSesi($kelas, 'selesai', $i);

            LaporanKelas::create([
                'sesi_kelas_id' => $sesi->id,
                'kader_id' => $kader->id,
                'jumlah_hadir' => 5,
                'jumlah_tidak_hadir' => 1,
                'jumlah_diukur' => 5,
                'jumlah_berisiko' => 1,
                'catatan' => 'Laporan pengujian ke-' . $i,
                'status' => 'terkirim',
                'dikirim_at' => now()->addSeconds($i),
            ]);
        }

        $parameter = [
            'jenis' => 'pelaksanaan',
            'bulan' => now()->format('Y-m'),
        ];

        $halamanPertama = $this->actingAs($this->admin())
            ->get(route('admin.laporan.index', $parameter));

        $halamanPertama->assertOk()
            ->assertViewHas('laporan', function ($laporan) {
                return $laporan->count() === 10
                    && $laporan->total() === 12
                    && $laporan->currentPage() === 1;
            });

        $halamanKedua = $this->get(route(
            'admin.laporan.index',
            $parameter + ['page' => 2]
        ));

        $halamanKedua->assertOk()
            ->assertViewHas('laporan', function ($laporan) {
                return $laporan->count() === 2
                    && $laporan->total() === 12
                    && $laporan->currentPage() === 2
                    && $laporan->hasMorePages() === false;
            });

        $halamanKedua->assertSee('jenis=pelaksanaan')
            ->assertSee('bulan=' . now()->format('Y-m'));
    }
}
