@extends('layouts.auth_modern')

@section('title', 'Verifikasi Email - Inventaris App')
@section('form-title', 'Verifikasi Email Anda')
@section('form-subtitle', 'Silakan verifikasi email Anda untuk melanjutkan')

@section('content')
@if (session('resent'))
    <div class="alert alert-success" role="alert">
        Link verifikasi baru telah dikirim ke alamat email Anda.
    </div>
@endif

<p class="mb-4">Sebelum melanjutkan, silakan periksa email Anda untuk link verifikasi. Jika Anda tidak menerima email tersebut,</p>

<form class="d-inline" method="POST" action="{{ route('verification.resend') }}">
    @csrf
    <button type="submit" class="btn btn-primary-custom">
        Klik di sini untuk meminta ulang
    </button>
</form>
@endsection
