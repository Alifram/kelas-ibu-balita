@extends('layouts.auth')

@section('title', 'Login')

@section('content')
    <h2>Login</h2>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="field">
            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="Enter your email"
                autocomplete="username"
                required
                autofocus
            >
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
            >

            <label class="small">
                <input
                    type="checkbox"
                    onclick="document.getElementById('password').type = this.checked ? 'text' : 'password'"
                >
                Tampilkan password
            </label>
        </div>

        <p class="small muted">
            Lupa password? Hubungi Admin Puskesmas.
        </p>

        <button type="submit" class="btn btn-primary">
            Sign In
        </button>
    </form>
@endsection