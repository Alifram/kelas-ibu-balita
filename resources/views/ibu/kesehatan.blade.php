@extends('layouts.app')

@section('title', 'Kesehatan Anak')
@section('subtitle', 'Informasi dan riwayat tumbuh kembang anak')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $anak->nama }}</h2>
                <p class="muted">
                    {{ $anak->jenisKelaminLabel() }}
                    &bull; {{ $anak->umurBulan() }} bulan
                    &bull; {{ $anak->kelas?->nama ?? 'Belum memiliki kelas' }}
                </p>
            </div>

            <a href="{{ route('ibu.dashboard') }}" class="btn btn-outline btn-sm">
                Kembali
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Pengukuran Terakhir</h2>
                <p class="muted">
                    @if ($pengukuranTerakhir)
                        Tanggal {{ $pengukuranTerakhir->tanggal->translatedFormat('d F Y') }}
                    @else
                        Belum ada data pengukuran.
                    @endif
                </p>
            </div>
        </div>

        @if ($pengukuranTerakhir)
            <div class="grid-2">
                <div>
                    <p class="muted">Berat Badan</p>
                    <p class="big-score">
                        {{ number_format($pengukuranTerakhir->berat_badan, 1, ',', '.') }}
                        <small>kg</small>
                    </p>
                </div>

                <div>
                    <p class="muted">Tinggi Badan</p>
                    <p class="big-score">
                        {{ number_format($pengukuranTerakhir->tinggi_badan, 1, ',', '.') }}
                        <small>cm</small>
                    </p>
                </div>

                <div>
                    <p class="muted">Lingkar Kepala</p>
                    <p class="big-score">
                        {{ $pengukuranTerakhir->lingkar_kepala !== null
                            ? number_format($pengukuranTerakhir->lingkar_kepala, 1, ',', '.').' cm'
                            : '-' }}
                    </p>
                </div>

                <div>
                    <p class="muted">Status Penilaian</p>
                    <p>
                        <strong>{{ $pengukuranTerakhir->statusRisikoLabel() }}</strong>
                    </p>
                </div>
            </div>

            @if ($pengukuranTerakhir->catatan)
                <div class="alert alert-info mt">
                    <strong>Catatan:</strong>
                    {{ $pengukuranTerakhir->catatan }}
                </div>
            @endif

            @if ($pengukuranTerakhir->keterangan)
                <p class="muted mt">
                    {{ $pengukuranTerakhir->keterangan }}
                </p>
            @endif
        @else
            <p class="muted">
                Belum ada pengukuran tumbuh kembang yang tercatat untuk anak ini.
            </p>
        @endif
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Riwayat Pengukuran</h2>
                <p class="muted">
                    Seluruh pencatatan pengukuran tumbuh kembang.
                </p>
            </div>
        </div>

        <div class="list">
            @forelse ($anak->pengukuran as $pengukuran)
                <div class="list-item">
                    <div>
                        <strong>
                            {{ $pengukuran->tanggal->translatedFormat('d F Y') }}
                        </strong>

                        <p class="muted">
                            Umur {{ $pengukuran->umur_bulan }} bulan
                            &bull;
                            BB {{ number_format($pengukuran->berat_badan, 1, ',', '.') }} kg
                            &bull;
                            TB {{ number_format($pengukuran->tinggi_badan, 1, ',', '.') }} cm
                        </p>

                        <p class="muted">
                            Lingkar kepala:
                            {{ $pengukuran->lingkar_kepala !== null
                                ? number_format($pengukuran->lingkar_kepala, 1, ',', '.').' cm'
                                : 'Belum dicatat' }}
                        </p>

                        <p>
                            <strong>Status:</strong>
                            {{ $pengukuran->statusRisikoLabel() }}
                        </p>

                        @if ($pengukuran->catatan)
                            <p class="muted">
                                Catatan: {{ $pengukuran->catatan }}
                            </p>
                        @endif
                    </div>
                </div>
            @empty
                <p class="muted">
                    Belum terdapat riwayat pengukuran.
                </p>
            @endforelse
        </div>
    </div>
@endsection
