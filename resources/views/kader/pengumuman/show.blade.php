@extends('layouts.app')

@section('title', 'Detail Pengumuman')
@section('subtitle', 'Informasi lengkap pengumuman')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $pengumuman->judul }}</h2>
                <p class="muted">
                    {{ $pengumuman->kelas?->nama ?? 'Pengumuman umum' }}
                    &bull;
                    {{ $pengumuman->created_at->translatedFormat('d F Y, H.i') }}
                </p>
            </div>
        </div>

        <div style="white-space:pre-line; line-height:1.8">{{ $pengumuman->isi }}</div>

        <div class="actions" style="margin-top:24px">
            <a href="{{ route('kader.pengumuman.index') }}" class="btn">
                Kembali ke Pengumuman
            </a>
        </div>
    </div>
@endsection
