@extends('layouts.app')

@section('title', 'Form Pengukuran Tumbuh Kembang')

@section('content')
<div class="page-header">
    <div>
        <h1>Pengukuran Tumbuh Kembang Balita</h1>
        <p class="muted">
            Pencatatan hasil pengukuran peserta yang hadir pada sesi kelas.
        </p>
    </div>

    <a href="{{ route('kader.pengukuran.index') }}" class="btn btn-outline">
        Kembali
    </a>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <strong>Pengukuran belum berhasil disimpan.</strong>
        <p>Periksa kembali kesalahan berikut:</p>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card">
    <div class="card-head">
        <div>
            <h2>Informasi Sesi</h2>
            <p class="muted">
                Informasi kelas tempat pengukuran dilakukan.
            </p>
        </div>
    </div>

    <div class="kv">
        <div>
            <span class="muted">Nama Kelas</span>
            <strong>{{ $sesi->kelas->nama }}</strong>
        </div>
        <div>
            <span class="muted">Posyandu</span>
            <strong>{{ $sesi->kelas->posyandu->nama }}</strong>
        </div>
        <div>
            <span class="muted">Tanggal Sesi</span>
            <strong>{{ $sesi->tanggal->format('d-m-Y') }}</strong>
        </div>
        <div>
            <span class="muted">Status Sesi</span>
            <strong>
                {{ $sesi->status === 'berlangsung' ? 'Berlangsung' : 'Selesai' }}
            </strong>
        </div>
    </div>
</div>

<div class="card mt">
    <div class="card-head">
        <div>
            <h2>Data Pengukuran Peserta</h2>
            <p class="muted">
                Daftar hanya memuat Balita yang tercatat hadir pada sesi ini.
            </p>
        </div>
    </div>

    @if ($peserta->isEmpty())
        <div class="empty">
            Tidak ada Balita dengan status kehadiran hadir pada sesi ini.
        </div>
    @elseif ($sesi->status === 'berlangsung')
        <form
            action="{{ route('kader.sesi.pengukuran.store', $sesi) }}"
            method="POST"
        >
            @csrf

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Balita</th>
                            <th>Ibu/Wali</th>
                            <th>Umur</th>
                            <th>Berat Badan (kg)</th>
                            <th>Tinggi Badan (cm)</th>
                            <th>Lingkar Kepala (cm)</th>
                            <th>Catatan</th>
                            <th>Status Penilaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($peserta as $index => $balita)
                            @php
                                $hasil = $balita->pengukuran->first();
                                $nilai = old('pengukuran.' . $balita->id, []);
                            @endphp
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <strong>{{ $balita->nama }}</strong>
                                </td>
                                <td>
                                    {{ $balita->ibuWali?->nama ?? '-' }}
                                </td>
                                <td>
                                    {{ $balita->umurBulan() }} bulan
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="pengukuran[{{ $balita->id }}][berat_badan]"
                                        value="{{ $nilai['berat_badan'] ?? $hasil?->berat_badan }}"
                                        min="1"
                                        max="40"
                                        step="0.01"
                                        required
                                        class="form-control"
                                        style="min-width: 100px;"
                                    >
                                    @error('pengukuran.' . $balita->id . '.berat_badan')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="pengukuran[{{ $balita->id }}][tinggi_badan]"
                                        value="{{ $nilai['tinggi_badan'] ?? $hasil?->tinggi_badan }}"
                                        min="40"
                                        max="130"
                                        step="0.01"
                                        required
                                        class="form-control"
                                        style="min-width: 100px;"
                                    >
                                    @error('pengukuran.' . $balita->id . '.tinggi_badan')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="pengukuran[{{ $balita->id }}][lingkar_kepala]"
                                        value="{{ $nilai['lingkar_kepala'] ?? $hasil?->lingkar_kepala }}"
                                        min="30"
                                        max="60"
                                        step="0.01"
                                        class="form-control"
                                        style="min-width: 100px;"
                                    >
                                    @error('pengukuran.' . $balita->id . '.lingkar_kepala')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="pengukuran[{{ $balita->id }}][catatan]"
                                        value="{{ $nilai['catatan'] ?? $hasil?->catatan }}"
                                        maxlength="255"
                                        class="form-control"
                                        style="min-width: 150px;"
                                    >
                                </td>
                                <td>
                                    <span class="badge badge-muted">
                                        {{ $hasil?->statusRisikoLabel() ?? 'Belum Diukur' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt muted small">
                <strong>Catatan:</strong>
                Data yang dicatat merupakan hasil pengukuran fisik.
                Status penilaian secara otomatis tetap
                <strong>Belum Dinilai</strong> sampai dinilai oleh tenaga
                kesehatan yang berwenang. Hasil ini bukan diagnosis medis.
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Simpan Pengukuran
                </button>
            </div>
        </form>
    @else
        <div class="muted small mb">
            Sesi telah selesai. Data pengukuran ditampilkan dalam mode baca
            saja dan tidak dapat diubah melalui halaman ini.
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Balita</th>
                        <th>Ibu/Wali</th>
                        <th>Berat Badan (kg)</th>
                        <th>Tinggi Badan (cm)</th>
                        <th>Lingkar Kepala (cm)</th>
                        <th>Status Penilaian</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($peserta as $index => $balita)
                        @php
                            $hasil = $balita->pengukuran->first();
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $balita->nama }}</td>
                            <td>{{ $balita->ibuWali?->nama ?? '-' }}</td>
                            <td>{{ $hasil?->berat_badan ?? '-' }}</td>
                            <td>{{ $hasil?->tinggi_badan ?? '-' }}</td>
                            <td>{{ $hasil?->lingkar_kepala ?? '-' }}</td>
                            <td>
                                <span class="badge badge-muted">
                                    {{ $hasil?->statusRisikoLabel() ?? 'Belum Diukur' }}
                                </span>
                            </td>
                            <td>{{ $hasil?->catatan ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
