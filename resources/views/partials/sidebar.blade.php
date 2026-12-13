@php
    $user = auth()->user();

    $menus = [
        'admin' => [
            ['Ringkasan', 'admin.dashboard', null],
            ['Monitoring Posyandu', 'admin.posyandu.index', null],
            ['Manajemen Kelas', 'admin.kelas.index', null],
            ['Manajemen Materi', 'admin.materi.index', null],
            ['Distribusi Materi', 'admin.distribusi.index', null],
            ['Pre-test & Post-test', 'admin.nilai.index', null],
            ['Tumbuh Kembang', 'admin.tumbuh-kembang.index', null],
            ['Laporan Program', 'admin.laporan.index', null],
            ['Akun & Hak Akses', 'admin.akun.index', null],
            ['Pengumuman', 'admin.pengumuman.index', null],
        ],

        'kader' => [
            ['Dashboard', 'kader.dashboard', null],
            ['Informasi Posyandu', 'kader.posyandu.edit', null],
            ['Daftar Kelas', 'kader.kelas.index', null],
            ['Data Ibu/Wali', 'kader.ibu.index', 'data_peserta'],
            ['Data Balita', 'kader.balita.index', 'data_peserta'],
            ['Kehadiran Peserta', 'kader.kehadiran.index', 'kehadiran'],
            ['Input Pre/Post-test', 'kader.nilai.index', 'nilai'],
            ['Input Tumbuh Kembang', 'kader.pengukuran.index', 'tumbuh_kembang'],
            ['Materi Edukasi', 'kader.materi.index', null],
            ['Laporan Kelas', 'kader.laporan.index', 'laporan'],
            ['Profil Kader', 'profil.edit', null],
            ['Pengumuman', 'kader.pengumuman.index', null],
        ],

        'ibu' => [
            ['Beranda', 'ibu.dashboard', null],
            ['Nilai Tes', 'ibu.nilai', null],
            ['Materi', 'ibu.materi.index', null],
            ['Kesehatan Anak', 'ibu.kesehatan', null],
            ['Jadwal Kelas', 'ibu.jadwal', null],
            ['Pengumuman', 'ibu.pengumuman.index', null],
            ['Profil Saya', 'profil.edit', null],
        ],
    ];

    $footer = [
        'admin' => [
            'RUANG KERJA PUSKESMAS',
            'Pemantauan program Kelas Balita di Posyandu wilayah binaan.',
        ],
        'kader' => [
            'RUANG KERJA KADER',
            'Pencatatan kelas, kehadiran, nilai, dan tumbuh kembang.',
        ],
        'ibu' => [
            'RUANG IBU / WALI',
            'Butuh bantuan? Hubungi kader Posyandu Anda.',
        ],
    ];

    $roleMenus = $menus[$user->role] ?? [];
    $roleFooter = $footer[$user->role] ?? [
        'RUANG KERJA',
        'Selamat menggunakan aplikasi Kelas Balita.',
    ];
@endphp

<aside class="sidebar">
    <div class="brand">
        <strong>Kelas Balita</strong>
        <span>{{ config('kelasbalita.instansi', 'UPTD Puskesmas Sumbang I') }}</span>
    </div>

    <nav class="nav">
        @foreach ($roleMenus as [$label, $routeName, $hak])
            @php
                $bolehAkses = $hak === null
                    || $user->role !== 'kader'
                    || $user->hak_akses === null
                    || in_array($hak, $user->hak_akses, true);

                $grupRoute = \Illuminate\Support\Str::beforeLast($routeName, '.');

                $aktif = request()->routeIs($routeName)
                    || (
                        $grupRoute !== $routeName
                        && !in_array($grupRoute, ['admin', 'kader', 'ibu'], true)
                        && request()->routeIs($grupRoute . '.*')
                    );
            @endphp

            @if ($bolehAkses && \Illuminate\Support\Facades\Route::has($routeName))
                <a href="{{ route($routeName) }}" class="{{ $aktif ? 'active' : '' }}">
                    {{ $label }}
                </a>
            @endif
        @endforeach
    </nav>

    <div class="sidebar-footer">
        <div class="label">{{ $roleFooter[0] }}</div>
        <p>{{ $roleFooter[1] }}</p>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-link">Keluar akun</button>
        </form>
    </div>
</aside>
