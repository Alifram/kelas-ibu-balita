@extends('layouts.app')

@section('title', 'Profil Saya')
@section('subtitle', 'Lihat dan perbarui informasi akun Anda')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Informasi Profil</h2>
                <p class="muted">Pastikan informasi kontak Anda selalu benar dan terbaru.</p>
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger mb">
                <strong>Profil belum dapat diperbarui.</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('profil.update') }}" method="POST">
            @csrf
            @method('PUT')

            <h3 class="mb">A. Informasi Akun</h3>

            <div class="form-grid">
                <div class="field">
                    <label for="name">Nama lengkap *</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        maxlength="255"
                        required
                    >
                    @error('name')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label for="email">Email *</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        maxlength="255"
                        required
                    >
                    @error('email')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label for="phone">Nomor HP</label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="{{ old('phone', $user->phone) }}"
                        maxlength="20"
                        inputmode="tel"
                        placeholder="Contoh: 081234567890"
                    >
                    @error('phone')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label for="address">Alamat</label>
                    <textarea
                        id="address"
                        name="address"
                        rows="3"
                        maxlength="255"
                    >{{ old('address', $user->address) }}</textarea>
                    @error('address')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <h3 class="mb">B. Informasi Keanggotaan</h3>

            <div class="form-grid">
                <div class="field">
                    <label>Peran</label>
                    <input
                        type="text"
                        value="{{ $user->isIbu() ? 'Ibu/Wali' : 'Kader Posyandu' }}"
                        disabled
                    >
                </div>

                <div class="field">
                    <label>Posyandu</label>
                    <input
                        type="text"
                        value="{{ $user->isIbu()
                            ? ($user->ibuWali?->posyandu?->nama ?? '-')
                            : ($user->posyandu?->nama ?? '-') }}"
                        disabled
                    >
                    <small class="muted">Informasi Posyandu dikelola oleh Admin Puskesmas.</small>
                </div>
            </div>

            <div class="mt">
                <button type="submit" class="btn btn-primary">
                    Simpan Perubahan
                </button>

                <a href="{{ route('password.edit') }}" class="btn btn-outline">
                    Ganti Password
                </a>
            </div>
        </form>
    </div>
@endsection