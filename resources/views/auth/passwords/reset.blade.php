@extends('layouts.auth_modern')

@section('title', 'Reset Password - Inventaris App')
@section('form-title', 'Reset Password')
@section('form-subtitle', 'Buat password baru Anda')

@section('content')
<form method="POST" action="{{ route('password.update') }}">
    @csrf

    <input type="hidden" name="token" value="{{ $token }}">

    <div class="form-group">
        <label for="email" class="form-label">Alamat Email</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-envelope"></i></span>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ $email ?? old('email') }}" required autocomplete="email" autofocus placeholder="Masukkan alamat email Anda">
        </div>
        @error('email')
        <span class="invalid-feedback" role="alert">
            <strong>{{ $message }}</strong>
        </span>
        @enderror
    </div>

    <div class="form-group">
        <label for="password" class="form-label">Password Baru</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-lock"></i></span>
            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="new-password" placeholder="Masukkan password baru">
            <span class="password-toggle"><i class="fas fa-eye"></i></span>
        </div>
        @error('password')
        <span class="invalid-feedback" role="alert">
            <strong>{{ $message }}</strong>
        </span>
        @enderror
    </div>

    <div class="form-group">
        <label for="password-confirm" class="form-label">Konfirmasi Password Baru</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-lock"></i></span>
            <input id="password-confirm" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password" placeholder="Konfirmasi password baru">
            <span class="password-toggle"><i class="fas fa-eye"></i></span>
        </div>
    </div>

    <button type="submit" class="btn btn-primary-custom">
        Reset Password
    </button>
</form>
@endsection
