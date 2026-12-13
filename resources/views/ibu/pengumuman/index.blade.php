@extends('layouts.app')

@section('title', 'Pengumuman')
@section('subtitle', 'Informasi terbaru dari Puskesmas dan Posyandu')

@section('content')
    <div class="card">
        <div class="list">
            @forelse ($pengumuman as $p)
                <a href="{{ route('ibu.pengumuman.show', $p) }}"
                   class="list-item"
                   style="text-decoration:none">
                    <div>
                        <strong>{{ $p->judul }}</strong>
                        <p class="muted">
                            {{ $p->kelas?->nama ?? 'Umum' }}
                            &bull;
                            {{ $p->created_at->translatedFormat('d F Y, H.i') }}
                        </p>
                    </div>
                    <span>&rsaquo;</span>
                </a>
            @empty
                <p class="empty">Belum ada pengumuman.</p>
            @endforelse
        </div>

        {{ $pengumuman->links('partials.pagination') }}
    </div>
@endsection
