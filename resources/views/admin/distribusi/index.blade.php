@extends('layouts.app')

@section('title', 'Distribusi Materi')
@section('subtitle', 'Bagikan materi edukasi kepada kelas-kelas Posyandu')

@section('content')
    <div class="stats">
        <div class="stat">
            <div class="label">Total materi</div>
            <div class="value">{{ $statistik['materi'] }}</div>
            <div class="muted">Materi edukasi tersedia</div>
        </div>

        <div class="stat">
            <div class="label">Kelas aktif</div>
            <div class="value">{{ $statistik['kelas_aktif'] }}</div>
            <div class="muted">Kelas yang dapat menerima materi</div>
        </div>

        <div class="stat">
            <div class="label">Kelas menerima materi</div>
            <div class="value">{{ $statistik['kelas_menerima'] }}</div>
            <div class="muted">Kelas aktif yang sudah menerima materi</div>
        </div>

        <div class="stat">
            <div class="label">Total distribusi</div>
            <div class="value">{{ $statistik['distribusi'] }}</div>
            <div class="muted">Hubungan materi dengan kelas</div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Distribusi belum dapat diproses.</strong>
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
                <h2>Pilih materi</h2>
                <p class="muted">
                    Pilih materi untuk melihat kelas penerima dan mengatur distribusinya.
                </p>
            </div>
        </div>

        @if ($semuaMateri->isNotEmpty())
            <form method="GET" action="{{ route('admin.distribusi.index') }}" class="toolbar">
                <select name="materi_id" required>
                    @foreach ($semuaMateri as $item)
                        <option
                            value="{{ $item->id }}"
                            @selected($materi && $materi->id === $item->id)
                        >
                            {{ $item->judul }} ({{ $item->kelas_count }} kelas)
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="btn btn-primary">
                    Tampilkan
                </button>

                <a href="{{ route('admin.materi.index') }}" class="btn btn-outline">
                    Kelola materi
                </a>
            </form>
        @else
            <div class="empty">
                Belum ada materi yang dapat didistribusikan.
                <p class="mt">
                    <a href="{{ route('admin.materi.create') }}" class="btn btn-primary">
                        + Tambah materi
                    </a>
                </p>
            </div>
        @endif
    </div>

    @if ($materi)
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>{{ $materi->judul }}</h2>
                    <p class="muted">
                        {{ $materi->kategori }}
                        &bull;
                        {{ $materi->tipeLabel() }}
                    </p>
                </div>

                <span class="badge">
                    {{ $materi->kelas->count() }} kelas menerima
                </span>
            </div>

            @if ($materi->deskripsi)
                <p>{{ $materi->deskripsi }}</p>
            @endif

            <div class="divider"></div>

            <h3>Distribusikan ke kelas</h3>
            <p class="muted small">
                Pilih satu atau beberapa kelas aktif. Kelas yang sudah menerima
                materi ini tidak akan menerima distribusi duplikat.
            </p>

            @if ($kelas->isNotEmpty())
                <form method="POST" action="{{ route('admin.distribusi.store') }}">
                    @csrf

                    <input type="hidden" name="materi_id" value="{{ $materi->id }}">

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Pilih</th>
                                    <th>Nama kelas</th>
                                    <th>Posyandu</th>
                                    <th>Status distribusi</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($kelas as $item)
                                    @php
                                        $sudahMenerima = $materi->kelas->contains('id', $item->id);
                                    @endphp

                                    <tr>
                                        <td>
                                            @if ($sudahMenerima)
                                                <input
                                                    type="checkbox"
                                                    checked
                                                    disabled
                                                    aria-label="Materi sudah diterima"
                                                >
                                            @else
                                                <input
                                                    type="checkbox"
                                                    name="kelas_ids[]"
                                                    value="{{ $item->id }}"
                                                    @checked(
                                                        in_array(
                                                            (string) $item->id,
                                                            (array) old('kelas_ids', [])
                                                        )
                                                    )
                                                >
                                            @endif
                                        </td>

                                        <td>
                                            <strong>{{ $item->nama }}</strong>
                                            <p class="muted">
                                                {{ $item->kelompokUsiaLabel() }}
                                            </p>
                                        </td>

                                        <td>{{ $item->posyandu?->nama ?? '-' }}</td>

                                        <td>
                                            @if ($sudahMenerima)
                                                <span class="badge">
                                                    Sudah menerima
                                                </span>
                                            @else
                                                <span class="badge badge-muted">
                                                    Belum menerima
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            Distribusikan materi
                        </button>
                    </div>
                </form>
            @else
                <div class="empty">
                    Belum ada kelas aktif yang tersedia sebagai tujuan distribusi.
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Daftar kelas penerima</h2>
                    <p class="muted">
                        Kelas yang saat ini memiliki akses terhadap materi ini.
                    </p>
                </div>

                <span class="badge">{{ $materi->kelas->count() }} kelas</span>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nama kelas</th>
                            <th>Posyandu</th>
                            <th>Kader</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($materi->kelas as $penerima)
                            <tr>
                                <td>
                                    <strong>{{ $penerima->nama }}</strong>
                                    <p class="muted">
                                        {{ $penerima->kelompokUsiaLabel() }}
                                    </p>
                                </td>

                                <td>{{ $penerima->posyandu?->nama ?? '-' }}</td>
                                <td>{{ $penerima->kader?->name ?? '-' }}</td>

                                <td>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.distribusi.destroy', [$materi, $penerima]) }}"
                                        onsubmit="return confirm('Yakin ingin menarik materi ini dari kelas {{ $penerima->nama }}?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn-link danger">
                                            Tarik distribusi
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty">
                                    Materi ini belum didistribusikan ke kelas mana pun.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
