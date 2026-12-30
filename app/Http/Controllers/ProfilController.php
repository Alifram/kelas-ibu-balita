<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load([
            'posyandu',
            'ibuWali.posyandu',
        ]);

        return view('profil.edit', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s]{8,20}$/',
            ],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'phone.regex' => 'Format nomor HP harus terdiri dari 8-20 karakter angka atau tanda +, -, dan spasi.',
        ]);

        if ($user->isIbu() && !$user->ibuWali) {
            abort(404, 'Data Ibu/Wali tidak ditemukan.');
        }

        DB::transaction(function () use ($user, $data) {
            $user->update($data);

            if ($user->isIbu()) {
                $user->ibuWali->update([
                    'nama' => $data['name'],
                    'email' => $data['email'],
                    'no_hp' => $data['phone'] ?? null,
                    'alamat' => $data['address'] ?? null,
                ]);
            }
        });

        return redirect()
            ->route('profil.edit')
            ->with('success', 'Profil berhasil diperbarui.');
    }
}