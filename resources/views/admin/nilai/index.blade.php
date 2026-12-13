@extends('layouts.app')

@section('title', 'Monitoring Pre-test & Post-test')
@section('subtitle', 'Pantau hasil evaluasi dan peningkatan pemahaman ibu')

@section('content')
    <div class="stats">
        <div class="stat">
            <div class="label">Ibu dinilai</div>
            <div class="value">{{ $statistik['dinilai'] }}</div>
            <div class="muted">Sesuai filter</div>
        </div>

        <div class="stat">
            <div class="label">Rata-rata pre-test</div>
            <div class="value">{{ number_format($statistik['pre'], 1, ',', '.') }}</div>
            <div class="muted">Skala 0–100</div>
        </div>

        <div class="stat">
            <div class="label">Rata-rata post-test</div>
            <div class="value">{{ number_format($statistik['post'], 1, ',', '.') }}</div>
            <div class="muted">Skala 0–100</div>
        </div>

        <div class="stat">
            <div class="label">Rata-rata peningkatan</div>
            <div class="value">+{{ number_format($statistik['naik'], 1, ',', '.') }}</div>
            <div class="muted">Poin per peserta</div>
        </div>
    </div>

    <div class="card mt">
        <div class="card-head">
            <div>
                <h3>Filter Monitoring</h3>
                <p class="muted">Pilih Posyandu, kelas, dan bulan untuk menyaring data.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.nilai.index') }}" class="toolbar">
            <div>
                <label for="posyandu_id">Posyandu</label>
                <select name="posyandu_id" id="posyandu_id">
                    <option value="">Semua Posyandu</option>
                    @foreach ($posyandu as $item)
                        <option value="{{ $item->id }}"
                            @selected((string) request('posyandu_id') === (string) $item->id)>
                            {{ $item->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="kelas_id">Kelas</label>
                <select name="kelas_id" id="kelas_id">
                    <option value="">Semua Kelas</option>
                    @foreach ($kelas as $item)
                        <option value="{{ $item->id }}"
                            @selected((string) request('kelas_id') === (string) $item->id)>
                            {{ $item->nama }} — {{ $item->posyandu?->nama ?? 'Tanpa Posyandu' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="bulan">Bulan</label>
                <input
                    type="month"
                    name="bulan"
                    id="bulan"
                    value="{{ request('bulan') }}"
                >
            </div>

            <div>
                <button type="submit" class="btn">Terapkan Filter</button>
                <a href="{{ route('admin.nilai.index') }}" class="btn btn-outline">
                    Reset
                </a>
            </div>
        </form>

        @if ($errors->any())
            <div class="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card mt">
        <div class="card-head">
            <div>
                <h3>Rekap Nilai per Kelas</h3>
                <p class="muted">
                    Pilih nama kelas untuk melihat rincian nilai peserta.
                </p>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kelas</th>
                        <th>Posyandu</th>
                        <th>Peserta</th>
                        <th>Rata-rata Pre-test</th>
                        <th>Rata-rata Post-test</th>
                        <th>Peningkatan</th>
                        <th>Belum Post-test</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($perKelas as $item)
                        <tr>
                            <td>
                                <a href="{{ route('admin.nilai.index', [
                                    'posyandu_id' => request('posyandu_id'),
                                    'bulan' => request('bulan'),
                                    'kelas_id' => $item['kelas']->id,
                                ]) }}">
                                    {{ $item['kelas']->nama }}
                                </a>
                            </td>
                            <td>{{ $item['kelas']->posyandu?->nama ?? '-' }}</td>
                            <td>{{ $item['peserta'] }}</td>
                            <td>{{ number_format($item['pre'], 1, ',', '.') }}</td>
                            <td>{{ number_format($item['post'], 1, ',', '.') }}</td>
                            <td>
                                <strong>
                                    +{{ number_format($item['naik'], 1, ',', '.') }}
                                </strong>
                            </td>
                            <td>{{ $item['belum_post'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">
                                Belum ada data nilai yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if (request()->filled('kelas_id'))
        <div class="card mt">
            <div class="card-head">
                <div>
                    <h3>Rincian Nilai Peserta</h3>
                    <p class="muted">
                        Detail pre-test dan post-test untuk kelas yang dipilih.
                    </p>
                </div>

                <a href="{{ route('admin.nilai.index', [
                    'posyandu_id' => request('posyandu_id'),
                    'bulan' => request('bulan'),
                ]) }}" class="btn btn-outline">
                    Kembali ke Rekap
                </a>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Ibu/Wali</th>
                            <th>Pertemuan</th>
                            <th>Tanggal</th>
                            <th>Pre-test</th>
                            <th>Post-test</th>
                            <th>Peningkatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rincian as $item)
                            <tr>
                                <td>{{ $item->ibuWali?->nama ?? '-' }}</td>
                                <td>
                                    {{ $item->sesiKelas?->pertemuan_ke
                                        ? 'Pertemuan ' . $item->sesiKelas->pertemuan_ke
                                        : '-' }}
                                </td>
                                <td>
                                    {{ $item->sesiKelas?->tanggal?->format('d/m/Y') ?? '-' }}
                                </td>
                                <td>
                                    {{ $item->pretest !== null
                                        ? number_format((float) $item->pretest, 1, ',', '.')
                                        : '-' }}
                                </td>
                                <td>
                                    {{ $item->posttest !== null
                                        ? number_format((float) $item->posttest, 1, ',', '.')
                                        : '-' }}
                                </td>
                                <td>
                                    @if ($item->peningkatan() !== null)
                                        <strong>
                                            {{ $item->peningkatan() > 0 ? '+' : '' }}{{ number_format($item->peningkatan(), 1, ',', '.') }}
                                        </strong>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">
                                    Belum ada rincian nilai untuk kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="muted small mt">
        Nilai digunakan untuk memantau pemahaman ibu terhadap materi kelas.
        Peningkatan dihitung dari selisih post-test dan pre-test yang telah lengkap.
    </div>
@endsection