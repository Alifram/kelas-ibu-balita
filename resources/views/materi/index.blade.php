@extends('layouts.app')

@section('title', 'Materi Edukasi')
@section('subtitle', 'Materi pembelajaran yang tersedia untuk kelas Anda')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Filter Materi</h2>
                <p class="muted">
                    Cari materi berdasarkan kategori dan jenis konten.
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route(auth()->user()->role.'.materi.index') }}" class="toolbar">
            <select name="kategori" aria-label="Filter kategori">
                <option value="">Semua kategori</option>

                @foreach (\App\Models\Materi::KATEGORI as $kategori)
                    <option
                        value="{{ $kategori }}"
                        @selected(request('kategori') === $kategori)
                    >
                        {{ $kategori }}
                    </option>
                @endforeach
            </select>

            <select name="tipe" aria-label="Filter jenis materi">
                <option value="">Semua jenis</option>

                @foreach (\App\Models\Materi::TIPE_LABEL as $kode => $label)
                    <option
                        value="{{ $kode }}"
                        @selected(request('tipe') === $kode)
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-primary">
                Terapkan Filter
            </button>

            @if (request()->filled('kategori') || request()->filled('tipe'))
                <a
                    href="{{ route(auth()->user()->role.'.materi.index') }}"
                    class="btn btn-outline"
                >
                    Reset
                </a>
            @endif
        </form>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Daftar Materi</h2>
                <p class="muted">
                    {{ $materi->count() }} materi tersedia untuk Anda.
                </p>
            </div>
        </div>

        <div class="list">
            @forelse ($materi as $item)
                <div class="list-item">
                    <div>
                        <strong>{{ $item->judul }}</strong>

                        <p class="muted">
                            {{ $item->kategori }}
                            &bull;
                            {{ $item->tipeLabel() }}
                        </p>

                        @if ($item->deskripsi)
                            <p>{{ $item->deskripsi }}</p>
                        @endif

                        <p class="muted small">
                            Kelas:
                            {{ $item->kelas->pluck('nama')->unique()->join(', ') ?: '-' }}
                        </p>

                        @if ($item->kelompok_usia)
                            <span class="badge badge-muted">
                                {{ \App\Models\Kelas::KELOMPOK_USIA[$item->kelompok_usia] ?? $item->kelompok_usia }}
                            </span>
                        @endif
                    </div>

                    <div>
                        <a
                            href="{{ route(auth()->user()->role.'.materi.show', $item) }}"
                            class="btn btn-outline btn-sm"
                        >
                            @if ($item->tipe === 'video')
                                Tonton Video
                            @elseif ($item->tipe === 'pdf' || $item->tipe === 'dokumen')
                                Buka Materi
                            @else
                                Baca Materi
                            @endif
                        </a>
                    </div>
                </div>
            @empty
                <div class="empty">
                    <strong>Belum ada materi tersedia.</strong>
                    <p class="muted">
                        Materi akan muncul setelah Admin Puskesmas
                        mendistribusikannya ke kelas Anda.
                    </p>
                </div>
            @endforelse
        </div>
    </div>

    <div class="alert">
        Materi edukasi disediakan oleh
        {{ config('kelasbalita.instansi', 'UPTD Puskesmas Sumbang I') }}
        untuk mendukung kegiatan pembelajaran Ibu dan Balita.
    </div>
@endsection
