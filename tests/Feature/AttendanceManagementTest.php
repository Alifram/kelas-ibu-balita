<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Kelas;
use App\Models\Kehadiran;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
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
        User $kader
    ): Kelas {
        return Kelas::create([
            'nama' => 'Kelas Balita Melati',
            'kelompok_usia' => '0-12',
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);
    }

    private function buatSesi(
        Kelas $kelas,
        string $status = 'berlangsung'
    ): SesiKelas {
        return SesiKelas::create([
            'kelas_id' => $kelas->id,
            'pertemuan_ke' => 1,
            'topik' => 'Pemeriksaan kesehatan balita',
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

    private function dataKehadiran(array $balitaIds): array
    {
        $data = [];

        foreach ($balitaIds as $id) {
            $data[$id] = [
                'status' => 'hadir',
                'catatan' => null,
            ];
        }

        return ['kehadiran' => $data];
    }

    public function test_kader_dapat_mencatat_kehadiran_seluruh_peserta(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $balitaPertama = $this->buatBalita(
            $posyandu,
            $kelas,
            'Anak Pertama'
        );

        $balitaKedua = $this->buatBalita(
            $posyandu,
            $kelas,
            'Anak Kedua'
        );

        $data = [
            'kehadiran' => [
                $balitaPertama->id => [
                    'status' => 'hadir',
                    'catatan' => 'Hadir tepat waktu',
                ],
                $balitaKedua->id => [
                    'status' => 'sakit',
                    'catatan' => 'Sedang sakit',
                ],
            ],
        ];

        $response = $this->actingAs($kader)
            ->post(route('kader.sesi.kehadiran.store', $sesi), $data);

        $response->assertRedirect(route('kader.sesi.show', $sesi))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kehadiran', [
            'sesi_kelas_id' => $sesi->id,
            'balita_id' => $balitaPertama->id,
            'status' => 'hadir',
            'catatan' => 'Hadir tepat waktu',
        ]);

        $this->assertDatabaseHas('kehadiran', [
            'sesi_kelas_id' => $sesi->id,
            'balita_id' => $balitaKedua->id,
            'status' => 'sakit',
            'catatan' => 'Sedang sakit',
        ]);

        $this->assertDatabaseCount('kehadiran', 2);
    }

    public function test_kader_dapat_memperbarui_kehadiran_yang_sudah_dicatat(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $balita = $this->buatBalita($posyandu, $kelas);

        Kehadiran::create([
            'sesi_kelas_id' => $sesi->id,
            'balita_id' => $balita->id,
            'status' => 'hadir',
            'catatan' => 'Catatan awal',
        ]);

        $response = $this->actingAs($kader)
            ->post(
                route('kader.sesi.kehadiran.store', $sesi),
                [
                    'kehadiran' => [
                        $balita->id => [
                            'status' => 'izin',
                            'catatan' => 'Izin keluarga',
                        ],
                    ],
                ]
            );

        $response->assertRedirect(route('kader.sesi.show', $sesi));

        $this->assertDatabaseHas('kehadiran', [
            'sesi_kelas_id' => $sesi->id,
            'balita_id' => $balita->id,
            'status' => 'izin',
            'catatan' => 'Izin keluarga',
        ]);

        $this->assertDatabaseCount('kehadiran', 1);
    }

    public function test_kader_tidak_dapat_mencatat_kehadiran_sesi_kader_lain(): void
    {
        $posyandu = $this->buatPosyandu();

        $kaderPertama = $this->buatKader($posyandu);
        $kaderKedua = $this->buatKader($posyandu);

        $kelasKedua = $this->buatKelas($posyandu, $kaderKedua);
        $sesi = $this->buatSesi($kelasKedua);

        $balita = $this->buatBalita($posyandu, $kelasKedua);

        $response = $this->actingAs($kaderPertama)
            ->post(
                route('kader.sesi.kehadiran.store', $sesi),
                $this->dataKehadiran([$balita->id])
            );

        $response->assertForbidden();

        $this->assertDatabaseCount('kehadiran', 0);
    }

    public function test_kehadiran_hanya_dapat_dicatat_saat_sesi_berlangsung(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $balita = $this->buatBalita($posyandu, $kelas);

        foreach (['terjadwal', 'selesai', 'dibatalkan'] as $status) {
            $sesi = $this->buatSesi($kelas, $status);

            $response = $this->actingAs($kader)
                ->post(
                    route('kader.sesi.kehadiran.store', $sesi),
                    $this->dataKehadiran([$balita->id])
                );

            $response->assertRedirect()
                ->assertSessionHas('error');
        }

        $this->assertDatabaseCount('kehadiran', 0);
    }

    public function test_kader_tidak_dapat_mencatat_balita_dari_kelas_lain(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);

        $kelasPertama = $this->buatKelas($posyandu, $kader);
        $kelasKedua = Kelas::create([
            'nama' => 'Kelas Balita Mawar',
            'kelompok_usia' => '0-12',
            'posyandu_id' => $posyandu->id,
            'kader_id' => $kader->id,
            'kapasitas' => 20,
            'status' => 'aktif',
        ]);

        $sesi = $this->buatSesi($kelasPertama);
        $balitaLuar = $this->buatBalita(
            $posyandu,
            $kelasKedua,
            'Balita Kelas Lain'
        );

        $response = $this->actingAs($kader)
            ->post(
                route('kader.sesi.kehadiran.store', $sesi),
                $this->dataKehadiran([$balitaLuar->id])
            );

        $response->assertSessionHasErrors('kehadiran');

        $this->assertDatabaseCount('kehadiran', 0);
    }

    public function test_kader_wajib_mengisi_kehadiran_seluruh_peserta(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $balitaPertama = $this->buatBalita($posyandu, $kelas, 'Anak Pertama');
        $this->buatBalita($posyandu, $kelas, 'Anak Kedua');

        $response = $this->actingAs($kader)
            ->post(
                route('kader.sesi.kehadiran.store', $sesi),
                $this->dataKehadiran([$balitaPertama->id])
            );

        $response->assertSessionHasErrors('kehadiran');

        $this->assertDatabaseCount('kehadiran', 0);
    }

    public function test_validasi_menolak_status_kehadiran_yang_tidak_valid(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);
        $balita = $this->buatBalita($posyandu, $kelas);

        $response = $this->actingAs($kader)
            ->post(
                route('kader.sesi.kehadiran.store', $sesi),
                [
                    'kehadiran' => [
                        $balita->id => [
                            'status' => 'tidak_valid',
                            'catatan' => null,
                        ],
                    ],
                ]
            );

        $response->assertSessionHasErrors(
            'kehadiran.' . $balita->id . '.status'
        );

        $this->assertDatabaseCount('kehadiran', 0);
    }

    public function test_validasi_menolak_catatan_lebih_dari_seribu_karakter(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);
        $balita = $this->buatBalita($posyandu, $kelas);

        $response = $this->actingAs($kader)
            ->post(
                route('kader.sesi.kehadiran.store', $sesi),
                [
                    'kehadiran' => [
                        $balita->id => [
                            'status' => 'hadir',
                            'catatan' => str_repeat('A', 1001),
                        ],
                    ],
                ]
            );

        $response->assertSessionHasErrors(
            'kehadiran.' . $balita->id . '.catatan'
        );

        $this->assertDatabaseCount('kehadiran', 0);
    }

    public function test_halaman_sesi_menampilkan_form_kehadiran_saat_berlangsung(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);

        $this->buatBalita($posyandu, $kelas);

        $response = $this->actingAs($kader)
            ->get(route('kader.sesi.show', $sesi));

        $response->assertOk()
            ->assertSee('Pencatatan Kehadiran')
            ->assertSee('Simpan Kehadiran');
    }

    public function test_halaman_sesi_selesai_hanya_menampilkan_kehadiran(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas, 'selesai');

        $this->buatBalita($posyandu, $kelas);

        $response = $this->actingAs($kader)
            ->get(route('kader.sesi.show', $sesi));

        $response->assertOk()
            ->assertSee('Pencatatan Kehadiran')
            ->assertSee('Belum dicatat')
            ->assertDontSee('Simpan Kehadiran');
    }

    public function test_kader_hanya_melihat_daftar_sesi_miliknya(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $kelasSendiri = $this->buatKelas($posyandu, $kader);
        $sesiSendiri = $this->buatSesi($kelasSendiri);

        $posyanduLain = $this->buatPosyandu('Posyandu Mawar');
        $kaderLain = $this->buatKader($posyanduLain);
        $kelasLain = $this->buatKelas($posyanduLain, $kaderLain);
        $kelasLain->update(['nama' => 'Kelas Rahasia']);
        $this->buatSesi($kelasLain);

        $response = $this->actingAs($kader)
            ->get(route('kader.kehadiran.index'));

        $response->assertOk()
            ->assertSee('Kelas Balita Melati')
            ->assertDontSee('Kelas Rahasia');
    }

    public function test_daftar_kehadiran_hanya_menampilkan_sesi_berlangsung_dan_selesai(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);

        $this->buatSesi($kelas, 'berlangsung');
        $this->buatSesi($kelas, 'selesai');
        $this->buatSesi($kelas, 'terjadwal');
        $this->buatSesi($kelas, 'dibatalkan');

        $response = $this->actingAs($kader)
            ->get(route('kader.kehadiran.index'));

        $response->assertOk()
            ->assertSee('Daftar sesi kelas')
            ->assertSee('Catat Kehadiran')
            ->assertDontSee('Belum ada sesi berlangsung atau selesai.');
    }

    public function test_kader_tanpa_hak_akses_kehadiran_ditolak(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);

        $kader->forceFill([
            'hak_akses' => ['nilai'],
        ])->save();

        $response = $this->actingAs($kader)
            ->get(route('kader.kehadiran.index'));

        $response->assertForbidden();
    }

    public function test_kader_tanpa_hak_akses_kehadiran_tidak_dapat_menyimpan_kehadiran(): void
    {
        $posyandu = $this->buatPosyandu();
        $kader = $this->buatKader($posyandu);
        $kelas = $this->buatKelas($posyandu, $kader);
        $sesi = $this->buatSesi($kelas);
        $balita = $this->buatBalita($posyandu, $kelas);

        $kader->forceFill([
            'hak_akses' => ['nilai'],
        ])->save();

        $response = $this->actingAs($kader)
            ->post(
                route('kader.sesi.kehadiran.store', $sesi),
                $this->dataKehadiran([$balita->id])
            );

        $response->assertForbidden();

        $this->assertDatabaseCount('kehadiran', 0);
    }
}
