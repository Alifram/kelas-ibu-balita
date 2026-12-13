@extends('layouts.app')

@section('title', 'Detail Kelas')
@section('subtitle', $kelas->nama . ' - Posyandu ' . $kelas->posyandu->nama)

@section('content')
    {{-- INFORMASI KELAS --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $kelas->nama }}</h2>
                <p class="muted">
                    {{ $kelas->kelompokUsiaLabel() }}
                    &bull; {{ $kelas->lokasi ?: 'Lokasi belum ditentukan' }}
                </p>
            </div>

            <a href="{{ route('kader.kelas.index') }}" class="btn btn-outline btn-sm">
                Kembali ke Daftar
            </a>
        </div>

        <div class="kv">
            <div>
                <span>Nama Posyandu</span>
                <strong>{{ $kelas->posyandu->nama }}</strong>
            </div>

            <div>
                <span>Nama Kader</span>
                <strong>{{ $kelas->kader->name ?? '-' }}</strong>
            </div>

            <div>
                <span>Peserta Terdaftar</span>
                <strong>
                    {{ $kelas->peserta->count() }} dari {{ $kelas->kapasitas }} balita
                </strong>
            </div>

            <div>
                <span>Status Kelas</span>
                <strong>
                    @if ($kelas->status === 'aktif')
                        <span class="badge badge-solid">Aktif</span>
                    @else
                        <span class="badge badge-muted">Nonaktif</span>
                    @endif
                </strong>
            </div>
        </div>
    </div>

    {{-- JADWAL PERTEMUAN --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Jadwal Pertemuan</h2>
                <p class="muted">
                    Daftar jadwal pertemuan kelas yang telah dibuat oleh Admin Puskesmas.
                </p>
            </div>

            <span class="badge">
                {{ $kelas->sesiKelas->count() }} sesi
            </span>
        </div>

        <div class="list">
            @forelse ($kelas->sesiKelas as $sesi)
                <div class="list-item">
                    <div>
                        <strong>
                            Sesi {{ $sesi->pertemuan_ke }}
                            &bull; {{ $sesi->topik ?: 'Topik belum ditentukan' }}
                        </strong>

                        <p class="muted">
                            {{ $sesi->tanggal->translatedFormat('l, d F Y') }}
                            &bull; {{ $sesi->jam() }} WIB
                        </p>
                    </div>

                    <div class="toolbar">
                        <span class="badge {{ $sesi->badgeClass() }}">
                            {{ $sesi->statusLabel() }}
                        </span>

                        <a
                            href="{{ route('kader.sesi.show', $sesi) }}"
                            class="btn btn-outline btn-sm"
                        >
                            Detail Sesi
                        </a>
                    </div>
                </div>
            @empty
                <div class="empty">
                    Belum ada jadwal pertemuan untuk kelas ini.
                </div>
            @endforelse
        </div>
    </div>

    {{-- PESERTA KELAS --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Peserta Kelas</h2>
                <p class="muted">
                    Daftar Balita yang terdaftar beserta informasi Ibu/Wali.
                </p>
            </div>

            <span class="badge">
                {{ $kelas->peserta->count() }} Peserta
            </span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Balita</th>
                        <th>Ibu / Wali</th>
                        <th>Usia</th>
                        <th>Jenis Kelamin</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($kelas->peserta as $index => $balita)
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
                                {{ $balita->jenisKelaminLabel() }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada peserta di kelas ini.
                                Tambahkan peserta melalui menu Data Balita.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
