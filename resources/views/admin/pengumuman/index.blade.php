@extends('layouts.app')

@section('title', 'Manajemen Pengumuman')
@section('subtitle', 'Kelola informasi untuk Kader dan Ibu/Wali')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Daftar Pengumuman</h2>
                <p class="muted">Pengumuman umum dan pengumuman khusus kelas.</p>
            </div>
            <a href="{{ route('admin.pengumuman.create') }}" class="btn btn-primary">
                + Tambah Pengumuman
            </a>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Judul</th>
                        <th>Tujuan</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengumuman as $p)
                        <tr>
                            <td>
                                <strong>{{ $p->judul }}</strong>
                            </td>
                            <td>{{ $p->kelas?->nama ?? 'Umum' }}</td>
                            <td>{{ $p->created_at->translatedFormat('d F Y, H.i') }}</td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('admin.pengumuman.edit', $p) }}"
                                       class="btn btn-sm">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="{{ route('admin.pengumuman.destroy', $p) }}"
                                          onsubmit="return confirm('Yakin ingin menghapus pengumuman ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <p class="empty">Belum ada pengumuman.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $pengumuman->links('partials.pagination') }}
    </div>
@endsection
