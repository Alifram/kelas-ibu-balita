@extends('layouts.app')

@section('title', 'Daftar Kelas')
@section('subtitle', 'Kelas yang ditugaskan kepada Anda oleh Puskesmas')

@section('content')
    <div class="stats mb">
        <div class="stat">
            <div class="label">Kelas Ditugaskan</div>
            <div class="value">{{ $statistik['kelas'] }}</div>
            <div class="muted">Kelas aktif</div>
        </div>

        <div class="stat">
            <div class="label">Sesi Bulan Ini</div>
            <div class="value">{{ $statistik['sesi_bulan_ini'] }}</div>
            <div class="muted">{{ now()->translatedFormat('F Y') }}</div>
        </div>

        <div class="stat">
            <div class="label">Peserta Terdaftar</div>
            <div class="value">{{ $statistik['peserta'] }}</div>
            <div class="muted">Balita di semua kelas</div>
        </div>

        <div class="stat">
            <div class="label">Sesi Selesai</div>
            <div class="value">{{ $statistik['selesai'] }}</div>
            <div class="muted">Seluruh periode</div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Kelas yang Ditugaskan kepada Anda</h2>
                <p class="muted">
                    Lihat informasi kelas, jadwal pertemuan, dan peserta.
                </p>
            </div>

            <form method="GET" action="{{ route('kader.kelas.index') }}">
                <select name="status" aria-label="Filter status kelas">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>
                        Aktif
                    </option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>
                        Nonaktif
                    </option>
                </select>

                <button type="submit" class="btn btn-outline btn-sm">
                    Filter
                </button>

                @if(request()->filled('status'))
                    <a href="{{ route('kader.kelas.index') }}" class="btn btn-outline btn-sm">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Kelas</th>
                        <th>Jadwal Berikutnya</th>
                        <th>Peserta</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($kelas as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>

                            <td>
                                <strong>{{ $item->nama }}</strong>
                                <p class="muted">
                                    {{ $item->kelompokUsiaLabel() }}
                                    &bull; Posyandu {{ $item->posyandu?->nama ?? '-' }}
                                </p>
                            </td>

                            <td>
                                @if($item->sesiBerikutnya)
                                    {{ $item->sesiBerikutnya->tanggal->translatedFormat('d M Y') }}
                                    <p class="muted">
                                        {{ $item->sesiBerikutnya->jam() }} WIB
                                    </p>
                                @else
                                    <span class="muted">Belum dijadwalkan</span>
                                @endif
                            </td>

                            <td>
                                {{ $item->peserta_count }} / {{ $item->kapasitas }}
                            </td>

                            <td>
                                @if($item->status === 'aktif')
                                    <span class="badge badge-solid">Aktif</span>
                                @else
                                    <span class="badge badge-muted">Nonaktif</span>
                                @endif
                            </td>

                            <td>
                                <a
                                    href="{{ route('kader.kelas.show', $item) }}"
                                    class="btn btn-outline btn-sm"
                                >
                                    Lihat Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">
                                Belum ada kelas yang ditugaskan kepada Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
