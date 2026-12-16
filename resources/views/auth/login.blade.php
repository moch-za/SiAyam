@extends('layouts.app')

@section('title', 'Masuk Sistem')

@section('content')
<div class="login-wrapper">
    <div class="login-card">
        <div class="login-header">
            <span class="badge badge-gold-solid">UMKM SIAYAM &bull; BLANG PULO</span>
            <h1>SiAyam</h1>
            <p>Sistem kasir digital &amp; manajemen keuangan</p>
        </div>

        <div class="login-body">
            <h2 style="margin: 0 0 18px 0; font-size: 1.15rem; font-weight: 700;">Masuk ke Akun Pengguna</h2>

            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}">
                @csrf

                <div class="form-group">
                    <label for="username" class="form-label">Username</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        class="form-control"
                        value="{{ old('username') }}"
                        placeholder="username"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group" style="margin-bottom: 18px;">
                    <label for="password" class="form-label">Password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        class="form-control"
                        placeholder="••••••••••"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-red btn-full">
                    Masuk ke Sistem
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
