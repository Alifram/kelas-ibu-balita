@extends('layouts.app')

@section('title', $pengumuman->exists ? 'Edit Pengumuman' : 'Tambah Pengumuman')
@section('subtitle', 'Lengkapi informasi pengumuman yang akan disampaikan')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $pengumuman->exists ? 'Perbarui Pengumuman' : 'Pengumuman Baru' }}</h2>
                <p class="muted">Isi informasi dengan jelas dan benar.</p>
            </div>
        </div>

        <form method="POST"
              action="{{ $pengumuman->exists
                  ? route('admin.pengumuman.update', $pengumuman)
                  : route('admin.pengumuman.store') }}">
            @csrf

            @if ($pengumuman->exists)
                @method('PUT')
            @endif

            <div class="form-group">
                <label for="judul">Judul Pengumuman</label>
                <input
                    type="text"
                    id="judul"
                    name="judul"
                    value="{{ old('judul', $pengumuman->judul) }}"
                    maxlength="255"
                    required
                >
                @error('judul')
                    <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="kelas_id">Tujuan Pengumuman</label>
                <select id="kelas_id" name="kelas_id">
                    <option value="">Pengumuman umum (semua kelas)</option>
                    @foreach ($kelas as $item)
                        <option
                            value="{{ $item->id }}"
                            @selected((string) old('kelas_id', $pengumuman->kelas_id) === (string) $item->id)
                        >
                            {{ $item->nama }}
                        </option>
                    @endforeach
                </select>
                @error('kelas_id')
                    <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="isi">Isi Pengumuman</label>
                <textarea
                    id="isi"
                    name="isi"
                    rows="8"
                    required
                >{{ old('isi', $pengumuman->isi) }}</textarea>
                @error('isi')
                    <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">
                    {{ $pengumuman->exists ? 'Simpan Perubahan' : 'Simpan Pengumuman' }}
                </button>

                <a href="{{ route('admin.pengumuman.index') }}" class="btn">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
