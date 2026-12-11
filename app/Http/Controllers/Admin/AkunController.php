<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Posyandu;
use App\Models\SesiKelas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function index(Request $request): View
    {
        $akun = User::with('posyandu')
            ->whereIn('role', ['admin', 'kader'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $cari = $request->string('q')->toString();

                $query->where(function ($subquery) use ($cari) {
                    $subquery->where('name', 'like', "%{$cari}%")
                        ->orWhere('email', 'like', "%{$cari}%");
                });
            })
            ->when(
                $request->filled('status')
                    && in_array($request->input('status'), array_keys(User::STATUS_LABEL), true),
                fn ($query) => $query->where('status', $request->input('status'))
            )
            ->orderByRaw("CASE status WHEN 'menunggu' THEN 0 WHEN 'aktif' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $kader = User::where('role', 'kader');

        return view('admin.akun.index', [
            'akun' => $akun,
            'statistik' => [
                'total' => (clone $kader)->count(),
                'aktif' => (clone $kader)->where('status', 'aktif')->count(),
                'menunggu' => (clone $kader)->where('status', 'menunggu')->count(),
                'nonaktif' => (clone $kader)->where('status', 'nonaktif')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.akun.form', [
            'akun' => new User([
                'role' => 'kader',
                'status' => 'menunggu',
                'hak_akses' => array_keys(User::HAK_AKSES),
            ]),
            'posyandu' => Posyandu::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['nullable', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'posyandu_id' => ['required', 'exists:posyandu,id'],
            'status' => ['required', Rule::in(['aktif', 'menunggu'])],
            'password' => ['required', 'string', Password::min(12)],
            'hak_akses' => ['nullable', 'array'],
            'hak_akses.*' => ['required', Rule::in(array_keys(User::HAK_AKSES))],
        ], [
            'phone.regex' => 'Format nomor HP harus terdiri dari 8-20 karakter angka atau tanda +, -, dan spasi.',
            'password.min' => 'Password awal minimal 12 karakter.',
        ]);

        $data['role'] = 'kader';
        $data['must_change_password'] = true;
        $data['hak_akses'] = $data['hak_akses'] ?? [];

        User::create($data);

        return redirect()
            ->route('admin.akun.index')
            ->with('success', 'Akun kader berhasil ditambahkan. Kader wajib mengganti password saat login pertama.');
    }

    public function show(User $akun): RedirectResponse
    {
        abort_if($akun->isIbu(), 404);

        return redirect()->route('admin.akun.edit', $akun);
    }

    public function edit(User $akun): View
    {
        abort_if($akun->isIbu(), 404);

        return view('admin.akun.form', [
            'akun' => $akun,
            'posyandu' => Posyandu::orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, User $akun): RedirectResponse
    {
        abort_if($akun->isIbu(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($akun->id),
            ],
            'phone' => ['nullable', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'posyandu_id' => [
                Rule::requiredIf($akun->isKader()),
                'nullable',
                'exists:posyandu,id',
            ],
            'status' => ['required', Rule::in(array_keys(User::STATUS_LABEL))],
            'password' => ['nullable', 'string', Password::min(12)],
            'hak_akses' => ['nullable', 'array'],
            'hak_akses.*' => ['required', Rule::in(array_keys(User::HAK_AKSES))],
        ], [
            'phone.regex' => 'Format nomor HP harus terdiri dari 8-20 karakter angka atau tanda +, -, dan spasi.',
            'password.min' => 'Password baru minimal 12 karakter.',
        ]);

        if ($akun->is($request->user()) && $data['status'] !== 'aktif') {
            return back()->withInput()
                ->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if ($akun->isKader() && $data['status'] === 'nonaktif') {
            $masihBerlangsung = SesiKelas::where('status', 'berlangsung')
                ->whereHas('kelas', fn ($query) => $query->where('kader_id', $akun->id))
                ->exists();

            if ($masihBerlangsung) {
                return back()->withInput()->with(
                    'error',
                    'Akun tidak dapat dinonaktifkan karena kader masih memiliki sesi kelas yang sedang berlangsung.'
                );
            }
        }

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['must_change_password'] = true;
        }

        $data['hak_akses'] = $akun->isKader()
            ? ($data['hak_akses'] ?? [])
            : null;

        $akun->update($data);

        return redirect()
            ->route('admin.akun.index')
            ->with('success', "Akun {$akun->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $akun): RedirectResponse
    {
        abort_if($akun->isIbu(), 404);

        if ($akun->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        try {
            $akun->delete();
        } catch (QueryException) {
            return back()->with(
                'error',
                'Akun masih terhubung dengan data kelas. Ubah statusnya menjadi Tidak Aktif.'
            );
        }

        return redirect()
            ->route('admin.akun.index')
            ->with('success', 'Akun berhasil dihapus.');
    }
}