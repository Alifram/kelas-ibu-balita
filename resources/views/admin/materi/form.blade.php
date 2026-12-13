@extends('layouts.app')

@section('title', 'Manajemen Materi')
@section('subtitle', $materi->exists
    ? 'Ubah materi ' . $materi->judul
    : 'Unggah materi baru ke pustaka')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $materi->exists ? 'Ubah materi' : 'Unggah materi baru' }}</h2>
                <p class="muted">
                    Isi artikel, unggah berkas, atau gunakan keduanya.
                </p>
            </div>
        </div>

        <form
            method="POST"
            action="{{ $materi->exists
                ? route('admin.materi.update', $materi)
                : route('admin.materi.store') }}"
            enctype="multipart/form-data"
        >
            @csrf

            @if ($materi->exists)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="field full">
                    <label for="judul">Judul materi *</label>
                    <input
                        type="text"
                        id="judul"
                        name="judul"
                        value="{{ old('judul', $materi->judul) }}"
                        maxlength="150"
                        required
                        class="@error('judul') is-invalid @enderror"
                    >
                    @error('judul')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="kategori">Kategori *</label>
                    <select
                        id="kategori"
                        name="kategori"
                        required
                        class="@error('kategori') is-invalid @enderror"
                    >
                        <option value="">Pilih kategori</option>

                        @foreach (\App\Models\Materi::KATEGORI as $kat)
                            <option
                                value="{{ $kat }}"
                                @selected(old('kategori', $materi->kategori) === $kat)
                            >
                                {{ $kat }}
                            </option>
                        @endforeach
                    </select>

                    @error('kategori')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="kelompok_usia">Kelompok usia sasaran</label>
                    <select
                        id="kelompok_usia"
                        name="kelompok_usia"
                        class="@error('kelompok_usia') is-invalid @enderror"
                    >
                        <option value="">Semua usia</option>

                        @foreach (\App\Models\Kelas::KELOMPOK_USIA as $kode => $label)
                            <option
                                value="{{ $kode }}"
                                @selected(old('kelompok_usia', $materi->kelompok_usia) === $kode)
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
                    <label for="deskripsi">Deskripsi singkat</label>
                    <input
                        type="text"
                        id="deskripsi"
                        name="deskripsi"
                        value="{{ old('deskripsi', $materi->deskripsi) }}"
                        maxlength="500"
                        class="@error('deskripsi') is-invalid @enderror"
                    >

                    @error('deskripsi')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field full">
                    <label for="berkas">
                        Berkas materi
                        @if ($materi->file_path)
                            (kosongkan jika tidak ingin mengganti)
                        @endif
                    </label>

                    <input
                        type="file"
                        id="berkas"
                        name="berkas"
                        accept=".pdf,.mp4,.webm,.jpg,.jpeg,.png,.doc,.docx,.ppt,.pptx"
                        class="@error('berkas') is-invalid @enderror"
                    >

                    <span class="hint">
                        Format: PDF, MP4, WEBM, JPG, JPEG, PNG, DOC, DOCX, PPT, PPTX.
                        Maksimal 10 MB.

                        @if ($materi->file_path)
                            <br>
                            Berkas saat ini:
                            <strong>{{ $materi->file_nama }}</strong>
                            ({{ $materi->ukuranLabel() }})
                        @endif
                    </span>

                    @error('berkas')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field full">
                    <label for="konten">Isi artikel</label>
                    <textarea
                        id="konten"
                        name="konten"
                        rows="8"
                        placeholder="Tulis isi materi di sini jika tidak mengunggah berkas."
                        class="@error('konten') is-invalid @enderror"
                    >{{ old('konten', $materi->konten) }}</textarea>

                    <span class="hint">
                        Isi artikel wajib tersedia jika tidak ada berkas materi.
                    </span>

                    @error('konten')
                        <span class="error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.materi.index') }}" class="btn btn-outline">
                    Batal
                </a>

                <button type="submit" class="btn btn-primary">
                    {{ $materi->exists ? 'Simpan perubahan' : 'Unggah materi' }}
                </button>
            </div>
        </form>
    </div>
@endsection
