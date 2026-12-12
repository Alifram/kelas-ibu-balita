<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassManagementTest extends TestCase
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
        array $tambahan = []
    ): Kelas {
        return Kelas::create(array_merge([
            'nama' => 'Kelas Balita Melati',
            'kelompok_usia' => '0-12',
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
            'lokasi' => 'Balai Posyandu',
            'kapasitas' => 20,
            'status' => 'aktif',
        ], $tambahan));
    }

    private function dataKelas(array $tambahan = []): array
    {
        return array_merge([
            'nama' => 'Kelas Balita Melati',
            'kelompok_usia' => '0-12',
            'posyandu_id' => null,
            'kader_id' => null,
            'lokasi' => 'Balai Posyandu',
            'kapasitas' => 20,
            'status' => 'aktif',
        ], $tambahan);
    }

    private function dataSesi(array $tambahan = []): array
    {
        return array_merge([
            'topik' => 'Pengenalan Kesehatan Balita',
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
        ], $tambahan);
    }

    public function test_admin_dapat_melihat_halaman_manajemen_kelas(): void
    {
        $admin = $this->admin();

        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);

        $this->actingAs($admin)
            ->get(route('admin.kelas.index'))
            ->assertOk()
            ->assertViewIs('admin.kelas.index')
            ->assertSee($kelas->nama);

        $this->get(route('admin.kelas.create'))
            ->assertOk()
            ->assertViewIs('admin.kelas.form');

        $this->get(route('admin.kelas.edit', $kelas))
            ->assertOk()
            ->assertViewIs('admin.kelas.form');
    }

    public function test_admin_dapat_membuat_kelas_sesi_pertama_dan_pengumuman(): void
    {
        $admin = $this->admin();

        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $response = $this->actingAs($admin)
            ->post(route('admin.kelas.store'), array_merge(
                $this->dataKelas([
                    'posyandu_id' => $posyandu->id,
                    'kader_id' => $kader->id,
                ]),
                $this->dataSesi()
            ));

        $response->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kelas', [
            'nama' => 'Kelas Balita Melati',
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
        ]);

        $kelas = Kelas::where('nama', 'Kelas Balita Melati')->firstOrFail();

        $this->assertDatabaseHas('sesi_kelas', [
            'kelas_id' => $kelas->id,
            'pertemuan_ke' => 1,
            'topik' => 'Pengenalan Kesehatan Balita',
            'status' => 'terjadwal',
        ]);

        $this->assertDatabaseHas('pengumuman', [
            'kelas_id' => $kelas->id,
            'judul' => 'Jadwal kelas baru',
        ]);

        $this->assertDatabaseCount('kelas', 1);
        $this->assertDatabaseCount('sesi_kelas', 1);
        $this->assertDatabaseCount('pengumuman', 1);
    }

    public function test_admin_tidak_dapat_menugaskan_kader_dari_posyandu_lain(): void
    {
        $admin = $this->admin();

        $posyanduA = $this->buatPosyandu('Posyandu Melati');
        $posyanduB = $this->buatPosyandu('Posyandu Mawar');

        $kaderB = $this->buatKader($posyanduB);

        $response = $this->actingAs($admin)
            ->post(route('admin.kelas.store'), array_merge(
                $this->dataKelas([
                    'posyandu_id' => $posyanduA->id,
                    'kader_id' => $kaderB->id,
                ]),
                $this->dataSesi()
            ));

        $response->assertSessionHasErrors('kader_id');

        $this->assertDatabaseCount('kelas', 0);
        $this->assertDatabaseCount('sesi_kelas', 0);
        $this->assertDatabaseCount('pengumuman', 0);
    }

    public function test_validasi_menolak_jam_selesai_sebelum_jam_mulai(): void
    {
        $admin = $this->admin();

        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $response = $this->actingAs($admin)
            ->post(route('admin.kelas.store'), array_merge(
                $this->dataKelas([
                    'posyandu_id' => $posyandu->id,
                    'kader_id' => $kader->id,
                ]),
                $this->dataSesi([
                    'jam_mulai' => '10:00',
                    'jam_selesai' => '08:00',
                ])
            ));

        $response->assertSessionHasErrors('jam_selesai');

        $this->assertDatabaseCount('kelas', 0);
        $this->assertDatabaseCount('sesi_kelas', 0);
    }

    public function test_kader_hanya_melihat_kelas_yang_ditugaskan_kepadanya(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');

        $kaderA = $this->buatKader($posyandu);
        $kaderB = $this->buatKader($posyandu);

        $kelasA = $this->buatKelas($posyandu, $kaderA, [
            'nama' => 'Kelas Milik Kader A',
        ]);

        $kelasB = $this->buatKelas($posyandu, $kaderB, [
            'nama' => 'Kelas Milik Kader B',
        ]);

        $this->actingAs($kaderA)
            ->get(route('kader.kelas.index'))
            ->assertOk()
            ->assertViewIs('kader.kelas.index')
            ->assertSee($kelasA->nama)
            ->assertDontSee($kelasB->nama);
    }

    public function test_kader_tidak_dapat_membuka_detail_kelas_kader_lain(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');

        $kaderA = $this->buatKader($posyandu);
        $kaderB = $this->buatKader($posyandu);

        $kelasB = $this->buatKelas($posyandu, $kaderB);

        $this->actingAs($kaderA)
            ->get(route('kader.kelas.show', $kelasB))
            ->assertForbidden();
    }

    public function test_kader_dapat_melihat_detail_kelas_miliknya(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $kelas = $this->buatKelas($posyandu, $kader);

        $this->actingAs($kader)
            ->get(route('kader.kelas.show', $kelas))
            ->assertOk()
            ->assertViewIs('kader.kelas.show')
            ->assertSee($kelas->nama)
            ->assertSee($posyandu->nama);
    }

    public function test_kelas_yang_memiliki_sesi_tidak_dapat_dihapus(): void
    {
        $admin = $this->admin();

        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $kelas = $this->buatKelas($posyandu, $kader);

        SesiKelas::create([
            'kelas_id' => $kelas->id,
            'pertemuan_ke' => 1,
            'topik' => 'Pengenalan Kesehatan Balita',
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'status' => 'terjadwal',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.kelas.destroy', $kelas))
            ->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->id,
        ]);
    }

    public function test_admin_dapat_menghapus_kelas_yang_belum_memiliki_relasi_data(): void
    {
        $admin = $this->admin();

        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $kelas = $this->buatKelas($posyandu, $kader);

        $this->actingAs($admin)
            ->delete(route('admin.kelas.destroy', $kelas))
            ->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kelas', [
            'id' => $kelas->id,
        ]);
    }
}
