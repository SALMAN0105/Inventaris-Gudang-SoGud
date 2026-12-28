@extends('layouts.kai')

@section('title', 'Verifikasi Permintaan Bahan')

@push('css')
<link rel="stylesheet" href="{{ asset('template') }}/assets/css/fonts.min.css">
@endpush

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
            <h3 class="fw-bold">Verifikasi Permintaan Bahan Pegawai</h3>
            
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Daftar Permintaan Menunggu Verifikasi</h4>
            </div>
            <div class="card-body">
                @if(session('export_docx_id'))
                    <div class="alert alert-info d-flex align-items-center justify-content-between">
                        <span>Batch disetujui. Unduh bukti bahan keluar:</span>
                        <a href="{{ route('bahan-keluar.docx', session('export_docx_id')) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-download me-1"></i> Download DOCX
                        </a>
                    </div>
                @endif

                @if(isset($groupsByInstruktur) && $groupsByInstruktur->count() > 0)
                    <div class="mb-3">
                        <h5 class="mb-2">Aksi Per Instruktur</h5>
                        @foreach($groupsByInstruktur as $namaInstruktur => $items)
                            <div class="d-flex align-items-center py-2 border-bottom">
                                <div><strong>{{ $namaInstruktur ?: '-' }}</strong> <span class="text-muted">({{ $items->count() }} permintaan menunggu)</span></div>
                                <div class="ms-auto">
                                    <a href="{{ route('permintaan-bahan.request-by-instruktur.docx', ['instruktur' => $namaInstruktur]) }}" class="btn btn-info btn-sm me-2">
                                        <i class="fas fa-download me-1"></i> Bukti Permintaan
                                    </a>
                                    <form action="{{ route('permintaan-bahan.approve-by-instruktur', ['instruktur' => $namaInstruktur]) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-success btn-sm" title="Setujui Semua (Instruktur)" onclick="return confirm('Setujui semua permintaan oleh instruktur {{ $namaInstruktur }}?')">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-sm" style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Pegawai</th>
                                <th>Nama Bahan</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Tanggal Permintaan</th>
                                <th>Keterangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($permintaanBahan as $index => $permintaan)
                                <tr>
                                    <td>{{ $index + 1 + ($permintaanBahan->currentPage() - 1) * $permintaanBahan->perPage() }}</td>
                                    <td>{{ $permintaan->user->name ?? '-' }}</td>
                                    <td>{{ $permintaan->bahan->nama_bahan ?? '-' }}</td>
                                    <td>{{ $permintaan->jumlah }}</td>
                                    <td>{{ $permintaan->satuan }}</td>
                                    
                                   <td>{{ \Carbon\Carbon::parse($permintaan->tanggal_permintaan ?? $permintaan->created_at)->format('d/m/Y') }}</td>
                                    <td>{{ Str::limit($permintaan->keterangan, 50, '...') }}</td>
                                    <td style="white-space: nowrap;">
                                        <a href="{{ route('permintaan-bahan.show', $permintaan->id) }}" class="btn btn-sm btn-info me-1 mb-1" title="Lihat Detail">
                                            <i class="fas fa-eye" style="color: white;"></i>
                                        </a>
                                        <form action="{{ route('permintaan-bahan.update-status', $permintaan->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="disetujui">
                                            <button type="submit" class="btn btn-sm btn-success me-1 mb-1" title="Setujui" onclick="return confirm('Apakah Anda yakin ingin menyetujui permintaan ini?')">
                                                <i class="fas fa-check" style="color:white;"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('permintaan-bahan.update-status', $permintaan->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="ditolak">
                                            <button type="submit" class="btn btn-sm btn-danger mb-1" title="Tolak" onclick="return confirm('Apakah Anda yakin ingin menolak permintaan ini?')">
                                                <i class="fas fa-times" style="color:white;"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center">Tidak ada permintaan menunggu verifikasi</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Perbaikan Pagination 1 -->
                <div class="d-flex justify-content-end mt-4">
                    {{ $permintaanBahan->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistik Permintaan -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Statistik Permintaan Bahan</h4>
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

<!-- Riwayat Permintaan Bahan -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Riwayat Permintaan Bahan</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-sm" style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Pegawai</th>
                                <th>Nama Bahan</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Status</th>
                                <th>Tanggal Permintaan</th>
                                <th>Keterangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($riwayat as $index => $permintaan)
                                <tr>
                                    <td>{{ $index + 1 + ($riwayat->currentPage() - 1) * $riwayat->perPage() }}</td>
                                    <td>{{ $permintaan->user->name ?? '-' }}</td>
                                    <td>{{ $permintaan->bahan->nama_bahan ?? '-' }}</td>
                                    <td>{{ $permintaan->jumlah }}</td>
                                    <td>{{ $permintaan->satuan }}</td>
                                    
                                    <!-- PERBAIKAN TAMPILAN STATUS DISINI -->
                                    <td>
                                        @if($permintaan->status == 'disetujui')
                                            <span class="badge badge-success">Disetujui</span>
                                        @elseif($permintaan->status == 'ditolak')
                                            <span class="badge badge-danger">Ditolak</span>
                                        @else
                                            <span class="badge badge-warning text-dark">Menunggu</span>
                                        @endif
                                    </td>
                                    
                                    <td>{{ \Carbon\Carbon::parse($permintaan->created_at)->format('d/m/Y') }}</td> 
                                    <td>{{ $permintaan->keterangan ?? '-' }}</td>
                                    <td>
                                        <a href="{{ route('permintaan-bahan.show', $permintaan->id) }}" class="btn btn-sm btn-info me-1 mb-1" title="Lihat Detail">
                                            <i class="fas fa-eye" style="color: white;"></i>
                                        </a>
                                        <form action="{{ route('permintaan-bahan.destroy', $permintaan->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="redirect" value="verifikasi">
                                            <button type="submit" class="btn btn-sm btn-outline-danger mb-1" title="Hapus" onclick="return confirm('Hapus permintaan ini? Tindakan tidak dapat dibatalkan.')">
                                                <i class="fas fa-trash me-1"></i> Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center">Tidak ada data riwayat permintaan</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="d-flex justify-content-end mt-4">
                    {{ $riwayat->appends(request()->except('riwayat_page'))->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection