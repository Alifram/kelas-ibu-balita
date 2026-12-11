@extends('layouts.auth')

@section('title', 'Ganti Password')

@section('content')
    <h2>Ganti Password</h2>

    <p class="small muted">
        Demi keamanan akun, silakan buat password baru sebelum melanjutkan.
    </p>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')

        <div class="field">
            <label for="current_password">Password sementara</label>
            <input
                type="password"
                id="current_password"
                name="current_password"
                placeholder="Masukkan password saat ini"
                autocomplete="current-password"
                required
            >
            @error('current_password')
                <span class="error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="password">Password baru</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Minimal 12 karakter"
                autocomplete="new-password"
                required
            >
            @error('password')
                <span class="error">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Konfirmasi password baru</label>
            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                placeholder="Ulangi password baru"
                autocomplete="new-password"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary">
            Simpan Password Baru
        </button>
    </form>
@endsection
