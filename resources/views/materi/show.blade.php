@extends('layouts.app')

@section('title', $materi->judul)

@section('subtitle')
    {{ $materi->kategori }}
    &bull;
    {{ $materi->tipeLabel() }}
@endsection

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $materi->judul }}</h2>

                <p class="muted">
                    {{ $materi->kategori }}
                    &bull;
                    {{ $materi->tipeLabel() }}
                </p>
            </div>

            <span class="badge badge-muted">
                {{ $materi->ukuranLabel() }}
            </span>
        </div>

        @if ($materi->deskripsi)
            <p>{{ $materi->deskripsi }}</p>
        @endif

        <div class="divider"></div>

        @if ($materi->file_path && $materi->tipe === 'video')
            <video
                src="{{ route('materi.unduh', ['materi' => $materi, 'tampil' => 1]) }}"
                controls
                style="width: 100%; border-radius: 8px;"
            >
                Browser Anda tidak mendukung pemutar video.
            </video>

        @elseif ($materi->file_path && $materi->tipe === 'gambar')
            <div style="text-align: center;">
                <img
                    src="{{ route('materi.unduh', ['materi' => $materi, 'tampil' => 1]) }}"
                    alt="{{ $materi->judul }}"
                    style="max-width: 100%; border-radius: 8px;"
                >
            </div>

        @elseif ($materi->file_path && $materi->tipe === 'pdf')
            <iframe
                src="{{ route('materi.unduh', ['materi' => $materi, 'tampil' => 1]) }}"
                title="{{ $materi->judul }}"
                style="width: 100%; height: 650px; border: 1px solid #ddd; border-radius: 8px;"
            ></iframe>
        @endif

        @if ($materi->konten)
            <div class="article mt">
                {!! nl2br(e($materi->konten)) !!}
            </div>
        @endif

        @if ($materi->file_path)
            <div class="form-actions">
                <a
                    href="{{ route('materi.unduh', $materi) }}"
                    class="btn btn-primary"
                >
                    Unduh {{ $materi->file_nama }}
                    ({{ $materi->ukuranLabel() }})
                </a>
            </div>
        @endif

        <div class="divider"></div>

        <div class="form-actions">
            <a
                href="{{ route(auth()->user()->role.'.materi.index') }}"
                class="btn btn-outline"
            >
                Kembali ke Daftar Materi
            </a>
        </div>
    </div>
@endsection
