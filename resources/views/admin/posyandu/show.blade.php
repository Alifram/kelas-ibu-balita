@extends('layouts.app')

@section('title', 'Detail Posyandu')
@section('subtitle', 'Monitoring Posyandu • '.$posyandu->nama)

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Posyandu {{ $posyandu->nama }}</h2>
                <p class="muted">
                    Desa {{ $posyandu->desa }}
                    • {{ $posyandu->alamat }}
                    • {{ $posyandu->no_hp ?? '-' }}
                </p>
            </div>

            <div class="toolbar">
                <a href="{{ route('admin.posyandu.index') }}" class="btn btn-outline btn-sm">
                    Kembali
                </a>

                <a href="{{ route('admin.posyandu.edit', $posyandu) }}" class="btn btn-outline btn-sm">
                    Ubah
                </a>

                <form
                    method="POST"
                    action="{{ route('admin.posyandu.destroy', $posyandu) }}"
                    onsubmit="return confirm('Hapus Posyandu ini?')"
                >
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
            </div>
        </div>

        <div class="kv">
            <div>
                <span>Ketua Posyandu</span>
                <strong>{{ $posyandu->ketua ?? '-' }}</strong>
            </div>
            <div>
                <span>Jadwal pelayanan</span>
                <strong>{{ $posyandu->jadwal_pelayanan ?? '-' }}</strong>
            </div>
        </div>

        <div class="stats" style="margin-top: 20px;">
            <div class="stat">
                <div class="label">Ibu / wali terdaftar</div>
                <div class="value">{{ $statistik['total_ibu'] }}</div>
                <div class="muted">{{ $statistik['total_balita'] }} balita aktif</div>
            </div>

            <div class="stat">
                <div class="label">Sesi terlaksana</div>
                <div class="value">
                    {{ $statistik['sesi_selesai'] }} / {{ $statistik['total_sesi'] }}
                </div>
                <div class="muted">Selesai / direncanakan</div>
            </div>

            <div class="stat">
                <div class="label">Kehadiran peserta</div>
                <div class="value">
                    {{ $statistik['persen_kehadiran'] !== null
                        ? $statistik['persen_kehadiran'].'%'
                        : '-' }}
                </div>
                <div class="muted">Dari kehadiran tercatat</div>
            </div>

            <div class="stat">
                <div class="label">Pre → post-test</div>
                <div class="value" style="font-size: 21px;">
                    {{ $statistik['rata_pretest'] !== null
                        ? number_format($statistik['rata_pretest'], 1)
                        : '-' }}
                    →
                    {{ $statistik['rata_posttest'] !== null
                        ? number_format($statistik['rata_posttest'], 1)
                        : '-' }}
                </div>
                <div class="muted">Rata-rata skor</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Kelas yang dilaksanakan</h2>
                <p class="muted">Kelas, penanggung jawab, dan jadwal berikutnya</p>
            </div>
            <span class="badge">{{ $kelas->count() }} kelas</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kelas</th>
                        <th>Kelompok usia</th>
                        <th>Kader</th>
                        <th>Peserta</th>
                        <th>Sesi berikutnya</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kelas as $k)
                        <tr>
                            <td><strong>{{ $k->nama }}</strong></td>
                            <td>{{ $k->kelompok_usia }}</td>
                            <td>{{ $k->kader?->name ?? '-' }}</td>
                            <td>{{ $k->balita_count }} / {{ $k->kapasitas }}</td>
                            <td>
                                @if ($k->sesiBerikutnya)
                                    {{ $k->sesiBerikutnya->tanggal->translatedFormat('d M Y') }},
                                    {{ $k->sesiBerikutnya->jam() }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $k->status === 'aktif' ? '' : 'badge-muted' }}">
                                    {{ ucfirst($k->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">
                                Posyandu ini belum memiliki kelas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Kader yang bertugas</h2>
                    <p class="muted">Kader yang terhubung dengan Posyandu ini</p>
                </div>
                <span class="badge">{{ $posyandu->kader->count() }} kader</span>
            </div>

            <div class="list">
                @forelse ($posyandu->kader as $kader)
                    <div class="list-item">
                        <div>
                            <strong>{{ $kader->name }}</strong>
                            <p class="muted">{{ $kader->phone ?? $kader->email }}</p>
                        </div>
                        <span class="badge {{ $kader->status === 'aktif' ? '' : 'badge-warn' }}">
                            {{ ucfirst($kader->status) }}
                        </span>
                    </div>
                @empty
                    <p class="muted">Belum ada Kader yang terdaftar.</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Kegiatan terakhir</h2>
                    <p class="muted">Lima sesi yang telah selesai</p>
                </div>
            </div>

            <div class="list">
                @forelse ($aktivitasTerakhir as $s)
                    <div class="list-item">
                        <div>
                            <strong>
                                {{ $s->kelas?->nama ?? 'Kelas' }}
                                • Sesi {{ $s->pertemuan_ke }}
                            </strong>
                            <p class="muted">
                                {{ $s->topik ?? '-' }}
                                • {{ $s->tanggal->translatedFormat('d M Y') }}
                            </p>
                        </div>
                        <span class="badge badge-muted">Selesai</span>
                    </div>
                @empty
                    <p class="muted">Belum ada sesi yang selesai.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection