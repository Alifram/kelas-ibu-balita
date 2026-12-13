@php
    $daftarKehadiran = $sesi->kehadiran->keyBy('balita_id');

    $jumlahHadir = $daftarKehadiran->where('status', 'hadir')->count();
    $jumlahSakit = $daftarKehadiran->where('status', 'sakit')->count();
    $jumlahIzin = $daftarKehadiran->where('status', 'izin')->count();
    $jumlahTidakHadir = $daftarKehadiran->where('status', 'tidak_hadir')->count();
@endphp

<div class="card">
    <div class="card-head">
        <div>
            <h2>Pencatatan Kehadiran</h2>
            <p class="muted">
                Pilih status kehadiran setiap Balita yang mengikuti sesi ini.
            </p>
        </div>

        <span class="badge">
            {{ $sesi->kelas->peserta->count() }} peserta
        </span>
    </div>

    {{-- REKAP KEHADIRAN --}}
    <div class="stats">
        <div class="stat">
            <div class="label">Hadir</div>
            <div class="value">{{ $jumlahHadir }}</div>
        </div>

        <div class="stat">
            <div class="label">Sakit</div>
            <div class="value">{{ $jumlahSakit }}</div>
        </div>

        <div class="stat">
            <div class="label">Izin</div>
            <div class="value">{{ $jumlahIzin }}</div>
        </div>

        <div class="stat">
            <div class="label">Tidak hadir</div>
            <div class="value">{{ $jumlahTidakHadir }}</div>
        </div>
    </div>

    @if ($errors->has('kehadiran'))
        <div class="alert alert-danger" role="alert">
            {{ $errors->first('kehadiran') }}
        </div>
    @endif

    @if ($errors->has('kehadiran.*'))
        <div class="alert alert-danger" role="alert">
            Terdapat kesalahan pada data kehadiran. Periksa kembali pilihan status peserta.
        </div>
    @endif

    @if ($sesi->kelas->peserta->isEmpty())
        <div class="empty">
            Belum ada Balita aktif yang terdaftar pada kelas ini.
        </div>

    @else
        @if ($sesi->status === 'berlangsung')
            <form
                method="POST"
                action="{{ route('kader.sesi.kehadiran.store', $sesi) }}"
            >
                @csrf

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Balita</th>
                                <th>Ibu / Wali</th>
                                <th>Status Kehadiran</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($sesi->kelas->peserta as $index => $balita)
                                @php
                                    $catatanKehadiran = $daftarKehadiran->get($balita->id);

                                    $statusTerpilih = old(
                                        'kehadiran.' . $balita->id . '.status',
                                        $catatanKehadiran?->status ?? 'tidak_hadir'
                                    );

                                    $catatanTerpilih = old(
                                        'kehadiran.' . $balita->id . '.catatan',
                                        $catatanKehadiran?->catatan ?? ''
                                    );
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
                                        <select
                                            name="kehadiran[{{ $balita->id }}][status]"
                                            class="form-control"
                                            required
                                        >
                                            <option
                                                value="hadir"
                                                @selected($statusTerpilih === 'hadir')
                                            >
                                                Hadir
                                            </option>

                                            <option
                                                value="sakit"
                                                @selected($statusTerpilih === 'sakit')
                                            >
                                                Sakit
                                            </option>

                                            <option
                                                value="izin"
                                                @selected($statusTerpilih === 'izin')
                                            >
                                                Izin
                                            </option>

                                            <option
                                                value="tidak_hadir"
                                                @selected($statusTerpilih === 'tidak_hadir')
                                            >
                                                Tidak Hadir
                                            </option>
                                        </select>
                                    </td>

                                    <td>
                                        <input
                                            type="text"
                                            name="kehadiran[{{ $balita->id }}][catatan]"
                                            class="form-control"
                                            value="{{ $catatanTerpilih }}"
                                            maxlength="1000"
                                            placeholder="Catatan (opsional)"
                                        >
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="toolbar mt">
                    <button type="submit" class="btn btn-primary">
                        Simpan Kehadiran
                    </button>
                </div>
            </form>

        @else
            <div class="alert alert-info" role="status">
                Kehadiran hanya dapat dicatat atau diperbarui ketika sesi sedang berlangsung.
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Balita</th>
                            <th>Ibu / Wali</th>
                            <th>Status Kehadiran</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($sesi->kelas->peserta as $index => $balita)
                            @php
                                $catatanKehadiran = $daftarKehadiran->get($balita->id);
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
                                    {{ $catatanKehadiran
                                        ? ucfirst(str_replace('_', ' ', $catatanKehadiran->status))
                                        : 'Belum dicatat' }}
                                </td>

                                <td>
                                    {{ $catatanKehadiran?->catatan ?: '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
</div>
