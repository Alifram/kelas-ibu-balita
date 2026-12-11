@extends('layouts.app')

@section('title', $posyandu->exists ? 'Ubah Posyandu' : 'Tambah Posyandu')
@section('subtitle', $posyandu->exists ? 'Perbarui informasi '.$posyandu->nama : 'Tambah Posyandu binaan baru')

@section('content')
    <div class="card">
        @if ($errors->any())
            <div class="alert alert-danger" style="margin-bottom: 18px;">
                <strong>Data belum dapat disimpan.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ $posyandu->exists
                ? route('admin.posyandu.update', $posyandu)
                : route('admin.posyandu.store') }}"
        >
            @csrf

            @if ($posyandu->exists)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="field">
                    <label for="nama">Nama Posyandu *</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        value="{{ old('nama', $posyandu->nama) }}"
                        class="@error('nama') is-invalid @enderror"
                        maxlength="100"
                        required
                    >
                    @error('nama')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="desa">Desa *</label>
                    <select
                        id="desa"
                        name="desa"
                        class="@error('desa') is-invalid @enderror"
                        required
                    >
                        <option value="">Pilih desa</option>
                        @foreach (\App\Models\Posyandu::DESA as $d)
                            <option
                                value="{{ $d }}"
                                @selected(old('desa', $posyandu->desa) === $d)
                            >
                                {{ $d }}
                            </option>
                        @endforeach
                    </select>
                    @error('desa')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field full">
                    <label for="alamat">Alamat *</label>
                    <textarea
                        id="alamat"
                        name="alamat"
                        maxlength="255"
                        required
                        class="@error('alamat') is-invalid @enderror"
                    >{{ old('alamat', $posyandu->alamat) }}</textarea>
                    @error('alamat')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="ketua">Ketua Posyandu</label>
                    <input
                        type="text"
                        id="ketua"
                        name="ketua"
                        value="{{ old('ketua', $posyandu->ketua) }}"
                        maxlength="100"
                    >
                    @error('ketua')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="no_hp">Nomor HP</label>
                    <input
                        type="text"
                        id="no_hp"
                        name="no_hp"
                        value="{{ old('no_hp', $posyandu->no_hp) }}"
                        maxlength="20"
                        placeholder="Contoh: 081234567890"
                        class="@error('no_hp') is-invalid @enderror"
                    >
                    @error('no_hp')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field full">
                    <label for="jadwal_pelayanan">Jadwal pelayanan</label>
                    <input
                        type="text"
                        id="jadwal_pelayanan"
                        name="jadwal_pelayanan"
                        value="{{ old('jadwal_pelayanan', $posyandu->jadwal_pelayanan) }}"
                        maxlength="150"
                        placeholder="Contoh: Setiap tanggal 10"
                    >
                    @error('jadwal_pelayanan')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-actions">
                <a
                    href="{{ $posyandu->exists
                        ? route('admin.posyandu.show', $posyandu)
                        : route('admin.posyandu.index') }}"
                    class="btn btn-outline"
                >
                    Batal
                </a>

                <button type="submit" class="btn btn-primary">
                    Simpan
                </button>
            </div>
        </form>
    </div>
@endsection