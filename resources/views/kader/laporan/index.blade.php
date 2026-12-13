@extends('layouts.app')

@section('title', 'Laporan Kelas')
@section('subtitle', 'Susun laporan dari sesi yang sudah selesai dan kirim ke Puskesmas')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Sesi selesai</h2>
                <p class="muted">Setiap sesi memiliki satu laporan.</p>
            </div>
            <span class="badge">{{ $sesi->total() }} sesi</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kelas / sesi</th>
                        <th>Posyandu</th>
                        <th>Tanggal</th>
                        <th>Status laporan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sesi as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->kelas->kelompok_usia }}</strong>
                                <p class="muted">
                                    Sesi {{ $item->pertemuan_ke }} -
                                    {{ $item->topik }}
                                </p>
                            </td>

                            <td>
                                {{ $item->kelas->posyandu->nama ?? '-' }}
                            </td>

                            <td>
                                {{ $item->tanggal?->translatedFormat('d M Y') ?? '-' }}
                            </td>

                            <td>
                                @if (! $item->laporan)
                                    <span class="badge badge-warn">
                                        Belum dibuat
                                    </span>
                                @elseif ($item->laporan->status === 'draf')
                                    <span class="badge badge-muted">
                                        Draf
                                    </span>
                                @else
                                    <span class="badge">
                                        Terkirim
                                    </span>
                                @endif
                            </td>

                            <td class="actions">
                                <a href="{{ route('kader.laporan.create', $item) }}">
                                    @if ($item->laporan?->status === 'terkirim')
                                        Lihat
                                    @elseif ($item->laporan)
                                        Lanjutkan draf
                                    @else
                                        Buat laporan
                                    @endif
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada sesi yang selesai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $sesi->links() }}
    </div>
@endsection
