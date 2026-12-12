@extends('layouts.app')

@section('title', $balita->exists ? 'Edit Data Balita' : 'Tambah Balita')
@section('subtitle', $balita->exists ? 'Perbarui biodata Balita' : 'Daftarkan biodata Balita pada Posyandu')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $balita->exists ? 'Formulir Edit Balita' : 'Formulir Balita Baru' }}</h2>
                <p class="muted">
                    Pastikan biodata Balita dan informasi Ibu/Wali sudah benar.
                </p>
            </div>

            <a href="{{ route('kader.balita.index') }}" class="btn btn-outline">
                Kembali
            </a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger mb">
                <strong>Data Balita belum dapat disimpan.</strong>
                <p>Periksa kembali beberapa isian berikut:</p>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ $balita->exists ? route('kader.balita.update', $balita) : route('kader.balita.store') }}"
            method="POST"
        >
            @csrf

            @if($balita->exists)
                @method('PUT')
            @endif

            <h3 class="mb">A. Identitas Balita</h3>

            <div class="form-grid">
                <div class="field">
                    <label for="ibu_wali_id">Ibu/Wali *</label>

                    <select id="ibu_wali_id" name="ibu_wali_id" required>
                        <option value="">Pilih Ibu/Wali</option>

                        @foreach($ibu as $item)
                            <option
                                value="{{ $item->id }}"
                                @selected((string) old('ibu_wali_id', $balita->ibu_wali_id) === (string) $item->id)
                            >
                                {{ $item->nama }} - {{ substr($item->nik, 0, 4) }}********{{ substr($item->nik, -4) }}
                            </option>
                        @endforeach
                    </select>

                    @error('ibu_wali_id')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror

                    @if($ibu->isEmpty())
                        <small class="muted">
                            Belum ada Ibu/Wali aktif. Tambahkan data Ibu/Wali terlebih dahulu.
                        </small>
                    @endif
                </div>

                <div class="field">
                    <label for="nama">Nama lengkap Balita *</label>

                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        value="{{ old('nama', $balita->nama) }}"
                        maxlength="100"
                        required
                    >

                    @error('nama')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label for="nik">NIK Balita</label>

                    <input
                        type="text"
                        id="nik"
                        name="nik"
                        value="{{ old('nik', $balita->nik) }}"
                        inputmode="numeric"
                        maxlength="16"
                        minlength="16"
                        pattern="[0-9]{16}"
                    >

                    <small class="muted">
                        Opsional. Jika diisi, harus terdiri dari tepat 16 digit angka.
                    </small>

                    @error('nik')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label for="jenis_kelamin">Jenis kelamin *</label>

                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="">Pilih jenis kelamin</option>

                        <option
                            value="L"
                            @selected(old('jenis_kelamin', $balita->jenis_kelamin) === 'L')
                        >
                            Laki-laki
                        </option>

                        <option
                            value="P"
                            @selected(old('jenis_kelamin', $balita->jenis_kelamin) === 'P')
                        >
                            Perempuan
                        </option>
                    </select>

                    @error('jenis_kelamin')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label for="tanggal_lahir">Tanggal lahir *</label>

                    <input
                        type="date"
                        id="tanggal_lahir"
                        name="tanggal_lahir"
                        value="{{ old('tanggal_lahir', $balita->tanggal_lahir?->format('Y-m-d')) }}"
                        max="{{ now()->format('Y-m-d') }}"
                        required
                    >

                    @error('tanggal_lahir')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label for="berat_lahir">Berat lahir (kg)</label>

                    <input
                        type="number"
                        id="berat_lahir"
                        name="berat_lahir"
                        value="{{ old('berat_lahir', $balita->berat_lahir) }}"
                        min="0.5"
                        max="6"
                        step="0.01"
                    >

                    <small class="muted">Rentang yang diperbolehkan: 0,5–6 kg.</small>

                    @error('berat_lahir')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label for="panjang_lahir">Panjang lahir (cm)</label>

                    <input
                        type="number"
                        id="panjang_lahir"
                        name="panjang_lahir"
                        value="{{ old('panjang_lahir', $balita->panjang_lahir) }}"
                        min="30"
                        max="60"
                        step="0.1"
                    >

                    <small class="muted">Rentang yang diperbolehkan: 30–60 cm.</small>

                    @error('panjang_lahir')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <div class="divider"></div>

            <h3 class="mb">B. Penempatan Kelas</h3>

            <div class="field">
                <label for="kelas_id">Kelas Balita</label>

                <select id="kelas_id" name="kelas_id">
                    <option value="">Otomatis sesuai kelompok usia</option>

                    @foreach($kelas as $item)
                        <option
                            value="{{ $item->id }}"
                            @selected((string) old('kelas_id', $balita->kelas_id) === (string) $item->id)
                        >
                            {{ $item->nama }}
                            ({{ $item->kelompokUsiaLabel() }})
                            - Kapasitas {{ $item->kapasitas }}
                        </option>
                    @endforeach
                </select>

                <small class="muted">
                    Sistem akan memilih kelas aktif yang sesuai kelompok usia dan masih memiliki kapasitas
                    apabila pilihan otomatis digunakan.
                </small>

                @error('kelas_id')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>

            <div class="divider"></div>

            <h3 class="mb">C. Status Data</h3>

            <div class="field">
                <label>
                    <input
                        type="hidden"
                        name="aktif"
                        value="0"
                    >

                    <input
                        type="checkbox"
                        name="aktif"
                        value="1"
                        @checked((bool) old('aktif', $balita->exists ? $balita->aktif : true))
                    >

                    Balita berstatus aktif
                </label>

                <small class="muted">
                    Balita nonaktif tidak akan ditempatkan dalam kelas.
                </small>

                @error('aktif')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>

            <div class="toolbar mt">
                <button
                    type="submit"
                    class="btn btn-primary"
                    {{ $ibu->isEmpty() ? 'disabled' : '' }}
                >
                    {{ $balita->exists ? 'Simpan Perubahan' : 'Simpan Data Balita' }}
                </button>

                <a href="{{ route('kader.balita.index') }}" class="btn btn-outline">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
