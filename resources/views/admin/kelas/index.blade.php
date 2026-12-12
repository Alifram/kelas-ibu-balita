@extends('layouts.app')

@section('title', 'Manajemen Kelas')
@section('subtitle', 'Buat kelas, atur jadwal, dan kelola penanggung jawab')

@section('content')
    <div class="stats">
        <div class="stat">
            <div class="label">Kelas aktif</div>
            <div class="value">{{ $statistik['aktif'] }}</div>
            <div class="muted">Di seluruh Posyandu binaan</div>
        </div>

        <div class="stat">
            <div class="label">Sesi terlaksana</div>
            <div class="value">{{ $statistik['selesai'] }}</div>
            <div class="muted">Dari {{ $statistik['total_sesi'] }} sesi</div>
        </div>

        <div class="stat">
            <div class="label">Sesi terjadwal</div>
            <div class="value">{{ $statistik['terjadwal'] }}</div>
            <div class="muted">
                Jadwal berikutnya:
                {{ $statistik['berikutnya']?->tanggal->translatedFormat('d F') ?? '-' }}
            </div>
        </div>

        <div class="stat">
            <div class="label">Kapasitas peserta</div>
            <div class="value">{{ $statistik['kapasitas'] }}</div>
            <div class="muted">Total kapasitas kelas aktif</div>
        </div>
    </div>

    <form class="toolbar" method="GET" action="{{ route('admin.kelas.index') }}">
        <input
            type="search"
            name="q"
            value="{{ request('q') }}"
            placeholder="Cari nama kelas atau Posyandu..."
        >

        <select name="posyandu_id" onchange="this.form.submit()">
            <option value="">Semua Posyandu</option>

            @foreach ($posyandu as $p)
                <option
                    value="{{ $p->id }}"
                    @selected(request('posyandu_id') == $p->id)
                >
                    {{ $p->nama }}
                </option>
            @endforeach
        </select>

        <span class="spacer"></span>

        <button type="submit" class="btn btn-outline">Cari</button>
        <a href="{{ route('admin.kelas.create') }}" class="btn btn-primary">
            + Buat kelas
        </a>
    </form>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Daftar kelas balita</h2>
                <p class="muted">Pilih kelas untuk mengubah pengaturan dan jadwal.</p>
            </div>

            <span class="badge">{{ $kelas->total() }} kelas</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama kelas</th>
                        <th>Posyandu</th>
                        <th>Kader</th>
                        <th>Peserta</th>
                        <th>Jadwal berikutnya</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($kelas as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->nama }}</strong>
                                <p class="muted">{{ $item->kelompokUsiaLabel() }}</p>
                            </td>

                            <td>{{ $item->posyandu?->nama ?? '-' }}</td>
                            <td>{{ $item->kader?->name ?? '-' }}</td>

                            <td>
                                {{ $item->peserta_count }} / {{ $item->kapasitas }}
                            </td>

                            <td>
                                @if ($item->sesiBerikutnya)
                                    {{ $item->sesiBerikutnya->tanggal->translatedFormat('d M Y') }}
                                    <p class="muted">
                                        {{ $item->sesiBerikutnya->jam() }}
                                    </p>
                                @else
                                    <span class="muted">Belum dijadwalkan</span>
                                @endif
                            </td>

                            <td>
                                <span class="badge {{ $item->status === 'aktif' ? '' : 'badge-muted' }}">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </td>

                            <td class="actions">
                                <a href="{{ route('admin.kelas.edit', $item) }}">
                                    Ubah
                                </a>

                                @if ($item->bolehDihapus())
                                    <form
                                        method="POST"
                                        action="{{ route('admin.kelas.destroy', $item) }}"
                                        onsubmit="return confirm('Yakin ingin menghapus kelas ini?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn-link danger">
                                            Hapus
                                        </button>
                                    </form>
                                @else
                                    <span class="muted">Tidak dapat dihapus</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">
                                Belum ada kelas yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $kelas->links() }}
    </div>
@endsection
