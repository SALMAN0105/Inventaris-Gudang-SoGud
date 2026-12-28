@extends('layouts.kai')

@section('title', 'Detail Permintaan Bahan')

@section('content')
<div class="container-fluid">
    <div class="page-header mb-4">
        
       
    </div>

    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex align-items-center">
                    <h4 class="card-title fw-bold mb-0"><i class="fas fa-box-open text-primary me-2"></i> Informasi Lengkap Permintaan</h4>
                    <a href="{{ route('permintaan-bahan.verifikasi') }}" class="btn btn-light btn-round ms-auto border">
                        <i class="fas fa-arrow-left text-muted"></i> Kembali
                    </a>
                </div>
                
                <div class="card-body p-4">
                    <!-- Status Badge Banner -->
                    <div class="alert 
                        @if($permintaanBahan->status == 'menunggu') alert-warning 
                        @elseif($permintaanBahan->status == 'disetujui') alert-success 
                        @else alert-danger @endif 
                        d-flex align-items-center rounded-3 mb-4" role="alert">
                        
                        <i class="fas 
                            @if($permintaanBahan->status == 'menunggu') fa-clock 
                            @elseif($permintaanBahan->status == 'disetujui') fa-check-circle 
                            @else fa-times-circle @endif 
                            fs-3 me-3"></i>
                        <div>
                            <h5 class="alert-heading fw-bold mb-0">Status Permintaan: {{ ucfirst($permintaanBahan->status) }}</h5>
                            @if($permintaanBahan->status == 'menunggu')
                                <small>Permintaan ini sedang menunggu proses verifikasi.</small>
                            @elseif($permintaanBahan->status == 'disetujui')
                                <small>Permintaan ini telah disetujui.</small>
                            @else
                                <small>Permintaan ini telah ditolak.</small>
                            @endif
                        </div>
                    </div>

                    <!-- Detail Grid -->
                    <div class="row g-4">
                        <!-- Kolom Kiri -->
                        <div class="col-md-6">
                            <div class="d-flex flex-column gap-3">
                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-user-circle text-secondary me-2"></i>Nama Pegawai</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">{{ $permintaanBahan->user->name ?? '-' }}</div>
                                </div>
                                
                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-flask text-secondary me-2"></i>Nama Bahan</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">{{ $permintaanBahan->bahan->nama_bahan ?? '-' }}</div>
                                </div>

                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-cubes text-secondary me-2"></i>Jumlah Diminta</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">
                                        <span class="badge bg-primary px-3 py-2 fs-6">{{ $permintaanBahan->jumlah }} {{ $permintaanBahan->satuan }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Kolom Kanan -->
                        <div class="col-md-6">
                            <div class="d-flex flex-column gap-3">
                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-calendar-plus text-secondary me-2"></i>Tanggal Permintaan</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">{{ \Carbon\Carbon::parse($permintaanBahan->tanggal_permintaan)->translatedFormat('d F Y, H:i') }}</div>
                                </div>
                                
                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-calendar-check text-secondary me-2"></i>Rencana Tanggal Keluar</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">{{ $permintaanBahan->tanggal_keluar ? \Carbon\Carbon::parse($permintaanBahan->tanggal_keluar)->translatedFormat('d F Y') : '-' }}</div>
                                </div>

                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-chalkboard-teacher text-secondary me-2"></i>Instruktur</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">{{ $permintaanBahan->instruktur ?? '-' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Keterangan Section -->
                    <div class="mt-4 pt-3 border-top">
                        <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-align-left text-secondary me-2"></i>Keterangan / Catatan</small>
                        <div class="bg-light rounded-3 p-3 mt-2 border">
                            <p class="mb-0 text-dark" style="font-size: 15px;">{{ $permintaanBahan->keterangan ?? 'Tidak ada keterangan tambahan yang dilampirkan.' }}</p>
                        </div>
                    </div>

                    <!-- Footer Action -->
                    <div class="mt-5 pt-3 border-top d-flex justify-content-end">
                        <a href="{{ route('permintaan-bahan.export-bukti', $permintaanBahan->id) }}" class="btn btn-primary btn-lg rounded-pill px-4 shadow-sm">
                            <i class="fas fa-file-word me-2"></i> Export Bukti (DOCX)
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Styling tambahan untuk UI yang rapi */
    .gap-3 { gap: 1.5rem !important; }
    .btn-round { border-radius: 50px; }
    .alert { border: none; }
    .alert-warning { background-color: #fff3cd; color: #856404; }
    .alert-success { background-color: #d4edda; color: #155724; }
    .alert-danger { background-color: #f8d7da; color: #721c24; }
</style>
@endsection