@extends('layouts.app')

@section('title', 'Manajemen Materi')
@section('subtitle', 'Unggah, ubah, dan hapus materi edukasi kesehatan balita')

@section('content')
    <div class="stats">
        <div class="stat">
            <div class="label">Total materi</div>
            <div class="value">{{ $statistik['total'] }}</div>
            <div class="muted">Di pustaka materi</div>
        </div>

        <div class="stat">
            <div class="label">Materi terdistribusi</div>
            <div class="value">{{ $statistik['terdistribusi'] }}</div>
            <div class="muted">Sudah dibagikan ke kelas</div>
        </div>

        <div class="stat">
            <div class="label">Berkas unggahan</div>
            <div class="value">{{ $statistik['berkas'] }}</div>
            <div class="muted">PDF, video, gambar, dokumen</div>
        </div>

        <div class="stat">
            <div class="label">Kelas menerima</div>
            <div class="value">{{ $statistik['kelas'] }}</div>
            <div class="muted">Kelas dengan minimal 1 materi</div>
        </div>
    </div>

    <form class="toolbar" method="GET" action="{{ route('admin.materi.index') }}">
        <input
            type="search"
            name="q"
            value="{{ request('q') }}"
            placeholder="Cari judul materi..."
        >

        <select name="kategori" onchange="this.form.submit()">
            <option value="">Semua kategori</option>
            @foreach (\App\Models\Materi::KATEGORI as $kat)
                <option value="{{ $kat }}" @selected(request('kategori') === $kat)>
                    {{ $kat }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-outline">Cari</button>

        <span class="spacer"></span>

        <a href="{{ route('admin.materi.create') }}" class="btn btn-primary">
            + Unggah materi
        </a>
    </form>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Pustaka materi</h2>
                <p class="muted">Materi terbaru tampil paling atas</p>
            </div>

            <span class="badge">{{ $materi->total() }} materi</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Judul materi</th>
                        <th>Kategori</th>
                        <th>Jenis</th>
                        <th>Kelas</th>
                        <th>Diperbarui</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($materi as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->judul }}</strong>
                                <p class="muted">
                                    {{ $item->kelompok_usia
                                        ? (\App\Models\Kelas::KELOMPOK_USIA[$item->kelompok_usia] ?? $item->kelompok_usia)
                                        : 'Semua usia' }}
                                </p>
                            </td>

                            <td>{{ $item->kategori }}</td>

                            <td>
                                <span class="badge">{{ $item->tipeLabel() }}</span>
                                @if ($item->file_path)
                                    <span class="muted">{{ $item->ukuranLabel() }}</span>
                                @endif
                            </td>

                            <td>{{ $item->kelas_count }} kelas</td>

                            <td>
                                {{ $item->updated_at?->translatedFormat('d M Y') ?? '-' }}
                            </td>

                            <td class="actions">
                                <a href="{{ route('admin.distribusi.index', ['materi_id' => $item->id]) }}">
                                    Distribusikan
                                </a>

                                <a href="{{ route('admin.materi.edit', $item) }}">
                                    Ubah
                                </a>

                                <form
                                    method="POST"
                                    action="{{ route('admin.materi.destroy', $item) }}"
                                    onsubmit="return confirm('Hapus materi ini beserta distribusinya?')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn-link danger">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">
                                Belum ada materi yang tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $materi->links('partials.pagination') }}
    </div>
@endsection
