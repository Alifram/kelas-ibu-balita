<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\IbuWali;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class IbuWaliController extends Controller
{
    private function posyanduId(Request $request): int
    {
        return $request->user()->posyandu_id
            ?? abort(403, 'Anda belum ditempatkan di Posyandu.');
    }

    private function pastikanMilikPosyandu(
        Request $request,
        IbuWali $ibu
    ): void {
        abort_unless(
            (int) $ibu->posyandu_id === $this->posyanduId($request),
            403
        );
    }

    public function index(Request $request): View
    {
        $ibu = IbuWali::with('user')
            ->withCount('balita')
            ->where('posyandu_id', $this->posyanduId($request))
            ->when($request->filled('q'), function ($query) use ($request) {
                $cari = $request->string('q')->toString();

                $query->where(function ($subquery) use ($cari) {
                    $subquery->where('nama', 'like', "%{$cari}%")
                        ->orWhere('nik', 'like', "%{$cari}%");
                });
            })
            ->orderByDesc('aktif')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('kader.ibu.index', compact('ibu'));
    }

    public function create(Request $request): View
    {
        $this->posyanduId($request);

        return view('kader.ibu.form', [
            'ibu' => new IbuWali([
                'hubungan' => 'Ibu kandung',
                'aktif' => true,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $posyanduId = $this->posyanduId($request);

        $lama = IbuWali::where('nik', $request->input('nik'))
            ->where('posyandu_id', $posyanduId)
            ->first();

        if ($lama) {
            return redirect()
                ->route('kader.ibu.edit', $lama)
                ->with(
                    'error',
                    'NIK sudah terdaftar atas nama '.$lama->nama.'. Tambahkan Balita ke data tersebut.'
                );
        }

        $data = $request->validate([
            'nik' => ['required', 'digits:16', 'unique:ibu_wali,nik'],
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'hubungan' => [
                'required',
                Rule::in(['Ibu kandung', 'Ayah', 'Nenek', 'Wali lainnya']),
            ],
            'no_hp' => ['required', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'alamat' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', Password::min(12)],
        ], [
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit.',
            'nik.unique' => 'NIK sudah terdaftar dalam sistem.',
            'email.required' => 'Email diperlukan untuk akun login Ibu/Wali.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'no_hp.regex' => 'Format nomor HP harus terdiri dari 8-20 karakter angka atau tanda +, -, dan spasi.',
            'password.required' => 'Password sementara wajib diisi.',
            'password.min' => 'Password sementara minimal 12 karakter.',
        ]);

        DB::transaction(function () use ($data, $posyanduId) {
            $ibu = IbuWali::create([
                'nik' => $data['nik'],
                'nama' => $data['nama'],
                'email' => $data['email'],
                'tempat_lahir' => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'hubungan' => $data['hubungan'],
                'no_hp' => $data['no_hp'],
                'alamat' => $data['alamat'],
                'posyandu_id' => $posyanduId,
                'aktif' => true,
            ]);

            $ibu->user()->create([
                'name' => $data['nama'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'ibu',
                'status' => 'aktif',
                'phone' => $data['no_hp'],
                'address' => $data['alamat'],
                'must_change_password' => true,
            ]);
        });

        return redirect()
            ->route('kader.ibu.index')
            ->with(
                'success',
                'Profil dan akun Ibu/Wali berhasil dibuat. Modul pengisian data Balita akan dilanjutkan pada tahap berikutnya.'
            );
    }

    public function show(
        Request $request,
        IbuWali $ibu
    ): RedirectResponse {
        $this->pastikanMilikPosyandu($request, $ibu);

        return redirect()->route('kader.ibu.edit', $ibu);
    }

    public function edit(Request $request, IbuWali $ibu): View
    {
        $this->pastikanMilikPosyandu($request, $ibu);

        $ibu->load(['user', 'balita.kelas']);

        return view('kader.ibu.form', compact('ibu'));
    }

    public function update(
        Request $request,
        IbuWali $ibu
    ): RedirectResponse {
        $this->pastikanMilikPosyandu($request, $ibu);

        $ibu->load('user');
        $akun = $ibu->user;

        $aturanPassword = $akun
            ? ['nullable', 'string', Password::min(12)]
            : ['required', 'string', Password::min(12)];

        $data = $request->validate([
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('ibu_wali', 'nik')->ignore($ibu->id),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($akun?->id),
            ],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'hubungan' => [
                'required',
                Rule::in(['Ibu kandung', 'Ayah', 'Nenek', 'Wali lainnya']),
            ],
            'no_hp' => ['required', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'alamat' => ['required', 'string', 'max:255'],
            'password' => $aturanPassword,
        ], [
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit.',
            'nik.unique' => 'NIK sudah digunakan oleh profil lain.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'no_hp.regex' => 'Format nomor HP harus terdiri dari 8-20 karakter angka atau tanda +, -, dan spasi.',
            'password.required' => 'Password sementara wajib diisi untuk membuat akun Ibu/Wali.',
            'password.min' => 'Password minimal 12 karakter.',
        ]);

        DB::transaction(function () use ($data, $ibu, $akun) {
            $ibu->update([
                'nik' => $data['nik'],
                'nama' => $data['nama'],
                'email' => $data['email'],
                'tempat_lahir' => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'hubungan' => $data['hubungan'],
                'no_hp' => $data['no_hp'],
                'alamat' => $data['alamat'],
            ]);

            $perubahanAkun = [
                'name' => $data['nama'],
                'email' => $data['email'],
                'phone' => $data['no_hp'],
                'address' => $data['alamat'],
            ];

            if (!empty($data['password'])) {
                $perubahanAkun['password'] = $data['password'];
                $perubahanAkun['must_change_password'] = true;
            }

            if ($akun) {
                $akun->update($perubahanAkun);
            } else {
                $perubahanAkun['role'] = 'ibu';
                $perubahanAkun['status'] = 'aktif';
                $perubahanAkun['must_change_password'] = true;

                $ibu->user()->create($perubahanAkun);
            }
        });

        return redirect()
            ->route('kader.ibu.index')
            ->with(
                'success',
                'Data profil dan akun Ibu/Wali berhasil diperbarui.'
            );
    }

    public function destroy(
        Request $request,
        IbuWali $ibu
    ): RedirectResponse {
        $this->pastikanMilikPosyandu($request, $ibu);

        $ibu->load('user');

        try {
            DB::transaction(function () use ($ibu) {
                if ($ibu->balita()->exists()) {
                    $ibu->update(['aktif' => false]);
                    $ibu->user?->update(['status' => 'nonaktif']);

                    return;
                }

                $ibu->user?->delete();
                $ibu->delete();
            });
        } catch (QueryException) {
            return back()->with(
                'error',
                'Data Ibu/Wali masih terhubung dengan riwayat sistem sehingga tidak dapat dihapus.'
            );
        }

        if (!$ibu->exists) {
            return redirect()
                ->route('kader.ibu.index')
                ->with(
                    'success',
                    'Data Ibu/Wali dan akun login berhasil dihapus.'
                );
        }

        return redirect()
            ->route('kader.ibu.index')
            ->with(
                'success',
                'Ibu/Wali memiliki data Balita. Profil dan akun login dinonaktifkan agar riwayat tetap tersimpan.'
            );
    }
}
