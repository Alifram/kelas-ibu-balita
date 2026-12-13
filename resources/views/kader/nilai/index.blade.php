@extends('layouts.app')

@section('title', 'Penilaian Pre-test dan Post-test')
@section('subtitle', 'Daftar sesi kelas yang dapat diberikan penilaian.')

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
                <h2>Daftar sesi penilaian</h2>
                <p class="muted">
                    Pilih sesi untuk mengisi nilai pre-test atau post-test
                    peserta yang hadir.
                </p>
            </div>

            <span class="badge">
                {{ $sesi->total() }} sesi
            </span>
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
                        <th>Peserta Hadir</th>
                        <th>Data Nilai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($sesi as $index => $item)
                        <tr>
                            <td>
                                {{ $sesi->firstItem() + $index }}
                            </td>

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

                            <td>
                                {{ $item->jumlah_balita_hadir }} Balita
                            </td>

                            <td>
                                {{ $item->nilai_tes_count }} data
                            </td>

                            <td>
                                <div class="toolbar">
                                    <a
                                        href="{{ route('kader.nilai.edit', [
                                            'sesi' => $item,
                                            'jenis' => 'pre',
                                        ]) }}"
                                        class="btn btn-outline btn-sm"
                                    >
                                        Pre-test
                                    </a>

                                    <a
                                        href="{{ route('kader.nilai.edit', [
                                            'sesi' => $item,
                                            'jenis' => 'post',
                                        ]) }}"
                                        class="btn btn-primary btn-sm"
                                    >
                                        Post-test
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty">
                                Belum ada sesi yang dapat diberikan penilaian.
                                Sesi harus berstatus berlangsung atau selesai.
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
