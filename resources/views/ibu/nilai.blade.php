@extends('layouts.app')

@section('title', 'Nilai Tes')
@section('subtitle', 'Lihat hasil pre-test dan post-test serta riwayat evaluasi pembelajaran Anda')

@section('content')
    @if (! $terakhir)
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Hasil Evaluasi</h2>
                    <p class="muted">Informasi hasil pembelajaran</p>
                </div>
            </div>

            <div class="empty">
                <strong>Hasil evaluasi belum tersedia.</strong>
                <p class="muted">
                    Nilai akan muncul setelah kader menginput hasil tes Anda.
                </p>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Nilai Terakhir</h2>
                    <p class="muted">
                        {{ $terakhir->sesiKelas?->kelas?->nama ?? 'Kelas tidak tersedia' }}
                        &bull;
                        {{ $terakhir->sesiKelas?->tanggal?->translatedFormat('F Y') ?? '-' }}
                    </p>
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <p class="muted">Pre-test</p>
                    <p class="big-score">
                        {{ $terakhir->pretest !== null ? $terakhir->pretest : '-' }}
                        <span class="muted">/ 100</span>
                    </p>
                </div>

                <div>
                    <p class="muted">Post-test</p>
                    <p class="big-score">
                        {{ $terakhir->posttest !== null ? $terakhir->posttest : '-' }}
                        <span class="muted">/ 100</span>
                    </p>
                </div>
            </div>

            @if ($terakhir->peningkatan() !== null)
                <div class="alert mt">
                    Hasil evaluasi
                    <strong>
                        {{ $terakhir->peningkatan() >= 0 ? 'naik' : 'turun' }}
                        {{ number_format(abs($terakhir->peningkatan()), 2, ',', '.') }} poin
                    </strong>
                    dibandingkan nilai pre-test.
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Riwayat Nilai</h2>
                    <p class="muted">
                        Nilai yang dicatat oleh kader dari hasil tes peserta.
                    </p>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Kelas / Tanggal Tes</th>
                            <th>Pre-test</th>
                            <th>Post-test</th>
                            <th>Perubahan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($nilai as $item)
                            <tr>
                                <td>
                                    <strong>
                                        {{ $item->sesiKelas?->kelas?->nama ?? 'Kelas tidak tersedia' }}
                                    </strong>

                                    <p class="muted">
                                        Sesi {{ $item->sesiKelas?->pertemuan_ke ?? '-' }}
                                        &bull;
                                        {{ $item->sesiKelas?->tanggal?->translatedFormat('d F Y') ?? '-' }}
                                    </p>
                                </td>

                                <td>
                                    {{ $item->pretest !== null ? $item->pretest : '-' }}
                                </td>

                                <td>
                                    {{ $item->posttest !== null ? $item->posttest : '-' }}
                                </td>

                                <td>
                                    @if ($item->peningkatan() !== null)
                                        {{ $item->peningkatan() > 0 ? '+' : '' }}{{ number_format($item->peningkatan(), 2, ',', '.') }}
                                        poin
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty">
                                    Belum ada riwayat nilai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <p class="muted small mt">
                Total {{ $nilai->count() }} sesi dinilai.
                Rata-rata pre-test: {{ number_format($rataPre, 1, ',', '.') }}.
                Rata-rata post-test: {{ number_format($rataPost, 1, ',', '.') }}.
            </p>
        </div>

        <div class="alert">
            Nilai menunjukkan pemahaman terhadap materi pembelajaran,
            bukan penilaian kemampuan mengasuh atau kondisi kesehatan anak.
            Jika terdapat kekeliruan nilai, silakan hubungi kader Posyandu.
        </div>
    @endif
@endsection