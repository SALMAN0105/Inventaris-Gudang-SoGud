@extends('layouts.kai')

@section('title', 'Verifikasi Perlengkapan Keluar')

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
            <h3 class="fw-bold">Verifikasi Perlengkapan Keluar</h3>
            <ul class="breadcrumbs">
                <li class="nav-home">
                    <a href="{{ route('home') }}"><i class="icon-home"></i></a>
                </li>
                <li class="separator"><i class="icon-arrow-right"></i></li>
                <li class="nav-item">
                    <a href="{{ route('perlengkapan-transactions.keluar.verifikasi.index') }}">Verifikasi Perlengkapan Keluar</a>
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="row mt-3">
    @foreach([['Menunggu', $stats['menunggu'] ?? 0, 'warning', 'fa-clock'], ['Disetujui', $stats['disetujui'] ?? 0, 'success', 'fa-check-circle'], ['Ditolak', $stats['ditolak'] ?? 0, 'danger', 'fa-times-circle'], ['Total', $stats['total'] ?? 0, 'primary', 'fa-file-alt']] as [$label, $nilai, $warna, $ikon])
    <div class="col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-5">
                        <div class="icon-big text-center icon-{{ $warna }}">
                            <i class="fas {{ $ikon }} text-{{ $warna }}"></i>
                        </div>
                    </div>
                    <div class="col-7 col-stats">
                        <div class="numbers">
                            <p class="card-category">{{ $label }}</p>
                            <h4 class="card-title">{{ $nilai }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Transaksi Perlengkapan Keluar</h4>
            </div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Perlengkapan</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Tanggal Keluar</th>
                                <th>Pengambil</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions as $i => $p)
                                <tr>
                                    <td>{{ $i + 1 + ($transactions->currentPage() - 1) * $transactions->perPage() }}</td>
                                    <td>{{ $p->nama_perlengkapan ?? ($p->perlengkapanPelatihan->nama_perlengkapan ?? '-') }}</td>
                                    <td>{{ $p->jumlah }}</td>
                                    <td>{{ $p->satuan ?? '-' }}</td>
                                    <td>{{ $p->tanggal_keluar ? \Carbon\Carbon::parse($p->tanggal_keluar)->format('d/m/Y') : '-' }}</td>
                                    <td>{{ $p->instruktur ?? '-' }}</td>
                                    <td>
                                        <span class="badge bg-{{ ($p->status ?? 'menunggu') == 'disetujui' ? 'success' : (($p->status ?? 'menunggu') == 'ditolak' ? 'danger' : 'warning') }}">
                                            {{ ucfirst($p->status ?? 'menunggu') }}
                                        </span>
                                    </td>
                                    <td class="align-middle">
                                        @if(($p->status ?? 'menunggu') == 'menunggu')
                                            <form action="{{ route('perlengkapan-transactions.keluar.verifikasi.update', $p->id) }}" method="POST" class="d-inline me-2">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="disetujui">
                                                <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Setujui transaksi perlengkapan keluar ini? Stok akan berkurang.')">
                                                    <i class="fas fa-check me-1"></i> Setujui
                                                </button>
                                            </form>
                                            <form action="{{ route('perlengkapan-transactions.keluar.verifikasi.update', $p->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="ditolak">
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Tolak transaksi perlengkapan keluar ini?')">
                                                    <i class="fas fa-times me-1"></i> Tolak
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted">Sudah diproses</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center">Tidak ada transaksi perlengkapan keluar</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center">
                    {{ $transactions->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
