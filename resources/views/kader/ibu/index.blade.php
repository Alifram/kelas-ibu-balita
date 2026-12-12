
@extends('layouts.app')

@section('title', 'Data Ibu/Wali')
@section('subtitle', 'Pengelolaan profil dan akun Ibu/Wali Posyandu')

@section('content')
    <div class="stats mb">
        <div class="stat">
            <div class="label">Total Ibu/Wali</div>
            <div class="value">{{ $ibu->total() }}</div>
            <div class="muted">Hasil data yang ditampilkan</div>
        </div>
        <div class="stat">
            <div class="label">Ibu/Wali Aktif</div>
            <div class="value">{{ $ibu->getCollection()->where('aktif', true)->count() }}</div>
            <div class="muted">Pada halaman ini</div>
        </div>
        <div class="stat">
            <div class="label">Akun Terhubung</div>
            <div class="value">{{ $ibu->getCollection()->filter(fn ($item) => $item->user !== null)->count() }}</div>
            <div class="muted">Pada halaman ini</div>
        </div>
        <div class="stat">
            <div class="label">Jumlah Balita</div>
            <div class="value">{{ $ibu->getCollection()->sum('balita_count') }}</div>
            <div class="muted">Pada halaman ini</div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Daftar Ibu/Wali</h2>
                <p class="muted">Data Ibu/Wali yang terdaftar pada Posyandu Anda.</p>
            </div>

            <a href="{{ route('kader.ibu.create') }}" class="btn btn-primary">
                + Tambah Ibu/Wali
            </a>
        </div>

        <form action="{{ route('kader.ibu.index') }}" method="GET" class="toolbar mb">
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari nama atau NIK..."
                aria-label="Cari nama atau NIK"
            >

            <button type="submit" class="btn btn-outline">Cari</button>

            @if(request('q'))
                <a href="{{ route('kader.ibu.index') }}" class="btn btn-outline">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Ibu/Wali</th>
                        <th>NIK</th>
                        <th>Kontak</th>
                        <th>Jumlah Balita</th>
                        <th>Status Profil</th>
                        <th>Status Akun</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($ibu as $index => $item)
                        <tr>
                            <td>{{ $ibu->firstItem() + $index }}</td>

                            <td>
                                <strong>{{ $item->nama }}</strong>
                                <p class="muted">{{ $item->hubungan }}</p>
                            </td>

                            <td>
                                {{ substr($item->nik, 0, 4) }}********{{ substr($item->nik, -4) }}
                            </td>

                            <td>
                                {{ $item->no_hp }}
                                <p class="muted">{{ $item->email ?? '-' }}</p>
                            </td>

                            <td>{{ $item->balita_count }} Balita</td>

                            <td>
                                @if($item->aktif)
                                    <span class="badge badge-solid">Aktif</span>
                                @else
                                    <span class="badge badge-muted">Nonaktif</span>
                                @endif
                            </td>

                            <td>
                                @if(!$item->user)
                                    <span class="badge badge-warn">Belum terhubung</span>
                                @elseif($item->user->status === 'aktif')
                                    <span class="badge badge-solid">Aktif</span>
                                @elseif($item->user->status === 'menunggu')
                                    <span class="badge badge-warn">Menunggu</span>
                                @else
                                    <span class="badge badge-muted">Nonaktif</span>
                                @endif
                            </td>

                            <td class="actions">
                                <a href="{{ route('kader.ibu.edit', $item) }}" class="btn btn-outline btn-sm">
                                    Edit
                                </a>

                                <form
                                    action="{{ route('kader.ibu.destroy', $item) }}"
                                    method="POST"
                                    onsubmit="return confirm('Data tanpa Balita akan dihapus, sedangkan data yang memiliki Balita akan dinonaktifkan. Lanjutkan?')"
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
                            <td colspan="8" class="empty">
                                Belum ada data Ibu/Wali yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt">
            {{ $ibu->links() }}
        </div>
    </div>
@endsection
