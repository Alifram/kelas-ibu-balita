@extends('layouts.app')

@section('title', 'Dashboard Kelas Balita')
@section('subtitle', 'Ringkasan pelaksanaan program • '.config('kelasbalita.instansi'))

@section('content')
    <div class="stats">
        <div class="stat"><div class="label">Posyandu binaan</div><div class="value">{{ $statistik['posyandu'] }}</div><div class="muted">{{ $statistik['desa'] }} wilayah • {{ $statistik['kader'] }} kader aktif</div></div>
        <div class="stat"><div class="label">Kelas aktif</div><div class="value">{{ $statistik['kelas'] }}</div><div class="muted">{{ $statistik['sesi_selesai'] }} dari {{ $statistik['sesi_total'] }} sesi terlaksana</div></div>
        <div class="stat"><div class="label">Balita terdaftar</div><div class="value">{{ number_format($statistik['balita'], 0, ',', '.') }}</div><div class="muted">Terhubung dengan {{ $statistik['ibu'] }} ibu / wali</div></div>
        <div class="stat"><div class="label">Kehadiran peserta</div><div class="value">{{ $statistik['hadir'] }}%</div><div class="muted">{{ $statistik['hadir_jumlah'] }} dari {{ $statistik['kehadiran_total'] }} undangan kelas</div></div>
    </div>

    <div class="card">
        <div class="card-head">
            <div><h2>Pelaksanaan kelas balita</h2><p class="muted">Jumlah sesi terlaksana selama 6 bulan terakhir</p></div>
            <span class="badge">{{ $statistik['sesi_total'] ? round($statistik['sesi_selesai'] / $statistik['sesi_total'] * 100) : 0 }}% dari rencana</span>
        </div>
        <div class="chart">
            @foreach ($grafik as $g)
                <div class="bar {{ $g['sekarang'] ? 'current' : '' }}">
                    <b>{{ $g['jumlah'] }}</b>
                    <span style="height: {{ max(2, $g['jumlah'] / $grafikMaks * 100) }}%"></span>
                </div>
            @endforeach
        </div>
        <div class="chart-labels">
            @foreach ($grafik as $g) <span>{{ $g['label'] }}</span> @endforeach
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h2>Hasil pemantauan</h2><p class="muted">Capaian pencatatan seluruh Posyandu</p></div></div>
        @foreach ($pemantauan as [$label, $nilai, $total, $satuan])
            <div class="progress-row">
                <span>{{ $label }}</span>
                <strong>{{ $nilai }} / {{ $total }} {{ $satuan }}</strong>
                <div class="progress"><span style="width: {{ $total ? $nilai / $total * 100 : 0 }}%"></span></div>
            </div>
        @endforeach
        <span class="badge">Rerata nilai meningkat {{ $peningkatan }} poin</span>
    </div>

    <div class="card">
        <div class="card-head">
            <div><h2>Jadwal kelas terdekat</h2><p class="muted">{{ $jadwal->count() }} sesi berikutnya di wilayah binaan</p></div>
            @if (Route::has('admin.kelas.index'))
                <a href="{{ route('admin.kelas.index') }}" class="btn btn-outline btn-sm">Semua kelas</a>
            @endif
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Kelas</th><th>Jadwal</th><th>Posyandu</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($jadwal as $s)
                    <tr>
                    <td>
                        <strong>{{ $s->kelas?->nama ?? 'Kelas tidak tersedia' }}</strong>
                        <p class="muted">{{ $s->kelas?->kader?->name ?? 'Kader belum ditentukan' }}</p>
                    </td>
                    <td>{{ $s->tanggal->translatedFormat('d M') }}, {{ $s->jam() }}</td>
                    <td>{{ $s->kelas?->posyandu?->nama ?? 'Posyandu tidak tersedia' }}</td>
                        <td><span class="badge">{{ $s->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Belum ada jadwal kelas terdekat.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        @php
            $prioritas = ($perhatian['berisiko'] ? 1 : 0) + ($perhatian['menunggu'] ? 1 : 0)
                + ($perhatian['tanpa_kelas']->isNotEmpty() ? 1 : 0) + ($perhatian['post_kosong'] ? 1 : 0);
        @endphp
        <div class="card-head"><div><h2>Perlu perhatian</h2></div><span class="badge badge-warn">{{ $prioritas }} prioritas</span></div>
        @if ($perhatian['berisiko'])
        <div class="alert alert-warn mb">
            {{ $perhatian['berisiko'] }} balita perlu tindak lanjut hasil pengukuran.
            @if (Route::has('admin.tumbuh-kembang.index'))
                <a href="{{ route('admin.tumbuh-kembang.index', ['status' => 'berisiko']) }}">Lihat daftar</a>
            @endif
        </div>
        @endif
        <div class="list">
            @if ($perhatian['tanpa_kelas']->isNotEmpty())
                <div class="list-item"><div><strong>Posyandu tanpa kelas aktif</strong><p class="muted">{{ $perhatian['tanpa_kelas']->join(', ') }}. Jadwalkan kelas bersama kader setempat.</p></div></div>
            @endif
            @if ($perhatian['post_kosong'])
                <div class="list-item"><div><strong>{{ $perhatian['post_kosong'] }} post-test belum terisi</strong><p class="muted">Kirim pengingat kepada kader penanggung jawab kelas.</p></div></div>
            @endif
            @if ($perhatian['menunggu'])
            <div class="list-item">
                <div>
                    <strong>{{ $perhatian['menunggu'] }} akun menunggu aktivasi</strong>
                    <p class="muted">Periksa pada menu Akun & Hak Akses.</p>
                </div>
                @if (Route::has('admin.akun.index'))
                    <a href="{{ route('admin.akun.index', ['status' => 'menunggu']) }}">Periksa</a>
                @endif
            </div>
            @endif
            <div class="list-item">
                <div>
                    <strong>{{ $perhatian['laporan_baru'] }} laporan kelas baru</strong>
                    <p class="muted">Dikirim kader dalam 7 hari terakhir.</p>
                </div>
                @if (Route::has('admin.laporan.index'))
                    <a href="{{ route('admin.laporan.index') }}">Buka laporan</a>
                @endif
            </div>
        </div>
        @if (Route::has('admin.posyandu.index'))
            <a href="{{ route('admin.posyandu.index') }}" class="btn btn-outline mt">→ Lihat monitoring Posyandu</a>
        @endif
    </div>

    <div class="card">
        <div class="card-head"><div><h2>Pengumuman terbaru</h2><p class="muted">Dikirim otomatis saat jadwal dibuat atau materi dibagikan</p></div></div>
        <div class="list">
            @forelse ($pengumuman as $p)
                <div class="list-item"><div><strong>{{ $p->judul }}</strong><p class="muted">{{ $p->created_at->translatedFormat('d M Y, H.i') }}</p></div></div>
            @empty
                <p class="muted">Belum ada pengumuman.</p>
            @endforelse
        </div>
    </div>
@endsection
