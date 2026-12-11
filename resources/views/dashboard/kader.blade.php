@extends('layouts.app')

@section('title', 'Dashboard Kelas Balita')
@section('subtitle', 'Ringkasan tugas dan kegiatan • Posyandu '.(auth()->user()->posyandu?->nama ?? '-'))

@section('content')
    @php
        $jam = now()->hour;
        $salam = $jam < 11 ? 'pagi' : ($jam < 15 ? 'siang' : ($jam < 18 ? 'sore' : 'malam'));
    @endphp

    <div class="stats">
        <div class="stat"><div class="label">Kelas diampu</div><div class="value">{{ $statistik['kelas'] }}</div><div class="muted">Kelas aktif</div></div>
        <div class="stat"><div class="label">Peserta</div><div class="value">{{ $statistik['peserta'] }}</div><div class="muted">Balita terdaftar</div></div>
        <div class="stat"><div class="label">Sesi bulan ini</div><div class="value">{{ $statistik['sesi_bulan_ini'] }}</div><div class="muted">{{ now()->translatedFormat('F Y') }}</div></div>
        <div class="stat"><div class="label">Kehadiran</div><div class="value">{{ $statistik['hadir'] }}%</div><div class="muted">Rata-rata semua sesi</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <div><h2>Selamat {{ $salam }}, {{ auth()->user()->name }}</h2><p class="muted">{{ now()->translatedFormat('l, d F Y') }}</p></div>
            <span class="badge {{ $hariIni->isNotEmpty() ? 'badge-warn' : '' }}">{{ $hariIni->count() }} sesi hari ini</span>
        </div>
        <div class="list">
            @forelse ($hariIni as $s)
                <div class="list-item">
                <div><strong>{{ $s->kelas?->nama ?? 'Kelas tidak tersedia' }} • Sesi {{ $s->pertemuan_ke }}</strong><p class="muted">{{ $s->topik }} • {{ $s->jam() }} WIB</p></div>
                    @if (Route::has('kader.sesi.show'))
                        <a href="{{ route('kader.sesi.show', $s) }}" class="btn btn-primary btn-sm">
                            {{ $s->status === 'berlangsung' ? 'Lanjutkan sesi' : 'Buka sesi' }}
                        </a>
                    @endif
                </div>
            @empty
                <p class="muted">Tidak ada sesi hari ini.</p>
            @endforelse
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-head"><div><h2>Tugas belum selesai</h2></div></div>
            <div class="list">
                @foreach ($tugas['laporan'] as $s)
                    <div class="list-item">
                        <div><strong>Laporan {{ $s->kelas?->nama ?? 'Kelas tidak tersedia' }} sesi {{ $s->pertemuan_ke }}</strong><p class="muted">{{ $s->tanggal->translatedFormat('d M Y') }}</p></div>
                        @if (Route::has('kader.laporan.create') && auth()->user()->punyaAkses('laporan'))
                            <a href="{{ route('kader.laporan.create', $s) }}">Buat laporan</a>
                        @endif
                    </div>
                @endforeach
                @if ($tugas['post_kosong'])
                    <div class="list-item"><div><strong>{{ $tugas['post_kosong'] }} post-test belum terisi</strong><p class="muted">Lengkapi lewat menu Input Pre/Post-test</p></div></div>
                @endif
                @if ($tugas['berisiko'])
                    <div class="list-item"><div><strong>{{ $tugas['berisiko'] }} balita berstatus berisiko</strong><p class="muted">Koordinasikan rujukan dengan Puskesmas</p></div></div>
                @endif
                @if ($tugas['laporan']->isEmpty() && ! $tugas['post_kosong'] && ! $tugas['berisiko'])
                    <p class="muted">Semua tugas sudah selesai.</p>
                @endif
            </div>
        </div>
        <div class="card">
            <div class="card-head"><div><h2>Informasi dari Puskesmas</h2></div></div>
            <div class="list">
                @forelse ($pengumuman as $p)
                    <div class="list-item"><div><strong>{{ $p->judul }}</strong><p class="muted">{{ $p->created_at->translatedFormat('d M Y') }}</p></div></div>
                @empty
                    <p class="muted">Belum ada pengumuman.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div><h2>Kegiatan kelas terdekat</h2></div>
            @if (Route::has('kader.kelas.index'))
                <a href="{{ route('kader.kelas.index') }}" class="btn btn-outline btn-sm">Daftar kelas</a>
            @endif
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Kelas / sesi</th><th>Tanggal</th><th>Waktu</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($mendatang as $s)
                    <tr>
                        <td><strong>{{ $s->kelas?->nama ?? 'Kelas tidak tersedia' }}</strong><p class="muted">Sesi {{ $s->pertemuan_ke }} • {{ $s->topik }}</p></td>
                        <td>{{ $s->tanggal->translatedFormat('d M Y') }}</td>
                        <td>{{ $s->jam() }}</td>
                        <td><span class="badge">{{ $s->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Belum ada kegiatan terjadwal.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
