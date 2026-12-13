@extends('layouts.app')

@section('title', 'Detail Sesi ' . $sesi->pertemuan_ke)
@section('subtitle', $sesi->kelas->nama . ' • Posyandu ' . $sesi->kelas->posyandu->nama)

@section('content')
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
            <strong>Permintaan belum dapat diproses.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- RINGKASAN SESI --}}
    <div class="stats">
        <div class="stat">
            <div class="label">Status sesi</div>
            <div class="value" style="font-size: 20px">
                <span class="badge {{ $sesi->badgeClass() }}">
                    {{ $sesi->statusLabel() }}
                </span>
            </div>
            <div class="muted">Pertemuan ke-{{ $sesi->pertemuan_ke }}</div>
        </div>

        <div class="stat">
            <div class="label">Tanggal jadwal</div>
            <div class="value" style="font-size: 20px">
                {{ $sesi->tanggal->translatedFormat('d M Y') }}
            </div>
            <div class="muted">{{ $sesi->jam() }} WIB</div>
        </div>

        <div class="stat">
            <div class="label">Waktu mulai</div>
            <div class="value" style="font-size: 20px">
                {{ $sesi->mulai_at?->format('H.i') ?? '-' }}
            </div>
            <div class="muted">Waktu mulai kegiatan</div>
        </div>

        <div class="stat">
            <div class="label">Waktu selesai</div>
            <div class="value" style="font-size: 20px">
                {{ $sesi->selesai_at?->format('H.i') ?? '-' }}
            </div>
            <div class="muted">Waktu selesai kegiatan</div>
        </div>
    </div>

    {{-- INFORMASI SESI --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Informasi sesi kelas</h2>
                <p class="muted">
                    Informasi jadwal dan pelaksanaan pertemuan kelas.
                </p>
            </div>

            <a
                href="{{ route('kader.kelas.show', $sesi->kelas) }}"
                class="btn btn-outline btn-sm"
            >
                Kembali ke kelas
            </a>
        </div>

        <div class="kv">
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
                <span>Topik kegiatan</span>
                <strong>{{ $sesi->topik ?: 'Belum ditentukan' }}</strong>
            </div>

            <div>
                <span>Tanggal</span>
                <strong>{{ $sesi->tanggal->translatedFormat('l, d F Y') }}</strong>
            </div>

            <div>
                <span>Waktu</span>
                <strong>{{ $sesi->jam() }} WIB</strong>
            </div>
        </div>
    </div>

    {{-- KENDALI PELAKSANAAN SESI --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Kendali sesi</h2>
                <p class="muted">
                    Mulai sesi ketika kegiatan akan dilaksanakan dan akhiri
                    setelah kegiatan selesai.
                </p>
            </div>
        </div>

        <div class="toolbar">
            @if ($sesi->status === 'terjadwal')
                <form
                    method="POST"
                    action="{{ route('kader.sesi.mulai', $sesi) }}"
                >
                    @csrf

                    <button type="submit" class="btn btn-primary">
                        Mulai sesi
                    </button>
                </form>

            @elseif ($sesi->status === 'berlangsung')
                @if ($sesi->kehadiran->isNotEmpty())
                    <form
                        method="POST"
                        action="{{ route('kader.sesi.akhiri', $sesi) }}"
                        onsubmit="return confirm('Apakah Anda yakin ingin mengakhiri sesi ini?')"
                    >
                        @csrf

                        <button type="submit" class="btn btn-primary">
                            Akhiri sesi
                        </button>
                    </form>
                @else
                    <span class="badge badge-muted">
                        Kehadiran belum tersedia
                    </span>
                @endif

            @elseif ($sesi->status === 'selesai')
                <span class="badge badge-solid">
                    Sesi telah selesai
                </span>

            @else
                <span class="badge badge-muted">
                    Sesi tidak dapat dijalankan
                </span>
            @endif
        </div>

        @if ($sesi->status === 'terjadwal')
            <p class="muted small mt">
                Sesi hanya dapat dimulai pada tanggal pelaksanaan atau setelahnya.
            </p>
        @elseif ($sesi->status === 'berlangsung' && $sesi->kehadiran->isEmpty())
            <p class="muted small mt">
                Sesi belum dapat diakhiri karena belum terdapat catatan kehadiran.
                Fitur pencatatan kehadiran akan diintegrasikan pada tahap berikutnya.
            </p>
        @elseif ($sesi->status === 'selesai')
            <p class="muted small mt">
                Sesi ini sudah selesai dan tidak dapat dimulai kembali.
            </p>
        @endif
    </div>

    @include('kader.sesi.partials.kehadiran')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Peserta kelas</h2>
                <p class="muted">
                    Daftar Balita yang terdaftar pada kelas ini.
                </p>
            </div>

            <span class="badge">
                {{ $sesi->kelas->peserta->count() }} peserta
            </span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Balita</th>
                        <th>Ibu / Wali</th>
                        <th>Usia</th>
                        <th>Kehadiran</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($sesi->kelas->peserta as $index => $balita)
                        @php
                            $catatanKehadiran = $sesi->kehadiran
                                ->firstWhere('balita_id', $balita->id);
                        @endphp

                        <tr>
                            <td>{{ $index + 1 }}</td>

                            <td>
                                <strong>{{ $balita->nama }}</strong>
                            </td>

                            <td>
                                {{ $balita->ibuWali?->nama ?? '-' }}
                            </td>

                            <td>
                                {{ $balita->umurBulan() }} bulan
                            </td>

                            <td>
                                @if ($catatanKehadiran)
                                    {{ ucfirst(str_replace('_', ' ', $catatanKehadiran->status)) }}
                                @else
                                    <span class="muted">
                                        Belum dicatat
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada peserta terdaftar pada kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
