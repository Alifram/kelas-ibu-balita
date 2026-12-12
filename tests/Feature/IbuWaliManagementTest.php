<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\IbuWali;
use App\Models\Posyandu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IbuWaliManagementTest extends TestCase
{
    use RefreshDatabase;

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

    private function dataIbu(array $tambahan = []): array
    {
        return array_merge([
            'nik' => '3301234567890001',
            'nama' => 'Ibu Contoh',
            'email' => 'ibu.contoh@example.com',
            'tempat_lahir' => 'Purwokerto',
            'tanggal_lahir' => '1995-05-10',
            'hubungan' => 'Ibu kandung',
            'no_hp' => '081234567890',
            'alamat' => 'Desa Sumbang',
            'password' => 'PasswordSementara123',
        ], $tambahan);
    }

    public function test_kader_hanya_melihat_ibu_wali_dari_posyandunya(): void
    {
        $posyanduA = $this->buatPosyandu('Posyandu Melati');
        $posyanduB = $this->buatPosyandu('Posyandu Mawar');

        $kader = $this->buatKader($posyanduA);

        IbuWali::create([
            'nik' => '3301234567890001',
            'nama' => 'Ibu Posyandu Melati',
            'posyandu_id' => $posyanduA->id,
        ]);

        IbuWali::create([
            'nik' => '3301234567890002',
            'nama' => 'Ibu Posyandu Mawar',
            'posyandu_id' => $posyanduB->id,
        ]);

        $response = $this->actingAs($kader)
            ->get(route('kader.ibu.index'));

        $response->assertOk()
            ->assertSee('Ibu Posyandu Melati')
            ->assertDontSee('Ibu Posyandu Mawar');
    }

    public function test_kader_dapat_membuat_profil_dan_akun_ibu_wali_sekaligus(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $response = $this->actingAs($kader)
            ->post(route('kader.ibu.store'), $this->dataIbu());

        $response->assertRedirect(route('kader.ibu.index'))
            ->assertSessionHas('success');

        $ibu = IbuWali::where('nik', '3301234567890001')->firstOrFail();

        $this->assertDatabaseHas('users', [
            'ibu_wali_id' => $ibu->id,
            'name' => 'Ibu Contoh',
            'email' => 'ibu.contoh@example.com',
            'role' => 'ibu',
            'status' => 'aktif',
            'must_change_password' => true,
        ]);

        $this->assertSame($posyandu->id, $ibu->posyandu_id);
        $this->assertNotNull($ibu->user);
        $this->assertTrue(
            Hash::check('PasswordSementara123', $ibu->user->password)
        );
    }

    public function test_validasi_menolak_nik_yang_tidak_berjumlah_16_digit(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $response = $this->actingAs($kader)
            ->post(
                route('kader.ibu.store'),
                $this->dataIbu(['nik' => '12345'])
            );

        $response->assertSessionHasErrors('nik');

        $this->assertDatabaseMissing('ibu_wali', [
            'nik' => '12345',
        ]);
    }

    public function test_validasi_menolak_email_yang_sudah_digunakan(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        User::factory()->create([
            'email' => 'sudah.dipakai@example.com',
        ]);

        $response = $this->actingAs($kader)
            ->post(
                route('kader.ibu.store'),
                $this->dataIbu([
                    'email' => 'sudah.dipakai@example.com',
                ])
            );

        $response->assertSessionHasErrors('email');
    }

    public function test_nik_yang_sudah_terdaftar_di_posyandu_yang_sama_diarahkan_ke_edit(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $ibu = IbuWali::create([
            'nik' => '3301234567890001',
            'nama' => 'Ibu Lama',
            'posyandu_id' => $posyandu->id,
        ]);

        $response = $this->actingAs($kader)
            ->post(route('kader.ibu.store'), $this->dataIbu());

        $response->assertRedirect(route('kader.ibu.edit', $ibu))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('ibu_wali', 1);
    }

    public function test_kader_tidak_dapat_mengubah_data_milik_posyandu_lain(): void
    {
        $posyanduA = $this->buatPosyandu('Posyandu Melati');
        $posyanduB = $this->buatPosyandu('Posyandu Mawar');

        $kader = $this->buatKader($posyanduA);

        $ibu = IbuWali::create([
            'nik' => '3301234567890002',
            'nama' => 'Ibu Posyandu Mawar',
            'posyandu_id' => $posyanduB->id,
        ]);

        $response = $this->actingAs($kader)
            ->get(route('kader.ibu.edit', $ibu));

        $response->assertForbidden();
    }

    public function test_ibu_wali_tanpa_balita_dapat_dihapus_bersama_akunnya(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $this->actingAs($kader)
            ->post(route('kader.ibu.store'), $this->dataIbu());

        $ibu = IbuWali::where('nik', '3301234567890001')->firstOrFail();
        $userId = $ibu->user->id;

        $response = $this->actingAs($kader)
            ->delete(route('kader.ibu.destroy', $ibu));

        $response->assertRedirect(route('kader.ibu.index'));

        $this->assertDatabaseMissing('ibu_wali', ['id' => $ibu->id]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    public function test_ibu_wali_yang_memiliki_balita_dinonaktifkan_bukan_dihapus(): void
    {
        $posyandu = $this->buatPosyandu('Posyandu Melati');
        $kader = $this->buatKader($posyandu);

        $this->actingAs($kader)
            ->post(route('kader.ibu.store'), $this->dataIbu());

        $ibu = IbuWali::where('nik', '3301234567890001')->firstOrFail();

        Balita::create([
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Balita Contoh',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2024-01-15',
        ]);

        $response = $this->actingAs($kader)
            ->delete(route('kader.ibu.destroy', $ibu));

        $response->assertRedirect(route('kader.ibu.index'));

        $this->assertDatabaseHas('ibu_wali', [
            'id' => $ibu->id,
            'aktif' => false,
        ]);

        $this->assertDatabaseHas('users', [
            'ibu_wali_id' => $ibu->id,
            'status' => 'nonaktif',
        ]);

        $this->assertDatabaseHas('balita', [
            'ibu_wali_id' => $ibu->id,
            'nama' => 'Balita Contoh',
        ]);
    }
}