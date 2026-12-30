@extends('layouts.app')

@section('title', 'Kehadiran Peserta')
@section('subtitle', 'Daftar sesi kelas untuk pencatatan kehadiran Balita.')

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

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Daftar sesi kelas</h2>
                <p class="muted">
                    Pilih sesi berlangsung untuk mencatat kehadiran
                    atau sesi selesai untuk melihat riwayat kehadiran.
                </p>
            </div>

            <span class="badge">{{ $sesi->total() }} sesi</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kelas dan Posyandu</th>
                        <th>Pertemuan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Jumlah Peserta</th>
                        <th>Data Kehadiran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($sesi as $index => $item)
                        <tr>
                            <td>{{ $sesi->firstItem() + $index }}</td>

                            <td>
                                <strong>{{ $item->kelas->nama }}</strong>
                                <div class="muted small">
                                    {{ $item->kelas->posyandu->nama }}
                                </div>
                            </td>

                            <td>
                                Ke-{{ $item->pertemuan_ke }}
                                <div class="muted small">
                                    {{ $item->topik ?: 'Tanpa topik' }}
                                </div>
                            </td>

                            <td>
                                {{ $item->tanggal->translatedFormat('d M Y') }}
                                <div class="muted small">
                                    {{ $item->jam() }} WIB
                                </div>
                            </td>

                            <td>
                                <span class="badge {{ $item->badgeClass() }}">
                                    {{ $item->statusLabel() }}
                                </span>
                            </td>

                            <td>{{ $item->kelas->peserta_count }} Balita</td>

                            <td>{{ $item->kehadiran_count }} data</td>

                            <td>
                                <a
                                    href="{{ route('kader.sesi.show', $item) }}"
                                    class="btn btn-primary btn-sm"
                                >
                                    {{ $item->status === 'berlangsung' ? 'Catat Kehadiran' : 'Lihat Kehadiran' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty">
                                Belum ada sesi berlangsung atau selesai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sesi->hasPages())
            <div class="mt">
                {{ $sesi->links() }}
            </div>
        @endif
    </div>
@endsection