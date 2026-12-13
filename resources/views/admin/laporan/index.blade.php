@extends('layouts.app')

@section('title', 'Laporan Program')
@section('subtitle', 'Rekap kegiatan Kelas Ibu Balita seluruh Posyandu')

@section('content')
    <div class="stats">
        <div class="stat">
            <span>Sesi terlaksana</span>
            <strong>{{ $statistik['terlaksana'] }}</strong>
        </div>

        <div class="stat">
            <span>Sesi direncanakan</span>
            <strong>{{ $statistik['direncanakan'] }}</strong>
        </div>

        <div class="stat">
            <span>Kehadiran</span>
            <strong>{{ $statistik['kehadiran'] }}%</strong>
        </div>

        <div class="stat">
            <span>Rata-rata peningkatan nilai</span>
            <strong>{{ $statistik['peningkatan'] }}</strong>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Filter laporan</h2>
                <p class="muted">
                    Pilih jenis laporan dan periode yang ingin ditampilkan.
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.laporan.index') }}">
            <div class="form-grid">
                <div class="field">
                    <label for="jenis">Jenis laporan</label>
                    <select name="jenis" id="jenis">
                        @foreach ($jenisPilihan as $key => $label)
                            <option value="{{ $key }}"
                                @selected($jenis === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="bulan">Periode bulan</label>
                    <input
                        type="month"
                        name="bulan"
                        id="bulan"
                        value="{{ $bulan }}"
                    >
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Terapkan Filter
                </button>

                <a href="{{ route('admin.laporan.index') }}" class="btn">
                    Reset
                </a>

                <a
                    href="{{ route('admin.laporan.index', array_filter([
                        'jenis' => $jenis,
                        'bulan' => $bulan,
                        'format' => 'csv',
                    ])) }}"
                    class="btn"
                >
                    Ekspor CSV
                </a>

                <button type="button" class="btn no-print"
                        onclick="window.print()">
                    Cetak / PDF
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $jenisPilihan[$jenis] }}</h2>
                <p class="muted">
                    Rekap berdasarkan masing-masing Posyandu.
                    {{ $bulan ? 'Periode ' . $bulan : 'Seluruh periode' }}
                </p>
            </div>
            <span class="badge">{{ $rekap->count() }} Posyandu</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        @foreach (array_keys($rekap->first() ?? [
                            'Posyandu' => '',
                            'Desa' => '',
                        ]) as $kolom)
                            <th>{{ $kolom }}</th>
                        @endforeach
                    </tr>
                </thead>

                <tbody>
                    @forelse ($rekap as $baris)
                        <tr>
                            @foreach ($baris as $nilai)
                                <td>{{ $nilai }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="empty">
                                Belum ada data laporan untuk periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Laporan dari Kader</h2>
                <p class="muted">
                    Daftar laporan kelas yang sudah dikirim ke Puskesmas.
                </p>
            </div>

            <span class="badge">{{ $laporan->count() }} laporan</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Posyandu</th>
                        <th>Kelas</th>
                        <th>Pertemuan</th>
                        <th>Tanggal sesi</th>
                        <th>Kader</th>
                        <th>Dikirim</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($laporan as $item)
                        <tr>
                            <td>
                                {{ $item->sesi->kelas->posyandu->nama ?? '-' }}
                            </td>

                            <td>
                                {{ $item->sesi->kelas->kelompok_usia ?? '-' }}
                            </td>

                            <td>
                                {{ $item->sesi->pertemuan_ke }}
                            </td>

                            <td>
                                {{ $item->sesi->tanggal?->translatedFormat('d M Y') ?? '-' }}
                            </td>

                            <td>{{ $item->kader->name ?? '-' }}</td>

                            <td>
                                {{ $item->dikirim_at?->translatedFormat('d M Y H:i') ?? '-' }}
                            </td>

                            <td class="actions">
                                <a href="{{ route('admin.laporan.show', $item) }}">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">
                                Belum ada laporan yang dikirim Kader.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="form-actions no-print">
            {{ $laporan->links() }}
        </div>
    </div>
@endsection
