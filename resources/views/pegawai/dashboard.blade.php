@extends('layouts.kai')

@section('title', 'Dashboard Pegawai')

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
            <h3 class="fw-bold">Dashboard Pegawai</h3>
            <ul class="breadcrumbs">
                <li class="nav-home">
                    <a href="{{ route('pegawai.dashboard') }}">
                        <i class="icon-home"></i>
                    </a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
               
            </ul>
        </div>
    </div>
</div>

<div class="row">
    <!-- Statistik Permintaan -->
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round card-shadow bg-primary text-white">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center bg-white text-primary rounded-circle shadow-sm">
                            <i class="fas fa-file-alt fs-3"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category mb-1 text-white opacity-75">Total Permintaan</p>
                            <h4 class="card-title fw-bold text-white">{{ $totalPermintaan }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round card-shadow bg-warning text-white">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center bg-white text-warning rounded-circle shadow-sm">
                            <i class="fas fa-clock fs-3"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category mb-1 text-white opacity-75">Pending</p>
                            <h4 class="card-title fw-bold text-white">{{ $permintaanPending }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round card-shadow bg-success text-white">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center bg-white text-success rounded-circle shadow-sm">
                            <i class="fas fa-check-circle fs-3"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category mb-1 text-white opacity-75">Disetujui</p>
                            <h4 class="card-title fw-bold text-white">{{ $permintaanDisetujui }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round card-shadow bg-danger text-white">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center bg-white text-danger rounded-circle shadow-sm">
                            <i class="fas fa-times-circle fs-3"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category mb-1 text-white opacity-75">Ditolak</p>
                            <h4 class="card-title fw-bold text-white">{{ $permintaanDitolak }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-md-12">
        <div class="card card-shadow">
            <div class="card-header">
                <h4 class="card-title">Aksi Cepat</h4>
                <p class="card-category">Akses cepat ke fitur yang sering digunakan</p>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4 col-sm-6">
                        <a href="{{ route('pegawai.activity') }}" class="btn btn-info btn-lg w-100 d-flex flex-column align-items-center justify-content-center p-4 rounded-3">
                            <i class="fas fa-list fa-2x mb-2"></i>
                            <span>Lihat Semua Permintaan</span>
                        </a>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <a href="{{ route('profile.index') }}" class="btn btn-secondary btn-lg w-100 d-flex flex-column align-items-center justify-content-center p-4 rounded-3">
                            <i class="fas fa-user fa-2x mb-2"></i>
                            <span>Profil Saya</span>
                        </a>
                    </div>
                    <div class="col-md-4 col-sm-12">
                        <a href="{{ route('pegawai.activity') }}" class="btn btn-success btn-lg w-100 d-flex flex-column align-items-center justify-content-center p-4 rounded-3">
                            <i class="fas fa-history fa-2x mb-2"></i>
                            <span>Riwayat Aktivitas</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Riwayat Permintaan Terakhir -->
<div class="row">
    <div class="col-md-12">
        <div class="card card-shadow">
            <div class="card-header">
                <h4 class="card-title">Riwayat Permintaan Terakhir</h4>
                <p class="card-category">Daftar permintaan bahan terbaru Anda</p>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Nama Bahan</th>
                                <th>Jumlah</th>
                                <th>Tanggal Pengajuan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($riwayatPermintaan as $index => $permintaan)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $permintaan->bahan->nama_bahan ?? 'N/A' }}</td>
                                <td>{{ number_format($permintaan->jumlah) }}</td>
                                <td>{{ \Carbon\Carbon::parse($permintaan->created_at)->format('d/m/Y') }}</td>
                                <td>
                                    @if($permintaan->status == 'menunggu')
                                        <span class="badge bg-warning text-dark">Menunggu</span>
                                    @elseif($permintaan->status == 'disetujui')
                                        <span class="badge bg-success">Disetujui</span>
                                    @elseif($permintaan->status == 'ditolak')
                                        <span class="badge bg-danger">Ditolak</span>
                                    @else
                                        <span class="badge bg-secondary">-</span>
                                    @endif
                                </td>
                                <td>
                                    <!-- TOMBOL YANG DIUBAH MENJADI PEMICU POPUP -->
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailModal{{ $permintaan->id }}">
                                        <i class="fas fa-eye"></i> Detail
                                    </button>

                                    <!-- ========================================== -->
                                    <!-- POPUP MODAL DETAIL (Ditaruh di dalam loop)-->
                                    <!-- ========================================== -->
                                    <div class="modal fade" id="detailModal{{ $permintaan->id }}" tabindex="-1" aria-labelledby="detailModalLabel{{ $permintaan->id }}" aria-hidden="true">
                                        <div class="modal-dialog modal-lg modal-dialog-centered">
                                            <div class="modal-content text-dark">
                                                <div class="modal-header bg-white border-bottom-0 pt-4 px-4">
                                                    <h5 class="modal-title fw-bold" id="detailModalLabel{{ $permintaan->id }}">
                                                        <i class="fas fa-box-open text-primary me-2"></i> Informasi Lengkap Permintaan
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    
                                                    <!-- Status Badge Banner -->
                                                    <div class="alert 
                                                        @if($permintaan->status == 'menunggu') alert-warning 
                                                        @elseif($permintaan->status == 'disetujui') alert-success 
                                                        @else alert-danger @endif 
                                                        d-flex align-items-center rounded-3 mb-4" role="alert">
                                                        
                                                        <i class="fas 
                                                            @if($permintaan->status == 'menunggu') fa-clock 
                                                            @elseif($permintaan->status == 'disetujui') fa-check-circle 
                                                            @else fa-times-circle @endif 
                                                            fs-3 me-3"></i>
                                                        <div>
                                                            <h5 class="alert-heading fw-bold mb-0">Status Permintaan: {{ ucfirst($permintaan->status) }}</h5>
                                                            @if($permintaan->status == 'menunggu')
                                                                <small>Permintaan ini sedang menunggu proses verifikasi.</small>
                                                            @elseif($permintaan->status == 'disetujui')
                                                                <small>Permintaan ini telah disetujui.</small>
                                                            @else
                                                                <small>Permintaan ini telah ditolak.</small>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <!-- Detail Grid -->
                                                    <div class="row g-4 text-start">
                                                        <!-- Kolom Kiri -->
                                                        <div class="col-md-6">
                                                            <div class="d-flex flex-column gap-3">
                                                                <div>
                                                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-user-circle text-secondary me-2"></i>Nama Pegawai</small>
                                                                    <div class="fs-6 fw-bold text-dark mt-1">{{ $permintaan->user->name ?? '-' }}</div>
                                                                </div>
                                                                
                                                                <div>
                                                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-flask text-secondary me-2"></i>Nama Bahan</small>
                                                                    <div class="fs-6 fw-bold text-dark mt-1">{{ $permintaan->bahan->nama_bahan ?? '-' }}</div>
                                                                </div>

                                                                <div>
                                                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-cubes text-secondary me-2"></i>Jumlah Diminta</small>
                                                                    <div class="fs-6 fw-bold text-dark mt-1">
                                                                        <span class="badge bg-primary px-3 py-2 fs-6">{{ $permintaan->jumlah }} {{ $permintaan->satuan }}</span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Kolom Kanan -->
                                                        <div class="col-md-6">
                                                            <div class="d-flex flex-column gap-3">
                                                                <div>
                                                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-calendar-plus text-secondary me-2"></i>Tanggal Permintaan</small>
                                                                    <div class="fs-6 fw-bold text-dark mt-1">{{ \Carbon\Carbon::parse($permintaan->tanggal_permintaan)->translatedFormat('d F Y, H:i') }}</div>
                                                                </div>
                                                                
                                                                <div>
                                                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-calendar-check text-secondary me-2"></i>Rencana Tanggal Keluar</small>
                                                                    <div class="fs-6 fw-bold text-dark mt-1">{{ $permintaan->tanggal_keluar ? \Carbon\Carbon::parse($permintaan->tanggal_keluar)->translatedFormat('d F Y') : '-' }}</div>
                                                                </div>

                                                                <div>
                                                                    <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-chalkboard-teacher text-secondary me-2"></i>Instruktur</small>
                                                                    <div class="fs-6 fw-bold text-dark mt-1">{{ $permintaan->instruktur ?? '-' }}</div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Keterangan Section -->
                                                    <div class="mt-4 pt-3 border-top text-start">
                                                        <small class="text-muted text-uppercase fw-semibold"><i class="fas fa-align-left text-secondary me-2"></i>Keterangan / Catatan</small>
                                                        <div class="bg-light rounded-3 p-3 mt-2 border">
                                                            <p class="mb-0 text-dark" style="font-size: 14px;">{{ $permintaan->keterangan ?? 'Tidak ada keterangan tambahan yang dilampirkan.' }}</p>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top-0 px-4 pb-4">
                                                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                                                    <a href="{{ route('permintaan-bahan.export-bukti', $permintaan->id) }}" class="btn btn-primary rounded-pill shadow-sm">
                                                        <i class="fas fa-file-word me-2"></i> Export Bukti (DOCX)
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- ========================================== -->

                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Belum ada permintaan bahan</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                    
                    @if(count($riwayatPermintaan) > 0)
                    <div class="d-flex justify-content-center mt-4">
                        <a href="{{ route('pegawai.activity') }}" class="btn btn-primary">
                            Lihat Semua Riwayat <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Styling tambahan untuk UI yang rapi */
    .gap-3 { gap: 1.5rem !important; }
    .alert { border: none; }
    .alert-warning { background-color: #fff3cd; color: #856404; }
    .alert-success { background-color: #d4edda; color: #155724; }
    .alert-danger { background-color: #f8d7da; color: #721c24; }
</style>
@endsection