@extends('layouts.kai')

@section('title', 'Verifikasi Permintaan Perlengkapan')

@push('css')
<link rel="stylesheet" href="{{ asset('template') }}/assets/css/fonts.min.css">
@endpush

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
            <h3 class="fw-bold">Verifikasi Permintaan Perlengkapan</h3>
            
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
                @if(session('export_docx_id'))
                    <div class="alert alert-info d-flex align-items-center justify-content-between">
                        <span>Permintaan disetujui. Unduh bukti perlengkapan keluar:</span>
                        <a href="{{ route('perlengkapan-transactions.keluar.docx', session('export_docx_id')) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-download me-1"></i> Download DOCX
                        </a>
                    </div>
                @endif
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-sm" style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Pegawai</th>
                                <th>Perlengkapan</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Tanggal Keluar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($permintaan as $i => $p)
                            <tr>
                                <td>{{ $i + 1 + ($permintaan->currentPage()-1)*$permintaan->perPage() }}</td>
                                <td>{{ $p->user->name ?? '-' }}</td>
                                <td>{{ $p->perlengkapan->nama_perlengkapan ?? '-' }}</td>
                                <td>{{ $p->jumlah }}</td>
                                <td>{{ $p->satuan }}</td>
                                <td>{{ $p->tanggal_keluar ? \Carbon\Carbon::parse($p->tanggal_keluar)->format('d/m/Y') : '-' }}</td>
                                <td style="white-space: nowrap;">
                                    <a href="{{ route('permintaan-perlengkapan.show', $p->id) }}" class="btn btn-sm btn-info me-1 mb-1" title="Lihat Detail">
                                        <i class="fas fa-eye" style="color: white;"></i>
                                    </a>
                                    <form action="{{ route('permintaan-perlengkapan.update-status', $p->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="disetujui">
                                        <button type="submit" class="btn btn-sm btn-success me-1 mb-1" title="Setujui permintaan" onclick="return confirm('Setujui permintaan ini?')">
                                            <i class="fas fa-check" style="color:white;"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('permintaan-perlengkapan.update-status', $p->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="ditolak">
                                        <button type="submit" class="btn btn-sm btn-danger mb-1" title="Tolak permintaan" onclick="return confirm('Tolak permintaan ini?')">
                                            <i class="fas fa-times" style="color:white;"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="8" class="text-center">Tidak ada permintaan menunggu verifikasi</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center">
                    {{ $permintaan->links() }}
                </div>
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
                    <table class="table table-striped table-bordered table-sm" style="font-size: 0.85rem;">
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
                                    <td>{{ ucfirst($p->status) }}</td>
                                    <td>{{ $p->created_at ? \Carbon\Carbon::parse($p->created_at)->format('d/m/Y') : '-' }}</td>
                                    <td>
                                        <a href="{{ route('permintaan-perlengkapan.show', $p->id) }}" class="btn btn-sm btn-info me-1 mb-1" title="Lihat Detail">
                                            <i class="fas fa-eye" style="color: white;"></i>
                                        </a>
                                        <form action="{{ route('permintaan-perlengkapan.destroy', $p->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="redirect" value="verifikasi">
                                            <button type="submit" class="btn btn-sm btn-outline-danger mb-1" onclick="return confirm('Hapus permintaan ini? Tindakan tidak dapat dibatalkan.')">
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
