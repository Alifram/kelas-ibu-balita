@extends('layouts.app')

@section('title', 'Manajemen Akun')
@section('subtitle', 'Kelola akun Admin Puskesmas dan Kader Posyandu')

@section('content')
    <div class="stats">
        <div class="stat">
            <div class="label">Total Kader</div>
            <div class="value">{{ $statistik['total'] }}</div>
            <div class="muted">Seluruh akun kader</div>
        </div>
        <div class="stat">
            <div class="label">Kader Aktif</div>
            <div class="value">{{ $statistik['aktif'] }}</div>
            <div class="muted">Dapat login ke sistem</div>
        </div>
        <div class="stat">
            <div class="label">Menunggu Aktivasi</div>
            <div class="value">{{ $statistik['menunggu'] }}</div>
            <div class="muted">Belum dapat login</div>
        </div>
        <div class="stat">
            <div class="label">Kader Tidak Aktif</div>
            <div class="value">{{ $statistik['nonaktif'] }}</div>
            <div class="muted">Akses login dinonaktifkan</div>
        </div>
    </div>

    <form class="toolbar" method="GET" action="{{ route('admin.akun.index') }}">
        <input
            type="search"
            name="q"
            value="{{ request('q') }}"
            placeholder="Cari nama atau email..."
        >

        <select name="status">
            <option value="">Semua status</option>
            @foreach (\App\Models\User::STATUS_LABEL as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>
                    {{ $label }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-outline">Cari</button>

        <span class="spacer"></span>

        <a href="{{ route('admin.akun.create') }}" class="btn btn-primary">
            + Tambah Kader
        </a>
    </form>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Daftar Akun</h2>
                <p class="muted">Kelola akun Admin dan Kader yang terdaftar dalam sistem.</p>
            </div>
            <span class="badge">{{ $akun->total() }} akun</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama Akun</th>
                        <th>Peran</th>
                        <th>Posyandu</th>
                        <th>Hak Akses</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($akun as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->name }}</strong>
                                <p class="muted">{{ $item->email }}</p>
                            </td>
                            <td>{{ $item->roleLabel() }}</td>
                            <td>{{ $item->posyandu?->nama ?? '-' }}</td>
                            <td>
                                @if ($item->isAdmin())
                                    <span class="badge badge-muted">Semua akses</span>
                                @elseif ($item->hak_akses === null)
                                    <span class="badge">Semua modul</span>
                                @else
                                    {{ count($item->hak_akses) }} dari {{ count(\App\Models\User::HAK_AKSES) }} modul
                                @endif
                            </td>
                            <td>
                                @if ($item->status === 'aktif')
                                    <span class="badge">Aktif</span>
                                @elseif ($item->status === 'menunggu')
                                    <span class="badge badge-warn">Menunggu Aktivasi</span>
                                @else
                                    <span class="badge badge-muted">Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="actions">
                                <a href="{{ route('admin.akun.edit', $item) }}">Ubah</a>

                                @if (!$item->is(auth()->user()))
                                    <form
                                        method="POST"
                                        action="{{ route('admin.akun.destroy', $item) }}"
                                        onsubmit="return confirm('Yakin ingin menghapus akun {{ $item->name }}?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-link danger">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">
                                Belum ada akun yang sesuai dengan pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($akun->hasPages())
            <div class="pagination">
                <span class="muted">
                    Menampilkan {{ $akun->firstItem() }}–{{ $akun->lastItem() }}
                    dari {{ $akun->total() }} akun
                </span>
                <div class="pagination-links">
                    {{ $akun->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection