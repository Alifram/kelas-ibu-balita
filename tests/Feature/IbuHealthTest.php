<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kelas;
use App\Models\Pengukuran;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IbuHealthTest extends TestCase
{
    use RefreshDatabase;

    private int $nomorNik = 1;

    private function buatPosyandu(): Posyandu
    {
        return Posyandu::create([
            'nama' => 'Posyandu Melati',
            'desa' => 'Sumbang',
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

    private function buatAkun(IbuWali $ibu): User
    {
        return User::factory()->create([
            'name' => $ibu->nama,
            'role' => 'ibu',
            'status' => 'aktif',
            'ibu_wali_id' => $ibu->id,
            'must_change_password' => false,
        ]);
    }

    private function buatBalita(
        IbuWali $ibu,
        string $nama
    ): Balita {
        return Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => $nama,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subMonths(8)->toDateString(),
            'kelas_id' => null,
            'aktif' => true,
        ]);
    }

    private function buatPengukuran(Balita $balita): Pengukuran
    {
        $sesi = SesiKelas::create([
            'kelas_id' => $balita->kelas_id,
            'pertemuan_ke' => 1,
            'topik' => 'Pemeriksaan tumbuh kembang',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => 'selesai',
        ]);

        return Pengukuran::create([
            'balita_id' => $balita->id,
            'sesi_kelas_id' => $sesi->id,
            'tanggal' => now()->toDateString(),
            'umur_bulan' => 8,
            'berat_badan' => 8.50,
            'tinggi_badan' => 68.00,
            'lingkar_kepala' => 43.00,
            'status_risiko' => Pengukuran::STATUS_NORMAL,
            'catatan' => 'Pertumbuhan anak tercatat dengan baik.',
        ]);
    }

    public function test_ibu_dapat_melihat_informasi_kesehatan_anaknya(): void
    {
        $posyandu = $this->buatPosyandu();
        $ibu = $this->buatIbu($posyandu, 'Ibu Pengujian');
        $akun = $this->buatAkun($ibu);
        $balita = $this->buatBalita($ibu, 'Anak Pengujian');

        // Pengukuran tanpa sesi agar tidak memerlukan kelas.
        $pengukuran = Pengukuran::create([
            'balita_id' => $balita->id,
            'sesi_kelas_id' => null,
            'tanggal' => now()->toDateString(),
            'umur_bulan' => 8,
            'berat_badan' => 8.50,
            'tinggi_badan' => 68.00,
            'lingkar_kepala' => 43.00,
            'status_risiko' => Pengukuran::STATUS_NORMAL,
            'catatan' => 'Pertumbuhan anak tercatat dengan baik.',
        ]);

        $response = $this->actingAs($akun)
            ->get(route('ibu.kesehatan', $balita));

        $response->assertOk()
            ->assertSee('Anak Pengujian')
            ->assertSee('Pengukuran Terakhir')
            ->assertSee('Riwayat Pengukuran')
            ->assertSee('43,0 cm')
            ->assertSee('Normal')
            ->assertSee('Pertumbuhan anak tercatat dengan baik.');
    }

    public function test_ibu_tidak_dapat_melihat_kesehatan_anak_milik_ibu_lain(): void
    {
        $posyandu = $this->buatPosyandu();

        $ibuPertama = $this->buatIbu(
            $posyandu,
            'Ibu Pemilik Akun'
        );

        $ibuKedua = $this->buatIbu(
            $posyandu,
            'Ibu Orang Lain'
        );

        $akun = $this->buatAkun($ibuPertama);
        $balitaOrangLain = $this->buatBalita(
            $ibuKedua,
            'Anak Orang Lain'
        );

        $response = $this->actingAs($akun)
            ->get(route('ibu.kesehatan', $balitaOrangLain));

        $response->assertNotFound();
    }

    public function test_ibu_tidak_dapat_melihat_kesehatan_balita_nonaktif(): void
    {
        $posyandu = $this->buatPosyandu();
        $ibu = $this->buatIbu($posyandu, 'Ibu Pengujian');
        $akun = $this->buatAkun($ibu);
        $balita = $this->buatBalita($ibu, 'Anak Nonaktif');

        $balita->update(['aktif' => false]);

        $response = $this->actingAs($akun)
            ->get(route('ibu.kesehatan', $balita));

        $response->assertNotFound();
    }
}
