@extends('layouts.app')

@section('title', 'Data Balita')
@section('subtitle', 'Pengelolaan data Balita pada Posyandu Anda')

@section('content')
    <div class="stats mb">
        <div class="stat">
            <div class="label">Total Balita</div>
            <div class="value">{{ $balita->total() }}</div>
            <div class="muted">Sesuai hasil pencarian</div>
        </div>

        <div class="stat">
            <div class="label">Balita Aktif</div>
            <div class="value">{{ $balita->getCollection()->where('aktif', true)->count() }}</div>
            <div class="muted">Pada halaman ini</div>
        </div>

        <div class="stat">
            <div class="label">Balita Nonaktif</div>
            <div class="value">{{ $balita->getCollection()->where('aktif', false)->count() }}</div>
            <div class="muted">Pada halaman ini</div>
        </div>

        <div class="stat">
            <div class="label">Terdaftar di Kelas</div>
            <div class="value">{{ $balita->getCollection()->whereNotNull('kelas_id')->count() }}</div>
            <div class="muted">Pada halaman ini</div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Daftar Balita</h2>
                <p class="muted">Data Balita yang terhubung dengan Ibu/Wali di Posyandu Anda.</p>
            </div>

            <a href="{{ route('kader.balita.create') }}" class="btn btn-primary">
                + Tambah Balita
            </a>
        </div>

        <form action="{{ route('kader.balita.index') }}" method="GET" class="toolbar mb">
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari nama Balita..."
                aria-label="Cari nama Balita"
            >

            <select name="kelas_id" aria-label="Filter kelas">
                <option value="">Semua Kelas</option>
                @foreach($kelas as $item)
                    <option
                        value="{{ $item->id }}"
                        @selected((string) request('kelas_id') === (string) $item->id)
                    >
                        {{ $item->nama }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-outline">Filter</button>

            @if(request('q') || request('kelas_id'))
                <a href="{{ route('kader.balita.index') }}" class="btn btn-outline">
                    Reset
                </a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Balita</th>
                        <th>Jenis Kelamin</th>
                        <th>Tanggal Lahir</th>
                        <th>Usia</th>
                        <th>Ibu/Wali</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($balita as $index => $item)
                        <tr>
                            <td>{{ $balita->firstItem() + $index }}</td>

                            <td>
                                <strong>{{ $item->nama }}</strong>
                                <p class="muted">
                                    NIK:
                                    {{ $item->nik ? substr($item->nik, 0, 4) . '********' . substr($item->nik, -4) : '-' }}
                                </p>
                            </td>

                            <td>{{ $item->jenisKelaminLabel() }}</td>

                            <td>
                                {{ $item->tanggal_lahir?->translatedFormat('d F Y') ?? '-' }}
                            </td>

                            <td>{{ $item->umurBulan() }} bulan</td>

                            <td>{{ $item->ibuWali?->nama ?? '-' }}</td>

                            <td>{{ $item->kelas?->nama ?? 'Belum masuk kelas' }}</td>

                            <td>
                                @if($item->aktif)
                                    <span class="badge badge-solid">Aktif</span>
                                @else
                                    <span class="badge badge-muted">Nonaktif</span>
                                @endif
                            </td>

                            <td class="actions">
                                <a
                                    href="{{ route('kader.balita.edit', $item) }}"
                                    class="btn btn-outline btn-sm"
                                >
                                    Edit
                                </a>

                                <form
                                    action="{{ route('kader.balita.destroy', $item) }}"
                                    method="POST"
                                    onsubmit="return confirm('Hapus Balita ini? Jika sudah memiliki riwayat kegiatan atau pengukuran, data hanya akan dinonaktifkan.')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-danger btn-sm">
                                        Hapus / Nonaktifkan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="empty">
                                Belum ada data Balita yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt">
            {{ $balita->links() }}
        </div>
    </div>
@endsection
