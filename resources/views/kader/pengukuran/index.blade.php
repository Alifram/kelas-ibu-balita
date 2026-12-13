@extends('layouts.app')

@section('title', 'Pengukuran Tumbuh Kembang')

@section('content')
<div class="page-header">
    <div>
        <h1>Pengukuran Tumbuh Kembang</h1>
        <p class="muted">
            Daftar sesi kelas untuk pencatatan hasil pengukuran Balita.
        </p>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card">
    <div class="card-head">
        <div>
            <h2>Daftar Sesi Kelas</h2>
            <p class="muted">
                Pengukuran hanya dilakukan terhadap Balita dengan kehadiran berstatus hadir.
            </p>
        </div>
    </div>

    @if ($sesi->isEmpty())
        <div class="empty">
            Belum ada sesi kelas yang dapat digunakan untuk pengukuran.
        </div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kelas</th>
                        <th>Posyandu</th>
                        <th>Tanggal</th>
                        <th>Status Sesi</th>
                        <th>Peserta Hadir</th>
                        <th>Sudah Diukur</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sesi as $index => $item)
                        <tr>
                            <td>
                                {{ $sesi->firstItem() + $index }}
                            </td>
                            <td>
                                <strong>{{ $item->kelas->nama }}</strong>
                                <div class="small muted">
                                    {{ $item->topik ?: 'Tanpa topik' }}
                                </div>
                            </td>
                            <td>
                                {{ $item->kelas->posyandu->nama }}
                            </td>
                            <td>
                                {{ $item->tanggal->format('d-m-Y') }}
                            </td>
                            <td>
                                @if ($item->status === 'berlangsung')
                                    <span class="badge badge-solid">Berlangsung</span>
                                @else
                                    <span class="badge badge-muted">Selesai</span>
                                @endif
                            </td>
                            <td>{{ $item->jumlah_hadir }}</td>
                            <td>{{ $item->pengukuran_count }}</td>
                            <td>
                                <a
                                    href="{{ route('kader.sesi.pengukuran.create', $item) }}"
                                    class="btn btn-primary btn-sm"
                                >
                                    {{ $item->status === 'berlangsung' ? 'Input Pengukuran' : 'Lihat Hasil' }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt">
            {{ $sesi->links() }}
        </div>
    @endif
</div>
@endsection
