@extends('layouts.app')

@section(
    'title',
    ($jenis === 'pre' ? 'Input Pre-test' : 'Input Post-test')
)

@section(
    'subtitle',
    'Penilaian pengetahuan Ibu / Wali peserta kelas.'
)

@section('content')
    @php
        $namaTes = $jenis === 'pre' ? 'Pre-test' : 'Post-test';
        $namaKolom = $jenis === 'pre' ? 'Pre-test' : 'Post-test';
    @endphp

    @if (session('success'))
        <div class="alert alert-success" role="alert">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Penilaian belum dapat disimpan.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- INFORMASI SESI --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Informasi penilaian</h2>
                <p class="muted">
                    {{ $namaTes }} untuk peserta yang hadir pada sesi ini.
                </p>
            </div>

            <a
                href="{{ route('kader.nilai.index') }}"
                class="btn btn-outline btn-sm"
            >
                Kembali
            </a>
        </div>

        <div class="kv">
            <div>
                <span>Jenis penilaian</span>
                <strong>{{ $namaTes }}</strong>
            </div>

            <div>
                <span>Nama kelas</span>
                <strong>{{ $sesi->kelas->nama }}</strong>
            </div>

            <div>
                <span>Posyandu</span>
                <strong>{{ $sesi->kelas->posyandu->nama }}</strong>
            </div>

            <div>
                <span>Pertemuan</span>
                <strong>Ke-{{ $sesi->pertemuan_ke }}</strong>
            </div>

            <div>
                <span>Tanggal</span>
                <strong>
                    {{ $sesi->tanggal->translatedFormat('l, d F Y') }}
                </strong>
            </div>

            <div>
                <span>Status sesi</span>
                <strong>
                    <span class="badge {{ $sesi->badgeClass() }}">
                        {{ $sesi->statusLabel() }}
                    </span>
                </strong>
            </div>
        </div>
    </div>

    {{-- PETUNJUK --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Petunjuk pengisian</h2>
                <p class="muted">
                    Masukkan nilai pengetahuan masing-masing Ibu / Wali.
                </p>
            </div>
        </div>

        <p>
            Nilai menggunakan rentang <strong>0 sampai 100</strong>.
            Peserta yang ditampilkan hanya Ibu / Wali yang memiliki
            Balita dengan status kehadiran hadir pada sesi ini.
        </p>

        @if ($sesi->status === 'selesai')
            <div class="alert alert-success">
                Sesi telah selesai. Data penilaian ditampilkan dalam
                mode hanya-baca dan tidak dapat diubah.
            </div>
        @endif
    </div>

    {{-- FORM PENILAIAN --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Daftar nilai peserta</h2>
                <p class="muted">
                    {{ $peserta->count() }} Ibu / Wali dapat dinilai.
                </p>
            </div>
        </div>

        @if ($peserta->isEmpty())
            <div class="empty">
                Belum ada Ibu / Wali yang dapat dinilai.
                Pastikan kehadiran Balita sudah dicatat dengan status hadir.
            </div>
        @else
            @if ($sesi->status === 'berlangsung')
                <form
                    method="POST"
                    action="{{ route('kader.nilai.update', [
                        'sesi' => $sesi,
                        'jenis' => $jenis,
                    ]) }}"
                >
                    @csrf
                    @method('PUT')
            @endif

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Ibu / Wali</th>
                            <th>Nama Balita</th>
                            <th>{{ $namaKolom }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($peserta as $index => $ibu)
                            @php
                                $dataNilai = $ibu->nilaiTes->first();
                                $nilaiTersimpan = $dataNilai
                                    ? $dataNilai->{$kolomNilai}
                                    : null;
                            @endphp

                            <tr>
                                <td>{{ $index + 1 }}</td>

                                <td>
                                    <strong>{{ $ibu->nama }}</strong>
                                </td>

                                <td>
                                    @foreach ($ibu->balita as $balita)
                                        <div>
                                            {{ $balita->nama }}
                                        </div>
                                    @endforeach
                                </td>

                                <td>
                                    @if ($sesi->status === 'berlangsung')
                                        <input
                                            type="number"
                                            name="nilai[{{ $ibu->id }}]"
                                            class="form-control"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            value="{{ old(
                                                'nilai.' . $ibu->id,
                                                $nilaiTersimpan
                                            ) }}"
                                            placeholder="0 - 100"
                                        >
                                    @else
                                        <strong>
                                            {{ $nilaiTersimpan !== null
                                                ? number_format((float) $nilaiTersimpan, 2, ',', '.')
                                                : 'Belum dinilai' }}
                                        </strong>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($sesi->status === 'berlangsung')
                <div class="form-actions mt">
                    <a
                        href="{{ route('kader.nilai.index') }}"
                        class="btn btn-outline"
                    >
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary">
                        Simpan {{ $namaTes }}
                    </button>
                </div>
                </form>
            @endif
        @endif
    </div>
@endsection
