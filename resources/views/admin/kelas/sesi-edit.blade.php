@extends('layouts.app')

@section('title', 'Ubah Jadwal Sesi')
@section('subtitle', $sesi->kelas->nama . ' · Posyandu ' . ($sesi->kelas->posyandu->nama ?? '-') . ' · Sesi ' . $sesi->pertemuan_ke)

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Ubah Jadwal Sesi</h2>
                <p class="muted">
                    Perbarui jadwal pertemuan ke-{{ $sesi->pertemuan_ke }}.
                </p>
            </div>

            <span class="badge">Terjadwal</span>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Jadwal belum dapat disimpan.</strong>
                <p>Periksa kembali isian berikut:</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.sesi.update', $sesi) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="field full">
                    <label for="topik">Topik *</label>
                    <input
                        type="text"
                        id="topik"
                        name="topik"
                        value="{{ old('topik', $sesi->topik) }}"
                        maxlength="150"
                        required
                    >
                    @error('topik')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="tanggal">Tanggal *</label>
                    <input
                        type="date"
                        id="tanggal"
                        name="tanggal"
                        value="{{ old('tanggal', $sesi->tanggal->toDateString()) }}"
                        min="{{ now()->toDateString() }}"
                        required
                    >
                    @error('tanggal')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label>Waktu *</label>
                    <div class="toolbar">
                        <input
                            type="time"
                            name="jam_mulai"
                            value="{{ old('jam_mulai', substr($sesi->jam_mulai, 0, 5)) }}"
                            required
                        >

                        <span>s.d.</span>

                        <input
                            type="time"
                            name="jam_selesai"
                            value="{{ old('jam_selesai', substr($sesi->jam_selesai, 0, 5)) }}"
                            required
                        >
                    </div>

                    @error('jam_mulai')
                        <span class="error">{{ $message }}</span>
                    @enderror

                    @error('jam_selesai')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-actions">
                <a
                    href="{{ route('admin.kelas.edit', $sesi->kelas_id) }}"
                    class="btn btn-outline"
                >
                    Batal
                </a>

                <button type="submit" class="btn btn-primary">
                    Simpan Jadwal
                </button>
            </div>
        </form>
    </div>
@endsection
