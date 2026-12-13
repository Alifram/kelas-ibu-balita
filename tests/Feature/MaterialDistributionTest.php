<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Materi;
use App\Models\Pengumuman;
use App\Models\Posyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialDistributionTest extends TestCase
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

    private function kader(Posyandu $posyandu): User
    {
        return User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'posyandu_id' => $posyandu->id,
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

    private function buatMateri(array $tambahan = []): Materi
    {
        return Materi::create(array_merge([
            'judul' => 'Panduan Gizi Balita',
            'kategori' => 'Gizi',
            'kelompok_usia' => '0-12',
            'tipe' => 'artikel',
            'deskripsi' => 'Panduan pemenuhan gizi balita.',
            'konten' => 'Konten edukasi gizi balita.',
        ], $tambahan));
    }

    public function test_admin_dapat_melihat_halaman_distribusi_materi(): void
    {
        $admin = $this->admin();

        $materi = $this->buatMateri();

        $this->actingAs($admin)
            ->get(route('admin.distribusi.index'))
            ->assertOk()
            ->assertViewIs('admin.distribusi.index')
            ->assertSee($materi->judul);
    }

    public function test_admin_dapat_mendistribusikan_materi_dan_membuat_pengumuman(): void
    {
        $admin = $this->admin();

        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->kader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $materi = $this->buatMateri();

        $this->actingAs($admin)
            ->post(route('admin.distribusi.store'), [
                'materi_id' => $materi->id,
                'kelas_ids' => [$kelas->id],
            ])
            ->assertRedirect(route('admin.distribusi.index', [
                'materi_id' => $materi->id,
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kelas_materi', [
            'materi_id' => $materi->id,
            'kelas_id' => $kelas->id,
        ]);

        $this->assertDatabaseHas('pengumuman', [
            'kelas_id' => $kelas->id,
            'judul' => 'Materi baru: '.$materi->judul,
        ]);

        $this->assertDatabaseCount('pengumuman', 1);
    }

    public function test_distribusi_duplikat_tidak_membuat_relasi_dan_pengumuman_ganda(): void
    {
        $admin = $this->admin();

        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->kader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $materi = $this->buatMateri();

        $materi->kelas()->attach($kelas->id);

        $this->actingAs($admin)
            ->post(route('admin.distribusi.store'), [
                'materi_id' => $materi->id,
                'kelas_ids' => [$kelas->id],
            ])
            ->assertRedirect(route('admin.distribusi.index', [
                'materi_id' => $materi->id,
            ]))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('kelas_materi', 1);
        $this->assertDatabaseCount('pengumuman', 0);
    }

    public function test_admin_tidak_dapat_mendistribusikan_materi_ke_kelas_nonaktif(): void
    {
        $admin = $this->admin();

        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->kader($posyandu);

        $kelas = $this->buatKelas($posyandu, $kader, [
            'status' => 'nonaktif',
        ]);

        $materi = $this->buatMateri();

        $this->actingAs($admin)
            ->post(route('admin.distribusi.store'), [
                'materi_id' => $materi->id,
                'kelas_ids' => [$kelas->id],
            ])
            ->assertSessionHasErrors('kelas_ids');

        $this->assertDatabaseCount('kelas_materi', 0);
        $this->assertDatabaseCount('pengumuman', 0);
    }

    public function test_admin_dapat_menarik_distribusi_materi(): void
    {
        $admin = $this->admin();

        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->kader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $materi = $this->buatMateri();

        $materi->kelas()->attach($kelas->id);

        $this->actingAs($admin)
            ->delete(route('admin.distribusi.destroy', [
                'materi' => $materi->id,
                'kelas' => $kelas->id,
            ]))
            ->assertRedirect(route('admin.distribusi.index', [
                'materi_id' => $materi->id,
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kelas_materi', [
            'materi_id' => $materi->id,
            'kelas_id' => $kelas->id,
        ]);
    }

    public function test_kader_tidak_dapat_membuka_halaman_distribusi_admin(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->kader($posyandu);

        $this->actingAs($kader)
            ->get(route('admin.distribusi.index'))
            ->assertForbidden();
    }

    public function test_kader_hanya_mendapatkan_materi_dari_kelas_yang_diampunya(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');

        $kaderA = $this->kader($posyandu);
        $kaderB = $this->kader($posyandu);

        $kelasA = $this->buatKelas($posyandu, $kaderA, [
            'nama' => 'Kelas Milik Kader A',
        ]);

        $kelasB = $this->buatKelas($posyandu, $kaderB, [
            'nama' => 'Kelas Milik Kader B',
        ]);

        $materiA = $this->buatMateri([
            'judul' => 'Materi Kelas A',
        ]);

        $materiB = $this->buatMateri([
            'judul' => 'Materi Kelas B',
        ]);

        $materiA->kelas()->attach($kelasA->id);
        $materiB->kelas()->attach($kelasB->id);

        $materiDiakses = Materi::untuk($kaderA)->pluck('id');

        $this->assertTrue($materiDiakses->contains($materiA->id));
        $this->assertFalse($materiDiakses->contains($materiB->id));
    }
}
