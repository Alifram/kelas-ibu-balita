<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') • Kelas Balita</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
<div class="auth">
    <section class="auth-left">
        <h1>Kelas Balita</h1>

        <p>
            Platform pendamping Kelas Ibu Balita: jadwal kelas,
            kehadiran, evaluasi, dan pemantauan tumbuh kembang
            dalam satu tempat.
        </p>

        <div class="instansi">
            <span class="logo">PS</span>
            <div>
                <strong>Dinas Kesehatan Pemerintah Kabupaten Banyumas</strong><br>
                {{ config('kelasbalita.instansi', 'UPTD Puskesmas Sumbang I') }}<br>
                <span class="muted small">
                    Jalan Raya Baturaden Timur, Sumbang 53183
                </span>
            </div>
        </div>
    </section>

    <section class="auth-right">
        <div class="auth-card">
            @include('partials.flash')
            @yield('content')
        </div>
    </section>
</div>
</body>
</html>