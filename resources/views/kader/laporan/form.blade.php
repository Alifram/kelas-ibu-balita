@extends('layouts.app')

@section('title', 'Form Laporan Kelas')
@section('subtitle', 'Periksa ringkasan sesi dan lengkapi catatan laporan')

@section('content')
    @php
        $terkirim = $laporan && $laporan->status === 'terkirim';
    @endphp

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Informasi sesi</h2>
                <p class="muted">
                    {{ $sesi->kelas->kelompok_usia }}
                    - Pertemuan {{ $sesi->pertemuan_ke }}
                </p>
            </div>

            @if ($terkirim)
                <span class="badge">Terkirim</span>
            @else
                <span class="badge badge-warn">
                    {{ $laporan ? 'Draf' : 'Belum dibuat' }}
                </span>
            @endif
        </div>

        <p>
            <strong>Posyandu:</strong>
            {{ $sesi->kelas->posyandu->nama ?? '-' }}
        </p>

        <p>
            <strong>Tanggal:</strong>
            {{ $sesi->tanggal?->translatedFormat('d F Y') ?? '-' }}
        </p>

        <p>
            <strong>Topik:</strong>
            {{ $sesi->topik ?? '-' }}
        </p>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Ringkasan otomatis</h2>
                <p class="muted">
                    Data dihitung dari aktivitas pada sesi ini.
                </p>
            </div>
        </div>

        <div class="stats">
            <div class="stat">
                <span>Hadir</span>
                <strong>{{ $ringkasan['jumlah_hadir'] }}</strong>
            </div>

            <div class="stat">
                <span>Tidak hadir</span>
                <strong>{{ $ringkasan['jumlah_tidak_hadir'] }}</strong>
            </div>

            <div class="stat">
                <span>Rata-rata pretest</span>
                <strong>{{ $ringkasan['rata_pretest'] ?? '-' }}</strong>
            </div>

            <div class="stat">
                <span>Rata-rata posttest</span>
                <strong>{{ $ringkasan['rata_posttest'] ?? '-' }}</strong>
            </div>

            <div class="stat">
                <span>Balita diukur</span>
                <strong>{{ $ringkasan['jumlah_diukur'] }}</strong>
            </div>

            <div class="stat">
                <span>Berisiko</span>
                <strong>{{ $ringkasan['jumlah_berisiko'] }}</strong>
            </div>
        </div>
    </div>

    @if ($terkirim)
        <div class="card">
            <h2>Catatan laporan</h2>

            <p>{{ $laporan->catatan }}</p>

            <h3>Kendala</h3>
            <p>{{ $laporan->kendala ?: '-' }}</p>

            <p class="muted">
                Dikirim pada:
                {{ $laporan->dikirim_at?->translatedFormat('d F Y H:i') ?? '-' }}
            </p>

            <a href="{{ route('kader.laporan.index') }}" class="btn">
                Kembali
            </a>
        </div>
    @else
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Catatan laporan</h2>
                    <p class="muted">
                        Lengkapi catatan sebelum menyimpan atau mengirim.
                    </p>
                </div>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Periksa kembali isian berikut:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST"
                  action="{{ route('kader.laporan.store', $sesi) }}">
                @csrf

                <div class="field">
                    <label for="catatan">Catatan kegiatan</label>
                    <textarea
                        id="catatan"
                        name="catatan"
                        rows="5"
                        maxlength="2000"
                        required
                    >{{ old('catatan', $laporan?->catatan) }}</textarea>

                    @error('catatan')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="kendala">Kendala kegiatan (opsional)</label>
                    <textarea
                        id="kendala"
                        name="kendala"
                        rows="4"
                        maxlength="1000"
                    >{{ old('kendala', $laporan?->kendala) }}</textarea>

                    @error('kendala')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-actions">
                    <button type="submit"
                            name="aksi"
                            value="draf"
                            class="btn">
                        Simpan Draf
                    </button>

                    <button type="submit"
                            name="aksi"
                            value="kirim"
                            class="btn btn-primary"
                            onclick="return confirm('Kirim laporan ini ke Admin Puskesmas? Laporan yang terkirim tidak dapat diubah.');">
                        Kirim Laporan
                    </button>

                    <a href="{{ route('kader.laporan.index') }}" class="btn">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    @endif
@endsection
