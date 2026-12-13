@extends('layouts.app')

@section('title', 'Manajemen Kelas')
@section('subtitle', $kelas->exists
    ? 'Ubah kelas ' . $kelas->nama . ' • Posyandu ' . ($kelas->posyandu?->nama ?? '-')
    : 'Buat kelas baru beserta jadwal sesi pertama')

@section('content')
    {{-- FORM DATA KELAS --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $kelas->exists ? 'Ubah kelas' : 'Buat kelas' }}</h2>
                <p class="muted">Kolom bertanda * wajib diisi.</p>
            </div>

            <span class="badge">
                {{ $kelas->exists ? ucfirst($kelas->status) : 'Baru' }}
            </span>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Data belum dapat disimpan.</strong>
                <p>Periksa kembali beberapa isian berikut:</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ $kelas->exists
                ? route('admin.kelas.update', $kelas)
                : route('admin.kelas.store') }}"
        >
            @csrf

            @if ($kelas->exists)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="field full">
                    <label for="nama">Nama kelas *</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        value="{{ old('nama', $kelas->nama) }}"
                        placeholder="Contoh: Kelas Balita Melati"
                        maxlength="100"
                        required
                    >
                    @error('nama')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="posyandu_id">Posyandu *</label>
                    <select id="posyandu_id" name="posyandu_id" required>
                        <option value="">Pilih Posyandu</option>

                        @foreach ($posyandu as $p)
                            <option
                                value="{{ $p->id }}"
                                @selected((string) old('posyandu_id', $kelas->posyandu_id) === (string) $p->id)
                            >
                                {{ $p->nama }} - {{ $p->desa }}
                            </option>
                        @endforeach
                    </select>
                    @error('posyandu_id')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="kelompok_usia">Kelompok usia *</label>
                    <select id="kelompok_usia" name="kelompok_usia" required>
                        <option value="">Pilih kelompok usia</option>

                        @foreach (\App\Models\Kelas::KELOMPOK_USIA as $kode => $label)
                            <option
                                value="{{ $kode }}"
                                @selected(old('kelompok_usia', $kelas->kelompok_usia) === $kode)
                            >
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('kelompok_usia')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field full">
                    <label for="kader_id">Kader penanggung jawab *</label>
                    <select id="kader_id" name="kader_id" required>
                        <option value="">Pilih kader</option>

                        @foreach ($kader as $namaPosyandu => $daftar)
                            <optgroup label="Posyandu {{ $namaPosyandu }}">
                                @foreach ($daftar as $k)
                                    <option
                                        value="{{ $k->id }}"
                                        @selected((string) old('kader_id', $kelas->kader_id) === (string) $k->id)
                                    >
                                        {{ $k->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('kader_id')
                        <span class="error">{{ $message }}</span>
                    @enderror

                    <small class="muted">
                        Pilih Kader aktif dari Posyandu yang sama dengan kelas.
                    </small>
                </div>

                @unless ($kelas->exists)
                    <div class="field full">
                        <label for="topik">Topik sesi pertama *</label>
                        <input
                            type="text"
                            id="topik"
                            name="topik"
                            value="{{ old('topik') }}"
                            placeholder="Contoh: Pengenalan menu MPASI"
                            maxlength="150"
                            required
                        >
                        @error('topik')
                            <span class="error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="tanggal">Tanggal sesi pertama *</label>
                        <input
                            type="date"
                            id="tanggal"
                            name="tanggal"
                            value="{{ old('tanggal') }}"
                            min="{{ now()->toDateString() }}"
                            required
                        >
                        @error('tanggal')
                            <span class="error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field">
                        <label>Waktu sesi pertama *</label>
                        <div class="toolbar">
                            <input
                                type="time"
                                name="jam_mulai"
                                value="{{ old('jam_mulai', '09:00') }}"
                                required
                            >
                            <span>s.d.</span>
                            <input
                                type="time"
                                name="jam_selesai"
                                value="{{ old('jam_selesai', '10:30') }}"
                                required
                            >
                        </div>

                        @error('jam_mulai')
                            <span class="error">{{ $message }}</span>
                        @enderror

                        @error('jam_selesai')
                            <span class="error">{{ $message }}</span>
                        @enderror
                    </div>
                @endunless

                <div class="field">
                    <label for="kapasitas">Kapasitas peserta *</label>
                    <input
                        type="number"
                        id="kapasitas"
                        name="kapasitas"
                        value="{{ old('kapasitas', $kelas->kapasitas ?? 20) }}"
                        min="1"
                        max="50"
                        required
                    >
                    @error('kapasitas')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="status">Status kelas *</label>
                    <select id="status" name="status" required>
                        <option
                            value="aktif"
                            @selected(old('status', $kelas->status ?? 'aktif') === 'aktif')
                        >
                            Aktif
                        </option>
                        <option
                            value="nonaktif"
                            @selected(old('status', $kelas->status ?? '') === 'nonaktif')
                        >
                            Nonaktif
                        </option>
                    </select>
                    @error('status')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field full">
                    <label for="lokasi">Lokasi kegiatan *</label>
                    <input
                        type="text"
                        id="lokasi"
                        name="lokasi"
                        value="{{ old('lokasi', $kelas->lokasi) }}"
                        placeholder="Contoh: Balai Posyandu Melati, RW 02"
                        maxlength="150"
                        required
                    >
                    @error('lokasi')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <p class="muted small mt">
                Jadwal kelas akan menjadi informasi bagi Kader dan peserta kelas terkait.
            </p>

            <div class="form-actions">
                <a href="{{ route('admin.kelas.index') }}" class="btn btn-outline">
                    Batal
                </a>

                <button type="submit" class="btn btn-primary">
                    {{ $kelas->exists ? 'Simpan perubahan' : 'Simpan kelas' }}
                </button>
            </div>
        </form>
    </div>

    {{-- PENGELOLAAN SESI HANYA UNTUK KELAS YANG SUDAH ADA --}}
    @if ($kelas->exists)
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Tambah jadwal sesi</h2>
                    <p class="muted">
                        Tambahkan pertemuan berikutnya untuk kelas {{ $kelas->nama }}.
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.kelas.sesi.store', $kelas) }}">
                @csrf

                <div class="form-grid">
                    <div class="field full">
                        <label for="topik_sesi">Topik sesi *</label>
                        <input
                            type="text"
                            id="topik_sesi"
                            name="topik"
                            value="{{ old('topik') }}"
                            placeholder="Contoh: Pemberian MPASI sesuai usia"
                            maxlength="150"
                            required
                        >
                        @error('topik')
                            <span class="error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="tanggal_sesi">Tanggal sesi *</label>
                        <input
                            type="date"
                            id="tanggal_sesi"
                            name="tanggal"
                            value="{{ old('tanggal') }}"
                            min="{{ now()->toDateString() }}"
                            required
                        >
                        @error('tanggal')
                            <span class="error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field">
                        <label>Waktu sesi *</label>
                        <div class="toolbar">
                            <input
                                type="time"
                                name="jam_mulai"
                                value="{{ old('jam_mulai', '09:00') }}"
                                required
                            >
                            <span>s.d.</span>
                            <input
                                type="time"
                                name="jam_selesai"
                                value="{{ old('jam_selesai', '11:00') }}"
                                required
                            >
                        </div>

                        @error('jam_mulai')
                            <span class="error">{{ $message }}</span>
                        @enderror

                        @error('jam_selesai')
                            <span class="error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        Tambahkan sesi
                    </button>
                </div>
            </form>
        </div>

        {{-- DAFTAR JADWAL SESI --}}
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Jadwal sesi kelas</h2>
                    <p class="muted">
                        Kelola jadwal dan lihat riwayat pelaksanaan setiap pertemuan.
                    </p>
                </div>

                <span class="badge">{{ $kelas->sesiKelas->count() }} sesi</span>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Sesi</th>
                            <th>Topik</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($kelas->sesiKelas as $sesi)
                            <tr>
                                <td>
                                    <strong>Sesi {{ $sesi->pertemuan_ke }}</strong>
                                </td>

                                <td>{{ $sesi->topik ?? '-' }}</td>

                                <td>
                                    {{ $sesi->tanggal->translatedFormat('d M Y') }}
                                </td>

                                <td>{{ $sesi->jam() }}</td>

                                <td>
                                    <span class="badge {{ $sesi->badgeClass() }}">
                                        {{ $sesi->statusLabel() }}
                                    </span>
                                </td>

                                <td>
                                    @if ($sesi->status === 'terjadwal')
                                        <div class="toolbar">
                                            <a
                                                href="{{ route('admin.sesi.edit', $sesi) }}"
                                                class="btn btn-outline btn-sm"
                                            >
                                                Ubah
                                            </a>

                                            <form
                                                method="POST"
                                                action="{{ route('admin.sesi.destroy', $sesi) }}"
                                                onsubmit="return confirm('Yakin ingin menghapus jadwal sesi ini?')"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="btn btn-outline btn-sm"
                                                >
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="muted small">
                                            Tidak dapat diubah
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">
                                    Belum ada sesi kelas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <p class="muted small mt">
                Sesi yang sudah dimulai atau selesai tidak dapat diubah.
                Penghapusan sesi terjadwal tetap memerlukan pemeriksaan riwayat
                kehadiran, nilai tes, pengukuran, dan laporan.
            </p>
        </div>
    @endif
@endsection
