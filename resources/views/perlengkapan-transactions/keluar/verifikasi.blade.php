@extends('layouts.kai')

@section('title', 'Verifikasi Permintaan Perlengkapan')

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
            <h3 class="fw-bold">Verifikasi Permintaan Perlengkapan</h3>
            <ul class="breadcrumbs">
                <li class="nav-home">
                    <a href="{{ route('home') }}">
                        <i class="icon-home"></i>
                    </a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
                <li class="nav-item">
                    <a href="{{ route('perlengkapan-transactions.keluar.verifikasi') }}">Verifikasi Perlengkapan</a>
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Permintaan Menunggu Verifikasi</h4>
            </div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                
                @forelse($groups as $batch => $items)
                    <div class="mb-4">
                        <div class="d-flex align-items-center mb-2">
                            <h5 class="mb-0">Batch: {{ $batch === 'single' ? 'Tanpa Batch' : $batch }}</h5>
                            <div class="ms-auto">
                                @php $canBatch = $batch !== 'single' && !empty($batch); @endphp
                                @if($canBatch)
                                    <form action="{{ route('perlengkapan-transactions.keluar.verifikasi.approve-batch', ['batch' => $batch]) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm me-2" title="Setujui semua" onclick="return confirm('Setujui semua permintaan dalam batch ini?')">
                                            <i class="fas fa-check me-1"></i> Setujui Semua
                                        </button>
                                    </form>
                                    <form action="{{ route('perlengkapan-transactions.keluar.verifikasi.reject-batch', ['batch' => $batch]) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-danger btn-sm" title="Tolak semua" onclick="return confirm('Tolak semua permintaan dalam batch ini?')">
                                            <i class="fas fa-times me-1"></i> Tolak Semua
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Pegawai</th>
                                        <th>Perlengkapan</th>
                                        <th>Jumlah</th>
                                        <th>Satuan</th>
                                        <th>Tanggal Keluar</th>
                                        <th>Pengambil</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($items as $i => $p)
                                        <tr>
                                            <td>{{ $i + 1 }}</td>
                                            <td>{{ $p->user->name ?? '-' }}</td>
                                            <td>{{ $p->perlengkapan->nama_perlengkapan ?? '-' }}</td>
                                            <td>{{ $p->jumlah }}</td>
                                            <td>{{ $p->satuan }}</td>
                                            <td>{{ $p->tanggal_keluar ? \Carbon\Carbon::parse($p->tanggal_keluar)->format('d/m/Y') : '-' }}</td>
                                            <td>{{ $p->instruktur ?? '-' }}</td>
                                            <td class="align-middle">
                                                @if($p->status == 'menunggu')
                                                    <form action="{{ route('perlengkapan-transactions.keluar.verifikasi.approve', $p->id) }}" method="POST" class="d-inline me-2">
                                                        @csrf
                                                        <button type="submit" class="btn btn-success btn-sm" title="Setujui" onclick="return confirm('Setujui permintaan ini?')">
                                                            <i class="fas fa-check me-1"></i> Setujui
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('perlengkapan-transactions.keluar.verifikasi.reject', $p->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Tolak" onclick="return confirm('Tolak permintaan ini?')">
                                                            <i class="fas fa-times me-1"></i> Tolak
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="badge bg-{{ $p->status == 'disetujui' ? 'success' : 'danger' }}">
                                                        {{ ucfirst($p->status) }}
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="text-center">Tidak ada permintaan menunggu verifikasi</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Statistik Permintaan Perlengkapan -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Statistik Permintaan Perlengkapan</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="card card-stats card-round">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-5">
                                        <div class="icon-big text-center icon-warning">
                                            <i class="fas fa-clock text-warning"></i>
                                        </div>
                                    </div>
                                    <div class="col-7 col-stats">
                                        <div class="numbers">
                                            <p class="card-category">Menunggu</p>
                                            <h4 class="card-title">{{ $stats['menunggu'] }}</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats card-round">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-5">
                                        <div class="icon-big text-center icon-success">
                                            <i class="fas fa-check-circle text-success"></i>
                                        </div>
                                    </div>
                                    <div class="col-7 col-stats">
                                        <div class="numbers">
                                            <p class="card-category">Disetujui</p>
                                            <h4 class="card-title">{{ $stats['disetujui'] }}</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats card-round">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-5">
                                        <div class="icon-big text-center icon-danger">
                                            <i class="fas fa-times-circle text-danger"></i>
                                        </div>
                                    </div>
                                    <div class="col-7 col-stats">
                                        <div class="numbers">
                                            <p class="card-category">Ditolak</p>
                                            <h4 class="card-title">{{ $stats['ditolak'] }}</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats card-round">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-5">
                                        <div class="icon-big text-center icon-primary">
                                            <i class="fas fa-file-alt text-primary"></i>
                                        </div>
                                    </div>
                                    <div class="col-7 col-stats">
                                        <div class="numbers">
                                            <p class="card-category">Total</p>
                                            <h4 class="card-title">{{ $stats['total'] }}</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Riwayat Permintaan Perlengkapan -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Riwayat Permintaan Perlengkapan</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Pegawai</th>
                                <th>Perlengkapan</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Status</th>
                                <th>Tanggal Permintaan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($riwayat as $i => $p)
                                <tr>
                                    <td>{{ $i + 1 + ($riwayat->currentPage()-1)*$riwayat->perPage() }}</td>
                                    <td>{{ $p->user->name ?? '-' }}</td>
                                    <td>{{ $p->perlengkapan->nama_perlengkapan ?? '-' }}</td>
                                    <td>{{ $p->jumlah }}</td>
                                    <td>{{ $p->satuan }}</td>
                                    <td>
                                        <span class="badge bg-{{ $p->status == 'disetujui' ? 'success' : ($p->status == 'ditolak' ? 'danger' : 'warning') }}">
                                            {{ ucfirst($p->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $p->created_at ? \Carbon\Carbon::parse($p->created_at)->format('d/m/Y') : '-' }}</td>
                                    <td>
                                        <form action="{{ route('perlengkapan-transactions.keluar.verifikasi.destroy', $p->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus permintaan ini? Tindakan tidak dapat dibatalkan.')">
                                                <i class="fas fa-trash me-1"></i> Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center">Tidak ada data riwayat permintaan</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center">
                    {{ $riwayat->appends(request()->except('riwayat_page'))->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection