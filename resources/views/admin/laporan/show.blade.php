@extends('layouts.app')

@section('title', 'Detail Laporan Kelas')
@section('subtitle', 'Pemeriksaan laporan kegiatan yang dikirim oleh Kader')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Informasi laporan</h2>
                <p class="muted">
                    Laporan kegiatan Kelas Ibu Balita
                </p>
            </div>

            <span class="badge">Terkirim</span>
        </div>

        <div class="form-grid">
            <div class="field">
                <label>Posyandu</label>
                <p>{{ $laporan->sesi->kelas->posyandu->nama ?? '-' }}</p>
            </div>

            <div class="field">
                <label>Desa</label>
                <p>{{ $laporan->sesi->kelas->posyandu->desa ?? '-' }}</p>
            </div>

            <div class="field">
                <label>Kelompok usia</label>
                <p>{{ $laporan->sesi->kelas->kelompok_usia ?? '-' }}</p>
            </div>

            <div class="field">
                <label>Pertemuan</label>
                <p>{{ $laporan->sesi->pertemuan_ke }}</p>
            </div>

            <div class="field">
                <label>Tanggal sesi</label>
                <p>
                    {{ $laporan->sesi->tanggal?->translatedFormat('d F Y') ?? '-' }}
                </p>
            </div>

            <div class="field">
                <label>Topik</label>
                <p>{{ $laporan->sesi->topik ?? '-' }}</p>
            </div>

            <div class="field">
                <label>Nama Kader</label>
                <p>{{ $laporan->kader->name ?? '-' }}</p>
            </div>

            <div class="field">
                <label>Waktu dikirim</label>
                <p>
                    {{ $laporan->dikirim_at?->translatedFormat('d F Y H:i') ?? '-' }}
                </p>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Ringkasan hasil kegiatan</h2>

        <div class="stats">
            <div class="stat">
                <span>Hadir</span>
                <strong>{{ $laporan->jumlah_hadir }}</strong>
            </div>

            <div class="stat">
                <span>Tidak hadir</span>
                <strong>{{ $laporan->jumlah_tidak_hadir }}</strong>
            </div>

            <div class="stat">
                <span>Rata-rata pretest</span>
                <strong>{{ $laporan->rata_pretest ?? '-' }}</strong>
            </div>

            <div class="stat">
                <span>Rata-rata posttest</span>
                <strong>{{ $laporan->rata_posttest ?? '-' }}</strong>
            </div>

            <div class="stat">
                <span>Balita diukur</span>
                <strong>{{ $laporan->jumlah_diukur }}</strong>
            </div>

            <div class="stat">
                <span>Balita berisiko</span>
                <strong>{{ $laporan->jumlah_berisiko }}</strong>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Catatan kegiatan</h2>
        <p>{{ $laporan->catatan ?: '-' }}</p>

        <div class="divider"></div>

        <h2>Kendala kegiatan</h2>
        <p>{{ $laporan->kendala ?: 'Tidak ada kendala yang dicatat.' }}</p>
    </div>

    <div class="form-actions no-print">
        <a href="{{ route('admin.laporan.index') }}" class="btn">
            Kembali ke laporan
        </a>

        <button type="button" class="btn btn-primary"
                onclick="window.print()">
            Cetak / Simpan PDF
        </button>
    </div>
@endsection
