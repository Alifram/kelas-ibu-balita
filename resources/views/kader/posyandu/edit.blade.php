@extends('layouts.app')

@section('title', 'Informasi Posyandu')
@section('subtitle', 'Informasi Posyandu tempat Anda bertugas')

@section('content')
    <div class="card">
        <div class="card-head">
            <div>
                <h2>{{ $posyandu->nama }}</h2>
                <p class="muted">Informasi Posyandu Anda</p>
            </div>
        </div>

        <div class="form-grid">
            <div class="field">
                <label>Nama Posyandu</label>
                <p>{{ $posyandu->nama }}</p>
            </div>

            <div class="field">
                <label>Desa</label>
                <p>{{ $posyandu->desa }}</p>
            </div>

            <div class="field">
                <label>Alamat</label>
                <p>{{ $posyandu->alamat ?: 'Belum tersedia' }}</p>
            </div>

            <div class="field">
                <label>Ketua Posyandu</label>
                <p>{{ $posyandu->ketua ?: 'Belum tersedia' }}</p>
            </div>

            <div class="field">
                <label>Nomor HP</label>
                <p>{{ $posyandu->no_hp ?: 'Belum tersedia' }}</p>
            </div>

            <div class="field">
                <label>Jadwal Pelayanan</label>
                <p>{{ $posyandu->jadwal_pelayanan ?: 'Belum tersedia' }}</p>
            </div>
        </div>

        <div class="alert mt">
            Informasi Posyandu dikelola oleh Admin Puskesmas.
            Hubungi Admin jika terdapat data yang perlu diperbarui.
        </div>
    </div>
@endsection