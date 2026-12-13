<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kelas;
use App\Models\Pengumuman;
use App\Models\Posyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementManagementTest extends TestCase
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
            'must_change_password' => false,
            'posyandu_id' => $posyandu->id,
        ]);
    }

    private function buatIbu(string $nik): array
    {
        $posyandu = $this->buatPosyandu();

        $ibu = IbuWali::create([
            'nik' => $nik,
            'nama' => 'Ibu Pengguna',
            'posyandu_id' => $posyandu->id,
        ]);

        $akun = User::factory()->create([
            'name' => 'Akun Ibu',
            'role' => 'ibu',
            'status' => 'aktif',
            'must_change_password' => false,
            'ibu_wali_id' => $ibu->id,
        ]);

        return [$ibu, $akun, $posyandu];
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
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);
    }

    private function dataPengumuman(array $tambahan = []): array
    {
        return array_merge([
            'judul' => 'Informasi Kegiatan Posyandu',
            'isi' => 'Kegiatan akan dilaksanakan sesuai jadwal.',
            'kelas_id' => null,
        ], $tambahan);
    }

    public function test_admin_dapat_melihat_daftar_dan_form_pengumuman(): void
    {
        $admin = $this->admin();

        $pengumuman = Pengumuman::create(
            $this->dataPengumuman()
        );

        $this->actingAs($admin)
            ->get(route('admin.pengumuman.index'))
            ->assertOk()
            ->assertViewIs('admin.pengumuman.index')
            ->assertSee($pengumuman->judul);

        $this->actingAs($admin)
            ->get(route('admin.pengumuman.create'))
            ->assertOk()
            ->assertViewIs('admin.pengumuman.form');
    }

    public function test_admin_dapat_menambahkan_mengubah_dan_menghapus_pengumuman(): void
    {
        $admin = $this->admin();

        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Balita Melati'
        );

        $this->actingAs($admin)
            ->post(route('admin.pengumuman.store'), [
                'judul' => 'Jadwal Penimbangan',
                'isi' => 'Penimbangan dilaksanakan hari Sabtu.',
                'kelas_id' => $kelas->id,
            ])
            ->assertRedirect(route('admin.pengumuman.index'))
            ->assertSessionHas('success');

        $pengumuman = Pengumuman::where(
            'judul',
            'Jadwal Penimbangan'
        )->firstOrFail();

        $this->assertDatabaseHas('pengumuman', [
            'id' => $pengumuman->id,
            'judul' => 'Jadwal Penimbangan',
            'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.pengumuman.update', $pengumuman), [
                'judul' => 'Jadwal Penimbangan Terbaru',
                'isi' => 'Jadwal diperbarui menjadi hari Minggu.',
                'kelas_id' => null,
            ])
            ->assertRedirect(route('admin.pengumuman.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pengumuman', [
            'id' => $pengumuman->id,
            'judul' => 'Jadwal Penimbangan Terbaru',
            'kelas_id' => null,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.pengumuman.destroy', $pengumuman))
            ->assertRedirect(route('admin.pengumuman.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pengumuman', [
            'id' => $pengumuman->id,
        ]);
    }

    public function test_validasi_menolak_pengumuman_tanpa_judul_dan_isi(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.pengumuman.store'), [
                'judul' => '',
                'isi' => '',
                'kelas_id' => null,
            ])
            ->assertSessionHasErrors([
                'judul',
                'isi',
            ]);

        $this->assertDatabaseCount('pengumuman', 0);
    }

    public function test_ibu_hanya_melihat_pengumuman_umum_dan_kelas_anaknya(): void
    {
        [$ibu, $akun, $posyandu] = $this->buatIbu(
            '3301000000000001'
        );

        $kader = $this->buatKader($posyandu);

        $kelasIbu = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Anak Pengguna'
        );

        $kelasLain = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Anak Lain'
        );

        Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Anak Pengguna',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2025-01-01',
            'kelas_id' => $kelasIbu->id,
            'aktif' => true,
        ]);

        $umum = Pengumuman::create(
            $this->dataPengumuman([
                'judul' => 'Pengumuman Umum',
            ])
        );

        $milikIbu = Pengumuman::create(
            $this->dataPengumuman([
                'judul' => 'Pengumuman Kelas Pengguna',
                'kelas_id' => $kelasIbu->id,
            ])
        );

        $milikKelasLain = Pengumuman::create(
            $this->dataPengumuman([
                'judul' => 'Pengumuman Kelas Lain',
                'kelas_id' => $kelasLain->id,
            ])
        );

        $this->actingAs($akun)
            ->get(route('ibu.pengumuman.index'))
            ->assertOk()
            ->assertSee($umum->judul)
            ->assertSee($milikIbu->judul)
            ->assertDontSee($milikKelasLain->judul);

        $this->actingAs($akun)
            ->get(route('ibu.pengumuman.show', $milikKelasLain))
            ->assertNotFound();
    }

    public function test_kader_hanya_melihat_pengumuman_umum_dan_kelas_yang_diampu(): void
    {
        $posyandu = $this->buatPosyandu();

        $kaderA = $this->buatKader($posyandu);
        $kaderB = $this->buatKader($posyandu);

        $kelasA = $this->buatKelas(
            $posyandu,
            $kaderA,
            'Kelas Kader A'
        );

        $kelasB = $this->buatKelas(
            $posyandu,
            $kaderB,
            'Kelas Kader B'
        );

        $umum = Pengumuman::create(
            $this->dataPengumuman([
                'judul' => 'Informasi Umum untuk Kader',
            ])
        );

        $milikKaderA = Pengumuman::create(
            $this->dataPengumuman([
                'judul' => 'Informasi Kelas Kader A',
                'kelas_id' => $kelasA->id,
            ])
        );

        $milikKaderB = Pengumuman::create(
            $this->dataPengumuman([
                'judul' => 'Informasi Kelas Kader B',
                'kelas_id' => $kelasB->id,
            ])
        );

        $this->actingAs($kaderA)
            ->get(route('kader.pengumuman.index'))
            ->assertOk()
            ->assertSee($umum->judul)
            ->assertSee($milikKaderA->judul)
            ->assertDontSee($milikKaderB->judul);

        $this->actingAs($kaderA)
            ->get(route('kader.pengumuman.show', $milikKaderB))
            ->assertNotFound();
    }

    public function test_kader_dan_ibu_tidak_dapat_mengakses_crud_pengumuman_admin(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);

        [, $ibu] = $this->buatIbu('3301000000000002');

        $this->actingAs($kader)
            ->get(route('admin.pengumuman.index'))
            ->assertForbidden();

        $this->actingAs($ibu)
            ->get(route('admin.pengumuman.index'))
            ->assertForbidden();
    }
}
