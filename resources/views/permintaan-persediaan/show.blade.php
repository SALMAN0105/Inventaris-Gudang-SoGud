@extends('layouts.kai')

@section('title', 'Detail Permintaan Persediaan')

@section('content')
<div class="container-fluid">
    <div class="page-header mb-4">
        
    </div>

    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex align-items-center">
                    <h4 class="card-title fw-bold mb-0"><i class="fas fa-boxes text-primary me-2"></i> Informasi Lengkap Permintaan</h4>
                    <a href="{{ route('permintaan-persediaan.verifikasi') }}" class="btn btn-light btn-round ms-auto border">
                        <i class="fas fa-arrow-left text-muted"></i> Kembali
                    </a>
                </div>
                
                <div class="card-body p-4">
                    <!-- Status Badge Banner -->
                    <div class="alert 
                        @if($permintaanPersediaan->status == 'menunggu') alert-warning 
                        @elseif($permintaanPersediaan->status == 'disetujui') alert-success 
                        @else alert-danger @endif 
                        d-flex align-items-center rounded-3 mb-4" role="alert">
                        
                        <i class="fas 
                            @if($permintaanPersediaan->status == 'menunggu') fa-clock 
                            @elseif($permintaanPersediaan->status == 'disetujui') fa-check-circle 
                            @else fa-times-circle @endif 
                            fs-3 me-3"></i>
                        <div>
                            <h5 class="alert-heading fw-bold mb-0">Status Permintaan: {{ ucfirst($permintaanPersediaan->status) }}</h5>
                            @if($permintaanPersediaan->status == 'menunggu')
                                <small>Permintaan ini sedang menunggu proses verifikasi admin.</small>
                            @elseif($permintaanPersediaan->status == 'disetujui')
                                <small>Permintaan ini telah disetujui pada {{ \Carbon\Carbon::parse($permintaanPersediaan->tanggal_disetujui)->translatedFormat('d F Y, H:i') }}.</small>
                            @else
                                <small>Permintaan ini telah ditolak oleh admin.</small>
                            @endif
                        </div>
                    </div>

                    <!-- Peringatan Keterangan Admin (Jika ada) -->
                    @if($permintaanPersediaan->keterangan_admin)
                        <div class="alert {{ $permintaanPersediaan->status === 'ditolak' ? 'alert-danger' : 'alert-info' }} mt-2 mb-4 border-0 shadow-sm rounded-3">
                            <h6 class="fw-bold mb-1"><i class="fas fa-comment-dots me-2"></i>Catatan dari Admin:</h6>
                            <p class="mb-0" style="font-size: 15px;">{{ $permintaanPersediaan->keterangan_admin }}</p>
                        </div>
                    @endif

                    <!-- Detail Grid -->
                    <div class="row g-4">
                        <!-- Kolom Kiri -->
                        <div class="col-md-6">
                            <div class="d-flex flex-column gap-3">
                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-user-circle text-secondary me-2"></i>Nama Pegawai</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">{{ $permintaanPersediaan->user->name ?? '-' }}</div>
                                </div>
                                
                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-box text-secondary me-2"></i>Nama Persediaan</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">{{ $permintaanPersediaan->barang->nama_barang ?? '-' }}</div>
                                </div>

                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-cubes text-secondary me-2"></i>Jumlah Diminta</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">
                                        <span class="badge bg-secondary px-3 py-2 fs-6">{{ $permintaanPersediaan->jumlah }} {{ $permintaanPersediaan->satuan }}</span>
                                    </div>
                                </div>

                                @if($permintaanPersediaan->status === 'disetujui' && $permintaanPersediaan->jumlah_disetujui)
                                <div>
                                    <small class="text-success text-uppercase fw-semibold"><i class="fas fa-check-double me-2"></i>Jumlah Disetujui</small>
                                    <div class="fs-5 fw-bold mt-1">
                                        <span class="badge bg-success px-3 py-2 fs-6">{{ $permintaanPersediaan->jumlah_disetujui }} {{ $permintaanPersediaan->satuan }}</span>
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Kolom Kanan -->
                        <div class="col-md-6">
                            <div class="d-flex flex-column gap-3">
                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-calendar-plus text-secondary me-2"></i>Tanggal Permintaan</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">{{ \Carbon\Carbon::parse($permintaanPersediaan->created_at)->translatedFormat('d F Y, H:i') }}</div>
                                </div>
                                
                                @if($permintaanPersediaan->tanggal_keluar)
                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-calendar-check text-secondary me-2"></i>Tanggal Keluar</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">{{ \Carbon\Carbon::parse($permintaanPersediaan->tanggal_keluar)->translatedFormat('d F Y') }}</div>
                                </div>
                                @endif

                                <div>
                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-chalkboard-teacher text-secondary me-2"></i>Instruktur</small>
                                    <div class="fs-5 fw-bold text-dark mt-1">{{ $permintaanPersediaan->instruktur ?? '-' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Keterangan Pemohon -->
                    <div class="mt-4 pt-3 border-top">
                        <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-align-left text-secondary me-2"></i>Keterangan / Catatan Pemohon</small>
                        <div class="bg-light rounded-3 p-3 mt-2 border">
                            <p class="mb-0 text-dark" style="font-size: 15px;">{{ $permintaanPersediaan->keterangan ?? 'Tidak ada keterangan yang dilampirkan.' }}</p>
                        </div>
                    </div>

                    <!-- Gambar Bukti -->
                    @if($permintaanPersediaan->gambar)
                    <div class="mt-4 pt-3 border-top">
                        <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-image text-secondary me-2"></i>Gambar Lampiran</small>
                        <div class="mt-3">
                            <!-- Ingat: Sesuaikan asset('storage/public/...') jika gambar tidak muncul -->
                            <img src="{{ asset('storage/public/' . $permintaanPersediaan->gambar) }}" 
                                 alt="Gambar Permintaan" 
                                 class="img-thumbnail shadow-sm rounded-3" 
                                 style="max-width: 350px; object-fit: cover;">
                        </div>
                    </div>
                    @endif
                    <div class="mt-5 pt-3 border-top d-flex justify-content-end">
                        <a href="{{ route('permintaan-persediaan.export-single', $permintaanPersediaan->id) }}" class="btn btn-primary btn-lg rounded-pill px-4 shadow-sm">
                            <i class="fas fa-file-word me-2"></i> Export Bukti (DOCX)
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Styling agar seragam dengan UI lainnya */
    .gap-3 { gap: 1.5rem !important; }
    .btn-round { border-radius: 50px; }
    .alert { border: none; }
    .alert-warning { background-color: #fff3cd; color: #856404; }
    .alert-success { background-color: #d4edda; color: #155724; }
    .alert-danger { background-color: #f8d7da; color: #721c24; }
    .alert-info { background-color: #d1ecf1; color: #0c5460; }
</style>
@endsection