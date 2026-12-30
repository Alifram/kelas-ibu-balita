@extends('layouts.app')

@section('title', 'Beranda')
@section('subtitle', 'Ruang Ibu / Wali • Ringkasan kegiatan dan perkembangan anak')

@section('content')
    @if (! $ibu)
        <div class="alert alert-warn">Akun Anda belum terhubung dengan data peserta. Minta kader Posyandu mengisi email <strong>{{ auth()->user()->email }}</strong> pada data Ibu/Wali agar jadwal, nilai, dan data anak tampil di sini.</div>
    @endif

    <div class="grid-2">
        <div class="card">
            <div class="card-head"><div><h2>Kelas berikutnya</h2></div></div>
            @if ($sesiBerikutnya)
                <p class="small" style="color:var(--primary);font-weight:600">{{ $sesiBerikutnya->tanggal->translatedFormat('l, d F Y') }}</p>
                <h3>{{ $sesiBerikutnya->kelas?->nama ?? 'Kelas tidak tersedia' }} • Sesi {{ $sesiBerikutnya->pertemuan_ke }}</h3>
                <p class="muted">{{ $sesiBerikutnya->topik }} • {{ $sesiBerikutnya->jam() }} WIB • {{ $sesiBerikutnya->kelas?->lokasi ?? 'Lokasi belum ditentukan' }}</p>
                @if (Route::has('ibu.jadwal'))
                    <a href="{{ route('ibu.jadwal') }}" class="btn btn-outline btn-sm mt">Lihat semua jadwal</a>
                @endif
            @else
                <p class="muted">Belum ada jadwal kelas berikutnya.</p>
            @endif
        </div>
        <div class="card">
            <div class="card-head"><div><h2>Nilai terakhir</h2></div></div>
            @if ($nilaiTerakhir)
                <div class="grid-2">
                    <div><p class="muted">Pre-test</p><p class="big-score">{{ $nilaiTerakhir->pretest ?? '-' }}</p></div>
                    <div><p class="muted">Post-test</p><p class="big-score">{{ $nilaiTerakhir->posttest ?? '-' }}</p></div>
                </div>
                @if ($nilaiTerakhir->sesi)
                    <p class="muted">
                        {{ $nilaiTerakhir->sesi->kelas?->nama ?? 'Kelas tidak tersedia' }}
                        •
                        {{ $nilaiTerakhir->sesi->tanggal?->translatedFormat('d F Y') ?? '-' }}
                    </p>
                @else
                    <p class="muted">Informasi sesi nilai belum tersedia.</p>
                @endif
            @else
                <p class="muted">Hasil evaluasi belum tersedia.</p>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h2>Anak saya</h2></div></div>
        <div class="list">
            @forelse ($anak as $a)
                <div class="list-item">
                    <div>
                        <strong>{{ $a->nama }}</strong>
                        <p class="muted">{{ $a->jenisKelaminLabel() }} • {{ $a->umurBulan() }} bulan • {{ $a->kelas?->nama ?? 'Belum ada kelas' }}</p>
                        @if ($a->pengukuranTerakhir)
                            <p class="muted">Terakhir diukur {{ $a->pengukuranTerakhir->tanggal->translatedFormat('d M Y') }}: {{ number_format($a->pengukuranTerakhir->berat_badan, 1, ',', '.') }} kg, {{ number_format($a->pengukuranTerakhir->tinggi_badan, 1, ',', '.') }} cm</p>
                        @endif
                    </div>
                    @if (Route::has('ibu.kesehatan'))
                        <a href="{{ route('ibu.kesehatan', ['balita' => $a->id]) }}">Kesehatan anak</a>
                    @endif
                </div>
            @empty
                <p class="muted">Belum ada data anak.</p>
            @endforelse
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h2>Pengumuman</h2>
        </div>
            @if (Route::has('ibu.pengumuman.index'))
                <a href="{{ route('ibu.pengumuman.index') }}" class="btn btn-outline btn-sm">Semua</a>
            @endif
        </div>
        <div class="list">
            @forelse ($pengumuman as $p)
                @if (Route::has('ibu.pengumuman.show'))
                    <a class="list-item" href="{{ route('ibu.pengumuman.show', $p) }}" style="text-decoration:none">
                        <div>
                            <strong>{{ $p->judul }}</strong>
                            <p class="muted">{{ $p->created_at->translatedFormat('d M Y') }}</p>
                        </div>
                        <span>&rsaquo;</span>
                    </a>
                @else
                    <div class="list-item">
                        <div>
                            <strong>{{ $p->judul }}</strong>
                            <p class="muted">{{ $p->created_at->translatedFormat('d M Y') }}</p>
                        </div>
                    </div>
                @endif
            @empty
                <p class="muted">Belum ada pengumuman.</p>
            @endforelse
        </div>
    </div>
@endsection
