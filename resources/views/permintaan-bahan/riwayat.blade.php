@extends('layouts.kai')

@section('title', 'Riwayat Permintaan Bahan')

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
            <h3 class="fw-bold">Riwayat Permintaan Bahan</h3>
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
                    <a href="{{ route('permintaan-bahan.riwayat') }}">Riwayat Permintaan</a>
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h4 class="card-title mb-0">Semua Permintaan</h4>
                <a href="{{ route('permintaan-bahan.index') }}" class="btn btn-outline-primary btn-sm ms-auto">
                    <i class="fa fa-list"></i> Kembali ke Daftar
                </a>
                <form action="{{ route('permintaan-bahan.delete-all') }}" method="POST" class="ms-2">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Hapus semua permintaan bahan? Statistik akan kembali 0.')">
                        <i class="fa fa-trash"></i> Hapus Semua
                    </button>
                </form>
            </div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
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
                                    <td>{{ ucfirst($permintaan->status) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($permintaan->created_at)->format('d/m/Y') }}</td>
                                    <td>{{ $permintaan->keterangan ?? '-' }}</td>
                                    <td>
                                        <form action="{{ route('permintaan-bahan.destroy', $permintaan->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="redirect" value="riwayat">
                                            <button type="submit" class="btn btn-sm btn-outline-danger btn-action" title="Hapus" onclick="return confirm('Hapus permintaan ini? Tindakan tidak dapat dibatalkan.')">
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
                <div class="d-flex justify-content-center">
                    {{ $riwayat->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
