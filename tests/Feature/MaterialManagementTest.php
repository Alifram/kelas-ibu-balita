<?php

namespace Tests\Feature;

use App\Models\Materi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaterialManagementTest extends TestCase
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

    private function kader(): User
    {
        return User::factory()->create([
            'role' => 'kader',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
    }

    private function ibu(): User
    {
        return User::factory()->create([
            'role' => 'ibu',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
    }

    private function dataMateri(array $tambahan = []): array
    {
        return array_merge([
            'judul' => 'Panduan Gizi Balita',
            'kategori' => 'Gizi',
            'kelompok_usia' => '0-12',
            'deskripsi' => 'Panduan pemenuhan gizi balita.',
            'konten' => 'Konten edukasi gizi balita.',
        ], $tambahan);
    }

    public function test_admin_dapat_melihat_daftar_dan_form_materi(): void
    {
        $admin = $this->admin();

        $materi = Materi::create($this->dataMateri([
            'tipe' => 'artikel',
        ]));

        $this->actingAs($admin)
            ->get(route('admin.materi.index'))
            ->assertOk()
            ->assertViewIs('admin.materi.index')
            ->assertSee($materi->judul);

        $this->actingAs($admin)
            ->get(route('admin.materi.create'))
            ->assertOk()
            ->assertViewIs('admin.materi.form');
    }

    public function test_admin_dapat_menambahkan_materi_artikel(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.materi.store'), $this->dataMateri())
            ->assertRedirect(route('admin.materi.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('materi', [
            'judul' => 'Panduan Gizi Balita',
            'kategori' => 'Gizi',
            'tipe' => 'artikel',
            'konten' => 'Konten edukasi gizi balita.',
        ]);
    }

    public function test_admin_dapat_mengunggah_berkas_materi(): void
    {
        Storage::fake('local');

        $admin = $this->admin();

        $berkas = UploadedFile::fake()->create(
            'panduan.pdf',
            100,
            'application/pdf'
        );

        $this->actingAs($admin)
            ->post(route('admin.materi.store'), [
                'judul' => 'Panduan PDF Gizi',
                'kategori' => 'Gizi',
                'kelompok_usia' => '0-12',
                'deskripsi' => 'Materi dalam format PDF.',
                'berkas' => $berkas,
            ])
            ->assertRedirect(route('admin.materi.index'))
            ->assertSessionHas('success');

        $materi = Materi::where('judul', 'Panduan PDF Gizi')->firstOrFail();

        $this->assertSame('pdf', $materi->tipe);
        $this->assertSame('panduan.pdf', $materi->file_nama);
        $this->assertNotNull($materi->file_path);
        $this->assertNotNull($materi->file_ukuran);

        Storage::disk('local')->assertExists($materi->file_path);
    }

    public function test_admin_dapat_memperbarui_materi_artikel(): void
    {
        $admin = $this->admin();

        $materi = Materi::create($this->dataMateri([
            'tipe' => 'artikel',
        ]));

        $this->actingAs($admin)
            ->put(route('admin.materi.update', $materi), [
                'judul' => 'Panduan Gizi Terbaru',
                'kategori' => 'Kesehatan',
                'kelompok_usia' => '12-24',
                'deskripsi' => 'Deskripsi yang sudah diperbarui.',
                'konten' => 'Isi materi yang sudah diperbarui.',
            ])
            ->assertRedirect(route('admin.materi.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('materi', [
            'id' => $materi->id,
            'judul' => 'Panduan Gizi Terbaru',
            'kategori' => 'Kesehatan',
            'kelompok_usia' => '12-24',
            'konten' => 'Isi materi yang sudah diperbarui.',
        ]);
    }

    public function test_admin_dapat_mengganti_berkas_materi(): void
    {
        Storage::fake('local');

        $admin = $this->admin();

        $fileLama = UploadedFile::fake()->create(
            'lama.pdf',
            100,
            'application/pdf'
        );

        $pathLama = $fileLama->store('materi', 'local');

        $materi = Materi::create($this->dataMateri([
            'tipe' => 'pdf',
            'file_path' => $pathLama,
            'file_nama' => 'lama.pdf',
            'file_ukuran' => 102400,
        ]));

        $fileBaru = UploadedFile::fake()->create(
            'baru.png',
            100,
            'image/png'
        );

        $this->actingAs($admin)
            ->put(route('admin.materi.update', $materi), [
                'judul' => 'Panduan Gizi Balita',
                'kategori' => 'Gizi',
                'kelompok_usia' => '0-12',
                'deskripsi' => 'Panduan pemenuhan gizi balita.',
                'berkas' => $fileBaru,
            ])
            ->assertRedirect(route('admin.materi.index'))
            ->assertSessionHas('success');

        $materi->refresh();

        $this->assertSame('gambar', $materi->tipe);
        $this->assertSame('baru.png', $materi->file_nama);
        $this->assertNotSame($pathLama, $materi->file_path);

        Storage::disk('local')->assertMissing($pathLama);
        Storage::disk('local')->assertExists($materi->file_path);
    }

    public function test_admin_dapat_menghapus_materi_dan_berkasnya(): void
    {
        Storage::fake('local');

        $admin = $this->admin();

        $berkas = UploadedFile::fake()->create(
            'panduan.pdf',
            100,
            'application/pdf'
        );

        $path = $berkas->store('materi', 'local');

        $materi = Materi::create($this->dataMateri([
            'tipe' => 'pdf',
            'file_path' => $path,
            'file_nama' => 'panduan.pdf',
            'file_ukuran' => 102400,
        ]));

        $this->actingAs($admin)
            ->delete(route('admin.materi.destroy', $materi))
            ->assertRedirect(route('admin.materi.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('materi', [
            'id' => $materi->id,
        ]);

        Storage::disk('local')->assertMissing($path);
    }

    public function test_validasi_menolak_kategori_materi_yang_tidak_valid(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.materi.store'), $this->dataMateri([
                'kategori' => 'Kategori Tidak Terdaftar',
            ]))
            ->assertSessionHasErrors('kategori');

        $this->assertDatabaseCount('materi', 0);
    }

    public function test_validasi_menolak_materi_tanpa_konten_dan_berkas(): void
    {
        $admin = $this->admin();

        $data = $this->dataMateri();
        unset($data['konten']);

        $this->actingAs($admin)
            ->post(route('admin.materi.store'), $data)
            ->assertSessionHasErrors('konten');

        $this->assertDatabaseCount('materi', 0);
    }

    public function test_kader_dan_ibu_tidak_dapat_mengakses_crud_materi_admin(): void
    {
        $kader = $this->kader();
        $ibu = $this->ibu();

        $this->actingAs($kader)
            ->get(route('admin.materi.index'))
            ->assertForbidden();

        $this->actingAs($ibu)
            ->get(route('admin.materi.index'))
            ->assertForbidden();
    }
}