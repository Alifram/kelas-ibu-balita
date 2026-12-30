<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kelas;
use App\Models\Materi;
use App\Models\Posyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaterialAccessIsolationTest extends TestCase
{
    use RefreshDatabase;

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
            'kelompok_usia' => '0-1 tahun',
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);
    }

    private function buatMateri(string $judul): Materi
    {
        return Materi::create([
            'judul' => $judul,
            'kategori' => 'Gizi',
            'kelompok_usia' => '0-1 tahun',
            'tipe' => 'artikel',
            'deskripsi' => 'Materi edukasi balita.',
            'konten' => 'Konten edukasi kesehatan balita.',
        ]);
    }

    public function test_ibu_hanya_melihat_materi_dari_kelas_anaknya(): void
    {
        [$ibu, $akun, $posyandu] = $this->buatIbu('3301000000000001');

        $kader = $this->buatKader($posyandu);

        $kelasMilikIbu = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Anak Ibu'
        );

        $kelasIbuLain = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Anak Ibu Lain'
        );

        $ibuLain = IbuWali::create([
            'nik' => '3301000000000002',
            'nama' => 'Ibu Lain',
            'posyandu_id' => $posyandu->id,
        ]);

        Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Anak Pengguna',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2025-01-01',
            'kelas_id' => $kelasMilikIbu->id,
            'aktif' => true,
        ]);

        Balita::create([
            'ibu_wali_id' => $ibuLain->id,
            'nama' => 'Anak Ibu Lain',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2025-02-01',
            'kelas_id' => $kelasIbuLain->id,
            'aktif' => true,
        ]);

        $materiMilikIbu = $this->buatMateri('Materi Kelas Pengguna');
        $materiIbuLain = $this->buatMateri('Materi Kelas Ibu Lain');

        $materiMilikIbu->kelas()->attach($kelasMilikIbu->id);
        $materiIbuLain->kelas()->attach($kelasIbuLain->id);

        $this->actingAs($akun)
            ->get(route('ibu.materi.index'))
            ->assertOk()
            ->assertSee('Materi Kelas Pengguna')
            ->assertDontSee('Materi Kelas Ibu Lain');
    }

    public function test_ibu_tidak_dapat_membuka_detail_materi_kelas_lain(): void
    {
        [$ibu, $akun, $posyandu] = $this->buatIbu('3301000000000003');

        $kader = $this->buatKader($posyandu);

        $kelasIbu = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Ibu'
        );

        $kelasLain = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Lain'
        );

        Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Anak Pengguna',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2025-01-01',
            'kelas_id' => $kelasIbu->id,
            'aktif' => true,
        ]);

        $materiLain = $this->buatMateri('Materi Rahasia Kelas Lain');
        $materiLain->kelas()->attach($kelasLain->id);

        $this->actingAs($akun)
            ->get(route('ibu.materi.show', $materiLain))
            ->assertNotFound();
    }

    public function test_ibu_tidak_dapat_mengunduh_berkas_materi_kelas_lain(): void
    {
        Storage::fake('materials');

        [$ibu, $akun, $posyandu] = $this->buatIbu('3301000000000004');

        $kader = $this->buatKader($posyandu);

        $kelasIbu = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Ibu'
        );

        $kelasLain = $this->buatKelas(
            $posyandu,
            $kader,
            'Kelas Lain'
        );

        Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Anak Pengguna',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2025-01-01',
            'kelas_id' => $kelasIbu->id,
            'aktif' => true,
        ]);

        $path = 'materi/berkas-rahasia.pdf';

        Storage::disk('materials')->put($path, 'Isi berkas pengujian.');

        $materiLain = $this->buatMateri('Berkas Kelas Lain');

        $materiLain->update([
            'tipe' => 'pdf',
            'file_path' => $path,
            'file_nama' => 'berkas-rahasia.pdf',
            'file_ukuran' => 22,
        ]);

        $materiLain->kelas()->attach($kelasLain->id);

        $this->actingAs($akun)
            ->get(route('materi.unduh', $materiLain))
            ->assertNotFound();
    }

    public function test_kader_tidak_dapat_membuka_detail_materi_kelas_kader_lain(): void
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

        $materiB = $this->buatMateri('Materi Kelas Kader B');
        $materiB->kelas()->attach($kelasB->id);

        $this->actingAs($kaderA)
            ->get(route('kader.materi.show', $materiB))
            ->assertNotFound();
    }
}