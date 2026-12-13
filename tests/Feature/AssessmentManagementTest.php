<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kelas;
use App\Models\Kehadiran;
use App\Models\NilaiTes;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentManagementTest extends TestCase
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
            'topik' => 'Pendidikan kesehatan balita',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => $status,
        ]);
    }

    private function buatIbu(
        Posyandu $posyandu,
        string $nama = 'Ibu Pengujian'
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
        string $nama = 'Balita Pengujian'
    ): Balita {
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
            ->get(route('kader.nilai.index'));

        $response->assertOk()
            ->assertSee('Kelas Melati')
            ->assertDontSee('Kelas Mawar');
    }

    public function test_form_penilaian_hanya_menampilkan_ibu_wali_yang_hadir(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $ibuHadir = $this->buatIbu($posyandu, 'Ibu Hadir');
        $balitaHadir = $this->buatBalita(
            $ibuHadir,
            $kelas,
            'Anak Hadir'
        );

        $ibuTidakHadir = $this->buatIbu($posyandu, 'Ibu Tidak Hadir');
        $balitaTidakHadir = $this->buatBalita(
            $ibuTidakHadir,
            $kelas,
            'Anak Tidak Hadir'
        );

        $this->catatKehadiran($sesi, $balitaHadir, 'hadir');
        $this->catatKehadiran($sesi, $balitaTidakHadir, 'sakit');

        $response = $this->actingAs($kader)
            ->get(route('kader.nilai.edit', [
                'sesi' => $sesi,
                'jenis' => 'pre',
            ]));

        $response->assertOk()
            ->assertSee('Ibu Hadir')
            ->assertSee('Anak Hadir')
            ->assertDontSee('Ibu Tidak Hadir')
            ->assertDontSee('Anak Tidak Hadir');
    }

    public function test_satu_ibu_wali_hanya_muncul_satu_kali_meski_dua_balita_hadir(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $ibu = $this->buatIbu($posyandu, 'Ibu Dua Anak');

        $anakPertama = $this->buatBalita(
            $ibu,
            $kelas,
            'Anak Pertama'
        );

        $anakKedua = $this->buatBalita(
            $ibu,
            $kelas,
            'Anak Kedua'
        );

        $this->catatKehadiran($sesi, $anakPertama);
        $this->catatKehadiran($sesi, $anakKedua);

        $response = $this->actingAs($kader)
            ->get(route('kader.nilai.edit', [
                'sesi' => $sesi,
                'jenis' => 'pre',
            ]));

        $response->assertOk()
            ->assertSee('Ibu Dua Anak')
            ->assertSee('Anak Pertama')
            ->assertSee('Anak Kedua');

        $this->assertSame(
            1,
            substr_count($response->getContent(), 'Ibu Dua Anak')
        );
    }

    public function test_kader_dapat_menyimpan_nilai_pretest_dan_posttest_secara_terpisah(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $ibu = $this->buatIbu($posyandu);
        $balita = $this->buatBalita($ibu, $kelas);

        $this->catatKehadiran($sesi, $balita);

        $responsePre = $this->actingAs($kader)
            ->put(
                route('kader.nilai.update', [
                    'sesi' => $sesi,
                    'jenis' => 'pre',
                ]),
                [
                    'nilai' => [
                        $ibu->id => 60,
                    ],
                ]
            );

        $responsePre->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('nilai_tes', [
            'sesi_kelas_id' => $sesi->id,
            'ibu_wali_id' => $ibu->id,
            'pretest' => 60,
            'posttest' => null,
        ]);

        $responsePost = $this->actingAs($kader)
            ->put(
                route('kader.nilai.update', [
                    'sesi' => $sesi,
                    'jenis' => 'post',
                ]),
                [
                    'nilai' => [
                        $ibu->id => 85,
                    ],
                ]
            );

        $responsePost->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('nilai_tes', [
            'sesi_kelas_id' => $sesi->id,
            'ibu_wali_id' => $ibu->id,
            'pretest' => 60,
            'posttest' => 85,
        ]);

        $this->assertDatabaseCount('nilai_tes', 1);
    }

    public function test_nilai_harus_berada_di_antara_nol_sampai_seratus(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $ibu = $this->buatIbu($posyandu);
        $balita = $this->buatBalita($ibu, $kelas);

        $this->catatKehadiran($sesi, $balita);

        foreach ([-1, 101] as $nilai) {
            $response = $this->actingAs($kader)
                ->put(
                    route('kader.nilai.update', [
                        'sesi' => $sesi,
                        'jenis' => 'pre',
                    ]),
                    [
                        'nilai' => [
                            $ibu->id => $nilai,
                        ],
                    ]
                );

            $response->assertSessionHasErrors(
                'nilai.' . $ibu->id
            );
        }

        $this->assertDatabaseCount('nilai_tes', 0);
    }

    public function test_kader_tidak_dapat_menilai_peserta_yang_tidak_hadir(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $ibu = $this->buatIbu($posyandu);
        $balita = $this->buatBalita($ibu, $kelas);

        $this->catatKehadiran($sesi, $balita, 'sakit');

        $response = $this->actingAs($kader)
            ->put(
                route('kader.nilai.update', [
                    'sesi' => $sesi,
                    'jenis' => 'pre',
                ]),
                [
                    'nilai' => [
                        $ibu->id => 80,
                    ],
                ]
            );

        $response->assertSessionHasErrors('nilai');

        $this->assertDatabaseCount('nilai_tes', 0);
    }

    public function test_kader_tanpa_hak_akses_nilai_mendapatkan_penolakan(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);

        $kader->forceFill([
            'hak_akses' => ['kehadiran'],
        ])->save();

        $response = $this->actingAs($kader)
            ->get(route('kader.nilai.index'));

        $response->assertForbidden();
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
            ->get(route('kader.nilai.edit', [
                'sesi' => $sesi,
                'jenis' => 'pre',
            ]));

        $response->assertForbidden();
    }

    public function test_nilai_tidak_dapat_diubah_setelah_sesi_selesai(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas, 'selesai');

        $ibu = $this->buatIbu($posyandu);
        $balita = $this->buatBalita($ibu, $kelas);

        $this->catatKehadiran($sesi, $balita);

        NilaiTes::create([
            'sesi_kelas_id' => $sesi->id,
            'ibu_wali_id' => $ibu->id,
            'pretest' => 60,
            'posttest' => null,
        ]);

        $response = $this->actingAs($kader)
            ->put(
                route('kader.nilai.update', [
                    'sesi' => $sesi,
                    'jenis' => 'post',
                ]),
                [
                    'nilai' => [
                        $ibu->id => 90,
                    ],
                ]
            );

        $response->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('nilai_tes', [
            'sesi_kelas_id' => $sesi->id,
            'ibu_wali_id' => $ibu->id,
            'pretest' => 60,
            'posttest' => null,
        ]);
    }

    public function test_sesi_selesai_hanya_menampilkan_nilai_dalam_mode_baca(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas, 'selesai');

        $ibu = $this->buatIbu($posyandu);
        $balita = $this->buatBalita($ibu, $kelas);

        $this->catatKehadiran($sesi, $balita);

        NilaiTes::create([
            'sesi_kelas_id' => $sesi->id,
            'ibu_wali_id' => $ibu->id,
            'pretest' => 60,
            'posttest' => 85,
        ]);

        $response = $this->actingAs($kader)
            ->get(route('kader.nilai.edit', [
                'sesi' => $sesi,
                'jenis' => 'pre',
            ]));

        $response->assertOk()
            ->assertSee($ibu->nama)
            ->assertSee('60,00')
            ->assertDontSee('Simpan Pre-test');
    }
}
