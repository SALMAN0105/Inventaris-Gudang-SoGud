@extends('layouts.auth_modern')

@section('title', 'Pendaftaran Berhasil - Inventaris App')
@section('form-title', 'Pendaftaran Berhasil!')
@section('form-subtitle', 'Langkah selanjutnya untuk akun Anda')

@section('content')
<div class="text-center">
    <div class="mb-4">
        <i class="fas fa-check-circle fa-5x text-success"></i>
    </div>
    
    <h4 class="mb-3">Akun Anda Telah Terdaftar</h4>
    
    <div class="alert alert-info py-3 mb-4">
        <p class="mb-0">Registrasi Anda sedang menunggu <strong>verifikasi dari Administrator</strong>. Anda akan dapat login setelah akun Anda disetujui.</p>
    </div>
    
    <p class="text-muted mb-4">Terima kasih telah mendaftar di sistem manajemen inventaris kami. Silakan hubungi admin jika Anda memerlukan akses mendesak.</p>
    
    <a href="{{ route('login') }}" class="btn btn-primary-custom">
        <i class="fas fa-arrow-left me-2"></i> Kembali ke Login
    </a>
</div>
@endsection
