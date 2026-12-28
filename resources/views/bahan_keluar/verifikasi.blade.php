@extends('layouts.kai')

@section('title', 'Verifikasi Bahan Keluar')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Verifikasi Transaksi Bahan Keluar</h4>
                </div>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Tanggal Keluar</th>
                                <th>Instruktur</th>
                                <th>Kejuruan</th>
                                <th>Nama Bahan</th>
                                <th>Jumlah</th>
                                <th>Status</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bahanKeluarUntukVerifikasi as $item)
                                <tr>
                                    <td>{{ $loop->iteration + ($bahanKeluarUntukVerifikasi->currentPage() - 1) * $bahanKeluarUntukVerifikasi->perPage() }}</td>
                                    <td>{{ \Carbon\Carbon::parse($item->tanggal_keluar)->locale('id')->translatedFormat('l, d/m/Y') }}</td>
                                    <td>{{ $item->instruktur ?? '-' }}</td>
                                    <td>{{ $item->kejuruan->nama_kejuruan ?? '-' }}</td>
                                    <td>{{ $item->nama_bahan ?? $item->bahan->nama_bahan ?? '-' }}</td>
                                    <td>{{ $item->jumlah }} {{ $item->bahan->satuan ?? '-' }}</td>
                                    <td>
                                        <span class="badge bg-warning text-dark">
                                            {{ ucfirst($item->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <form action="{{ route('bahan-keluar.verifikasi.update', $item->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="disetujui">
                                                <button type="submit" class="btn btn-success btn-sm" title="Setujui">
                                                    <i class="fa fa-check"></i> Setujui
                                                </button>
                                            </form>
                                            <form action="{{ route('bahan-keluar.verifikasi.update', $item->id) }}" method="POST" class="d-inline ms-2">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="ditolak">
                                                <button type="submit" class="btn btn-danger btn-sm" title="Tolak">
                                                    <i class="fa fa-times"></i> Tolak
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center">Tidak ada transaksi bahan keluar yang menunggu verifikasi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0 text-muted">
                        Showing {{ $bahanKeluarUntukVerifikasi->firstItem() ?: 0 }} to {{ $bahanKeluarUntukVerifikasi->lastItem() ?: 0 }} of {{ $bahanKeluarUntukVerifikasi->total() }} entries
                    </div>
                    <div>
                        {{ $bahanKeluarUntukVerifikasi->links('vendor.pagination.bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection