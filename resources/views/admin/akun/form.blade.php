@extends('layouts.app')

@section('title', $akun->exists ? 'Ubah Akun' : 'Tambah Akun Kader')
@section('subtitle', $akun->exists ? 'Perbarui informasi akun '.$akun->name : 'Buat akun Kader Posyandu baru')

@section('content')
    <div class="card">
        @if ($errors->any())
            <div class="alert alert-danger" style="margin-bottom: 18px;">
                <strong>Data belum dapat disimpan. Periksa kembali isian berikut:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ $akun->exists
                ? route('admin.akun.update', $akun)
                : route('admin.akun.store') }}"
        >
            @csrf

            @if ($akun->exists)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="field">
                    <label for="name">Nama lengkap *</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $akun->name) }}"
                        maxlength="100"
                        required
                        class="@error('name') is-invalid @enderror"
                    >
                    @error('name')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="email">Email / Username Login *</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $akun->email) }}"
                        maxlength="100"
                        required
                        class="@error('email') is-invalid @enderror"
                    >
                    @error('email')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="phone">Nomor HP</label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="{{ old('phone', $akun->phone) }}"
                        maxlength="20"
                        placeholder="Contoh: 081234567890"
                        class="@error('phone') is-invalid @enderror"
                    >
                    @error('phone')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                @if ($akun->isKader())
                    <div class="field">
                        <label for="posyandu_id">Posyandu *</label>
                        <select
                            id="posyandu_id"
                            name="posyandu_id"
                            required
                            class="@error('posyandu_id') is-invalid @enderror"
                        >
                            <option value="">Pilih Posyandu</option>
                            @foreach ($posyandu as $p)
                                <option
                                    value="{{ $p->id }}"
                                    @selected((string) old('posyandu_id', $akun->posyandu_id) === (string) $p->id)
                                >
                                    {{ $p->nama }} - {{ $p->desa }}
                                </option>
                            @endforeach
                        </select>
                        @error('posyandu_id')
                            <span class="error">{{ $message }}</span>
                        @enderror
                    </div>
                @endif

                <div class="field">
                    <label for="status">Status Akun *</label>
                    <select
                        id="status"
                        name="status"
                        required
                        class="@error('status') is-invalid @enderror"
                    >
                        @foreach (\App\Models\User::STATUS_LABEL as $key => $label)
                            @if ($akun->exists || in_array($key, ['aktif', 'menunggu'], true))
                                <option
                                    value="{{ $key }}"
                                    @selected(old('status', $akun->status) === $key)
                                >
                                    {{ $label }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                    @error('status')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">
                        {{ $akun->exists ? 'Password Baru' : 'Password Sementara *' }}
                    </label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="12"
                        autocomplete="new-password"
                        class="@error('password') is-invalid @enderror"
                        {{ $akun->exists ? '' : 'required' }}
                    >
                    @error('password')
                        <span class="error">{{ $message }}</span>
                    @enderror
                    <span class="hint">
                        Minimal 12 karakter.
                        {{ $akun->exists ? 'Kosongkan jika tidak ingin mengganti password.' : 'Kader wajib mengganti password saat login pertama.' }}
                    </span>
                </div>

                @if ($akun->isKader())
                    <div class="field full">
                        <label>Hak Akses Modul</label>
                        <span class="hint">
                            Pilih modul yang boleh diakses oleh Kader. Hilangkan semua centang jika tidak memberikan akses modul.
                        </span>

                        <div class="checks" style="margin-top: 10px;">
                            @foreach (\App\Models\User::HAK_AKSES as $key => $label)
                                <label>
                                    <input
                                        type="checkbox"
                                        name="hak_akses[]"
                                        value="{{ $key }}"
                                        @checked(in_array(
                                            $key,
                                            old('hak_akses', $akun->hak_akses ?? []),
                                            true
                                        ))
                                    >
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        @error('hak_akses')
                            <span class="error">{{ $message }}</span>
                        @enderror
                        @error('hak_akses.*')
                            <span class="error">{{ $message }}</span>
                        @enderror
                    </div>
                @endif
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.akun.index') }}" class="btn btn-outline">
                    Batal
                </a>

                <button type="submit" class="btn btn-primary">
                    {{ $akun->exists ? 'Simpan Perubahan' : 'Buat Akun Kader' }}
                </button>
            </div>
        </form>
    </div>
@endsection