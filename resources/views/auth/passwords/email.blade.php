@extends('layouts.auth_modern')

@section('title', 'Lupa Password - Inventaris App')
@section('form-title', 'Lupa Password')
@section('form-subtitle', 'Masukkan email Anda untuk reset password')

@section('content')
@if (session('status'))
    <div class="alert alert-success" role="alert">
        {{ session('status') }}
    </div>
@endif

<form method="POST" action="{{ route('password.email') }}">
    @csrf

    <div class="form-group">
        <label for="email" class="form-label">Alamat Email</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-envelope"></i></span>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus placeholder="Masukkan alamat email Anda">
        </div>
        @error('email')
        <span class="invalid-feedback" role="alert">
            <strong>{{ $message }}</strong>
        </span>
        @enderror
    </div>

    <button type="submit" class="btn btn-primary-custom">
        Kirim Link Reset Password
    </button>
    
    <div class="back-to-login">
        Kembali ke <a href="{{ route('login') }}">Halaman Login</a>
    </div>
</form>
@endsection
