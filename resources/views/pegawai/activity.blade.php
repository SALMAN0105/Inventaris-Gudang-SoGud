@extends('layouts.kai')

@section('title', 'Semua Aktivitas Permintaan')

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
            <h3 class="fw-bold">Semua Aktivitas Permintaan</h3>
            <ul class="breadcrumbs">
                <li class="nav-home">
                    <a href="{{ route('pegawai.dashboard') }}">
                        <i class="icon-home"></i>
                    </a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
                <li class="nav-item">
                    <a href="{{ route('pegawai.activity') }}">Aktivitas Permintaan</a>
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card card-shadow">
            <div class="card-header d-flex align-items-center">
                <h4 class="card-title">Daftar Semua Permintaan</h4>
                <div class="ms-auto d-flex gap-2">
                    <a href="{{ route('permintaan-bahan.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus me-1"></i> Bahan
                    </a>
                    <a href="{{ route('permintaan-perlengkapan.create') }}" class="btn btn-info btn-sm">
                        <i class="fas fa-plus me-1"></i> Perlengkapan
                    </a>
                    <a href="{{ route('permintaan-persediaan.create') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-plus me-1"></i> Persediaan
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Jenis</th>
                                <th>Nama Barang/Bahan</th>
                                <th>Jumlah</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($paginatedItems as $index => $item)
                            <tr>
                                <td>{{ $index + 1 + ($paginatedItems->currentPage() - 1) * $paginatedItems->perPage() }}</td>
                                <td>
                                    @if($item->type == 'Bahan')
                                        <span class="badge bg-primary">Bahan</span>
                                    @elseif($item->type == 'Perlengkapan')
                                        <span class="badge bg-info">Perlengkapan</span>
                                    @else
                                        <span class="badge bg-secondary">Persediaan</span>
                                    @endif
                                </td>
                                <td>{{ $item->item_name }}</td>
                                <td>{{ number_format($item->jumlah) }} {{ $item->satuan }}</td>
                                <td>{{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($item->status == 'menunggu')
                                        <span class="badge bg-warning text-dark">Menunggu</span>
                                    @elseif($item->status == 'disetujui')
                                        <span class="badge bg-success">Disetujui</span>
                                    @elseif($item->status == 'ditolak')
                                        <span class="badge bg-danger">Ditolak</span>
                                    @else
                                        <span class="badge bg-secondary">-</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $routePrefix = '';
                                        if($item->type == 'Bahan') $routePrefix = 'permintaan-bahan';
                                        elseif($item->type == 'Perlengkapan') $routePrefix = 'permintaan-perlengkapan';
                                        elseif($item->type == 'Persediaan') $routePrefix = 'permintaan-persediaan';
                                    @endphp
                                    <a href="{{ route($routePrefix . '.show', $item->id) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Belum ada aktivitas permintaan</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                <div class="d-flex justify-content-center mt-4">
                    {{ $paginatedItems->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
