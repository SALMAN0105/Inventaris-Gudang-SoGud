@extends('layouts.auth_modern')

@section('title', 'Register - Inventaris App')
@section('form-title', 'Buat Akun Baru')
@section('form-subtitle', 'Silakan lengkapi data diri Anda')

@section('content')
<form method="POST" action="{{ route('register') }}">
    @csrf

    <div class="form-group">
        <label for="name" class="form-label">Nama Lengkap</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-user"></i></span>
            <input id="name" type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required autocomplete="name" autofocus placeholder="Masukkan nama lengkap">
        </div>
        @error('name')
        <span class="invalid-feedback" role="alert">
            <strong>{{ $message }}</strong>
        </span>
        @enderror
    </div>

    <div class="form-group">
        <label for="email" class="form-label">Alamat Email</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-envelope"></i></span>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="Masukkan alamat email">
        </div>
        @error('email')
        <span class="invalid-feedback" role="alert">
            <strong>{{ $message }}</strong>
        </span>
        @enderror
    </div>

    <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-lock"></i></span>
            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="new-password" placeholder="Buat password">
            <span class="password-toggle"><i class="fas fa-eye"></i></span>
        </div>
        <div class="password-requirements mt-1">
            <small class="text-muted"><i class="fas fa-info-circle me-1"></i> Syarat password: minimal 8 karakter</small>
        </div>
        @error('password')
        <span class="invalid-feedback" role="alert">
            <strong>{{ $message }}</strong>
        </span>
        @enderror
    </div>

    <div class="form-group">
        <label for="password-confirm" class="form-label">Konfirmasi Password</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-lock"></i></span>
            <input id="password-confirm" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password" placeholder="Konfirmasi password">
            <span class="password-toggle"><i class="fas fa-eye"></i></span>
        </div>
    </div>

    <button type="submit" class="btn btn-primary-custom">
        Daftar
    </button>
    
    <div class="back-to-login">
        Sudah punya akun? <a href="{{ route('login') }}">Masuk disini</a>
    </div>
</form>
@endsection
