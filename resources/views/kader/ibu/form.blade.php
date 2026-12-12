@extends('layouts.app')

@section('title', $ibu->exists ? 'Edit Data Ibu/Wali' : 'Tambah Ibu/Wali')
@section('subtitle', $ibu->exists ? 'Perbarui biodata dan akun Ibu/Wali' : 'Daftarkan biodata dan buat akun login Ibu/Wali')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $ibu->exists ? 'Formulir Edit Ibu/Wali' : 'Formulir Ibu/Wali Baru' }}</h2>
                <p class="muted">Pastikan data yang dimasukkan sesuai dengan identitas sebenarnya.</p>
            </div>

            <a href="{{ route('kader.ibu.index') }}" class="btn btn-outline">
                Kembali
            </a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger mb">
                <strong>Data belum dapat disimpan.</strong>
                <p>Periksa kembali beberapa isian berikut:</p>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ $ibu->exists ? route('kader.ibu.update', $ibu) : route('kader.ibu.store') }}"
            method="POST"
        >
            @csrf

            @if($ibu->exists)
                @method('PUT')
            @endif

            <h3 class="mb">A. Biodata Ibu/Wali</h3>

            <div class="form-grid">
                <div class="field">
                    <label for="nama">Nama lengkap *</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        value="{{ old('nama', $ibu->nama) }}"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="field">
                    <label for="nik">NIK *</label>
                    <input
                        type="text"
                        id="nik"
                        name="nik"
                        value="{{ old('nik', $ibu->nik) }}"
                        inputmode="numeric"
                        maxlength="16"
                        minlength="16"
                        pattern="[0-9]{16}"
                        required
                    >
                    <small class="muted">NIK harus terdiri dari tepat 16 digit angka.</small>
                </div>

                <div class="field">
                    <label for="tempat_lahir">Tempat lahir</label>
                    <input
                        type="text"
                        id="tempat_lahir"
                        name="tempat_lahir"
                        value="{{ old('tempat_lahir', $ibu->tempat_lahir) }}"
                        maxlength="100"
                    >
                </div>

                <div class="field">
                    <label for="tanggal_lahir">Tanggal lahir</label>
                    <input
                        type="date"
                        id="tanggal_lahir"
                        name="tanggal_lahir"
                        value="{{ old('tanggal_lahir', $ibu->tanggal_lahir?->format('Y-m-d')) }}"
                        max="{{ now()->subDay()->format('Y-m-d') }}"
                    >
                </div>

                <div class="field">
                    <label for="hubungan">Hubungan dengan Balita *</label>
                    <select id="hubungan" name="hubungan" required>
                        @foreach(['Ibu kandung', 'Ayah', 'Nenek', 'Wali lainnya'] as $hubungan)
                            <option
                                value="{{ $hubungan }}"
                                @selected(old('hubungan', $ibu->hubungan) === $hubungan)
                            >
                                {{ $hubungan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="no_hp">Nomor HP *</label>
                    <input
                        type="text"
                        id="no_hp"
                        name="no_hp"
                        value="{{ old('no_hp', $ibu->no_hp) }}"
                        maxlength="20"
                        required
                    >
                </div>

                <div class="field">
                    <label for="email">Email untuk login *</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $ibu->email) }}"
                        maxlength="100"
                        required
                    >
                    <small class="muted">Email harus unik dan digunakan untuk masuk ke aplikasi.</small>
                </div>

                <div class="field">
                    <label for="alamat">Alamat lengkap *</label>
                    <textarea
                        id="alamat"
                        name="alamat"
                        rows="3"
                        required
                    >{{ old('alamat', $ibu->alamat) }}</textarea>
                </div>
            </div>

            <div class="divider"></div>

            <h3 class="mb">
                B. {{ $ibu->exists ? 'Pengaturan Akun' : 'Pembuatan Akun Login' }}
            </h3>

            @if(!$ibu->exists)
                <div class="alert alert-warn mb">
                    Buat password sementara untuk akun Ibu/Wali. Setelah login pertama kali, pengguna wajib mengganti password.
                </div>
            @elseif($ibu->user)
                <div class="alert alert-success mb">
                    Akun login sudah terhubung dengan profil ini.
                    <p class="small">
                        Status akun:
                        <strong>{{ ucfirst($ibu->user->status) }}</strong>
                    </p>
                    <p class="small">
                        Kosongkan password jika tidak ingin menggantinya.
                    </p>
                </div>
            @else
                <div class="alert alert-warn mb">
                    Profil ini belum memiliki akun login. Isi password sementara untuk membuat akun.
                </div>
            @endif

            <div class="form-grid">
                <div class="field">
                    <label for="password">
                        {{ $ibu->exists ? 'Password baru (opsional jika akun sudah ada)' : 'Password sementara *' }}
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="12"
                        autocomplete="new-password"
                        {{ (!$ibu->exists || !$ibu->user) ? 'required' : '' }}
                    >

                    <small class="muted">
                        Minimal 12 karakter.
                        @if($ibu->exists && $ibu->user)
                            Kosongkan jika tidak ingin mereset password.
                        @endif
                    </small>
                </div>
            </div>

            <div class="toolbar mt">
                <button type="submit" class="btn btn-primary">
                    {{ $ibu->exists ? 'Simpan Perubahan' : 'Simpan Ibu/Wali' }}
                </button>

                <a href="{{ route('kader.ibu.index') }}" class="btn btn-outline">
                    Batal
                </a>
            </div>
        </form>
    </div>

    @if($ibu->exists && $ibu->balita->isNotEmpty())
        <div class="card mt">
            <div class="card-head">
                <div>
                    <h2>Balita Terdaftar</h2>
                    <p class="muted">Daftar Balita yang terhubung dengan profil Ibu/Wali ini.</p>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Balita</th>
                            <th>Jenis Kelamin</th>
                            <th>Tanggal Lahir</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($ibu->balita as $balita)
                            <tr>
                                <td>{{ $balita->nama }}</td>
                                <td>{{ $balita->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                                <td>{{ $balita->tanggal_lahir?->translatedFormat('d F Y') ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $balita->aktif ? 'badge-solid' : 'badge-muted' }}">
                                        {{ $balita->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
