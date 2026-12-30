@extends('layouts.app')

@section('title', 'Jadwal Kelas')
@section('subtitle', 'Jadwal kegiatan kelas anak Anda')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Jadwal Mendatang</h2>
                <p class="muted">Kegiatan kelas yang akan dilaksanakan.</p>
            </div>
        </div>

        <div class="list">
            @forelse ($jadwalMendatang as $sesi)
                <div class="list-item">
                    <div>
                        <strong>{{ $sesi->topik }}</strong>
                        <p class="muted">
                            {{ $sesi->kelas?->nama ?? 'Kelas' }}
                            &bull;
                            {{ $sesi->tanggal->translatedFormat('d F Y') }}
                        </p>
                        <p class="muted">
                            Waktu: {{ $sesi->jam() }}
                        </p>
                        <p>
                            <strong>Status:</strong>
                            {{ $sesi->statusLabel() }}
                        </p>
                        @if ($sesi->kelas?->posyandu)
                            <p class="muted">
                                {{ $sesi->kelas->posyandu->nama }}
                            </p>
                        @endif
                    </div>
                </div>
            @empty
                <p class="muted">
                    Belum ada jadwal kelas mendatang.
                </p>
            @endforelse
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Riwayat Jadwal</h2>
                <p class="muted">Kegiatan kelas yang telah berlalu.</p>
            </div>
        </div>

        <div class="list">
            @forelse ($riwayatJadwal as $sesi)
                <div class="list-item">
                    <div>
                        <strong>{{ $sesi->topik }}</strong>
                        <p class="muted">
                            {{ $sesi->kelas?->nama ?? 'Kelas' }}
                            &bull;
                            {{ $sesi->tanggal->translatedFormat('d F Y') }}
                        </p>
                        <p class="muted">
                            Waktu: {{ $sesi->jam() }}
                        </p>
                        <p>
                            <strong>Status:</strong>
                            {{ $sesi->statusLabel() }}
                        </p>
                    </div>
                </div>
            @empty
                <p class="muted">
                    Belum ada riwayat jadwal kelas.
                </p>
            @endforelse
        </div>
    </div>
@endsection