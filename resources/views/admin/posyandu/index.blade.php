@extends('layouts.app')

@section('title', 'Monitoring Posyandu')
@section('subtitle', 'Pantau pelaksanaan Kelas Balita di setiap Posyandu binaan')

@section('content')
    <div class="stats">
        <div class="stat">
            <div class="label">Posyandu binaan</div>
            <div class="value">{{ $statistik['total_posyandu'] }}</div>
            <div class="muted">{{ $statistik['total_desa'] }} desa</div>
        </div>
        <div class="stat">
            <div class="label">Kader aktif</div>
            <div class="value">{{ $statistik['total_kader'] }}</div>
            <div class="muted">Dapat login ke sistem</div>
        </div>
        <div class="stat">
            <div class="label">Sesi terlaksana</div>
            <div class="value">{{ $statistik['sesi_selesai'] }}</div>
            <div class="muted">Seluruh Posyandu</div>
        </div>
        <div class="stat">
            <div class="label">Perlu perhatian</div>
            <div class="value">{{ $statistik['perlu_perhatian'] }}</div>
            <div class="muted">Belum memiliki kelas aktif</div>
        </div>
    </div>

    <form class="toolbar" method="GET" action="{{ route('admin.posyandu.index') }}">
        <input
            type="search"
            name="q"
            value="{{ request('q') }}"
            placeholder="Cari nama Posyandu atau desa..."
        >

        <select name="desa">
            <option value="">Semua desa</option>
            @foreach (\App\Models\Posyandu::DESA as $d)
                <option value="{{ $d }}" @selected(request('desa') === $d)>
                    {{ $d }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-outline">Cari</button>

        <span class="spacer"></span>

        <a href="{{ route('admin.posyandu.create') }}" class="btn btn-primary">
            + Tambah Posyandu
        </a>
    </form>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Daftar Posyandu</h2>
                <p class="muted">Pilih Posyandu untuk melihat detail pemantauan.</p>
            </div>
            <span class="badge">{{ $posyandus->total() }} Posyandu</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Posyandu</th>
                        <th>Desa</th>
                        <th>Kader</th>
                        <th>Kelas aktif</th>
                        <th>Peserta</th>
                        <th>Kehadiran</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($posyandus as $p)
                        @php
                            $hadir = $p->persenKehadiran();
                        @endphp

                        <tr>
                            <td>
                                <strong>{{ $p->nama }}</strong>
                                <p class="muted">
                                    {{ $p->ketua ? 'Ketua: '.$p->ketua : 'Ketua belum diisi' }}
                                </p>
                            </td>
                            <td>{{ $p->desa }}</td>
                            <td>{{ $p->kader_count }}</td>
                            <td>{{ $p->kelas_aktif_count }}</td>
                            <td>{{ $p->balita_aktif_count }} balita</td>
                            <td>{{ $hadir !== null ? $hadir.'%' : '-' }}</td>
                            <td>
                                @if ($p->kelas_aktif_count == 0)
                                    <span class="badge badge-warn">Belum ada kelas</span>
                                @elseif ($hadir !== null && $hadir < 75)
                                    <span class="badge badge-warn">Kehadiran rendah</span>
                                @else
                                    <span class="badge">Berjalan</span>
                                @endif
                            </td>
                            <td class="actions">
                                <a href="{{ route('admin.posyandu.show', $p) }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty">
                                Posyandu tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($posyandus->hasPages())
            <div class="pagination">
                <span class="muted">
                    Menampilkan {{ $posyandus->firstItem() }}–{{ $posyandus->lastItem() }}
                    dari {{ $posyandus->total() }} Posyandu
                </span>
                <div class="pagination-links">
                    {{ $posyandus->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection