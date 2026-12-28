@extends('layouts.kai')

@section('title', 'Akun Menunggu Verifikasi')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Akun Anda Sedang Menunggu Verifikasi</h4>
            </div>
            <div class="card-body text-center">
                <div class="mb-4">
                    <i class="fas fa-hourglass-half text-warning" style="font-size: 4rem;"></i>
                </div>
                <h5>Halo, {{ auth()->user()->name }}!</h5>
                <p class="lead">Akun Anda telah terdaftar dan sedang menunggu persetujuan dari Administrator.</p>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> 
                    Silakan hubungi Administrator untuk proses verifikasi akun Anda.
                </div>
                
                <div class="mt-4">
                    <p>Email Anda: <strong>{{ auth()->user()->email }}</strong></p>
                    <p>Status: <span class="badge bg-warning text-dark">Menunggu Verifikasi</span></p>
                </div>
                
                <div class="mt-4">
                    <a href="{{ route('logout') }}" 
                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();" 
                       class="btn btn-secondary">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection