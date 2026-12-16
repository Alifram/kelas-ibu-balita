<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Kelas Balita') &bull; Kelas Balita</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="role-{{ auth()->user()->role }}">
<div class="app">
    @include('partials.sidebar')

    <main class="main">
        <header class="page-header">
            <div>
                <h1>@yield('title')</h1>
                <p class="muted">@yield('subtitle')</p>
            </div>

            <div class="header-right">
                <span class="chip">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                        <path d="M16 2v4M8 2v4M3 10h18"/>
                    </svg>
                    {{ now()->translatedFormat('F Y') }}
                </span>

                <span class="chip user-chip">
                    <span class="avatar">
                        {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->take(2)->map(fn ($kata) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($kata, 0, 1)))->implode('') }}
                    </span>

                    <span>
                        {{ auth()->user()->name }}
                        <small>
                            {{ [
                                'admin' => 'Admin Puskesmas',
                                'kader' => 'Kader Posyandu',
                                'ibu' => 'Ibu/Wali',
                            ][auth()->user()->role] ?? auth()->user()->role }}
                        </small>
                    </span>
                </span>
            </div>
        </header>

        @include('partials.flash')

        @yield('content')

        <footer class="page-footer">
            <span>Kelas Balita &bull; {{ config('kelasbalita.instansi', 'UPTD Puskesmas Sumbang I') }}</span>
            <span>Pembaruan terakhir: {{ now()->translatedFormat('d F Y, H.i') }} WIB</span>
        </footer>
    </main>
</div>
</body>
</html>
