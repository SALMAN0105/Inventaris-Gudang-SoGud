@extends('layouts.kai')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Transaksi Barang Persediaan Masuk</h4>
                    <a href="{{ route('barang-persediaan-transactions.masuk.create') }}" class="btn btn-primary btn-sm ms-auto">
                        <i class="fa fa-plus"></i> Tambah Transaksi
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Filter Form -->
                <form method="GET" action="{{ route('barang-persediaan-transactions.masuk.index') }}" class="mb-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="kategori_filter" class="form-label">Filter Kategori</label>
                            <select name="kategori" id="kategori_filter" class="form-control">
                                <option value="">Semua Kategori</option>
                                <option value="Alat Tulis Kantor" {{ request('kategori') == 'Alat Tulis Kantor' ? 'selected' : '' }}>Alat Tulis Kantor</option>
                                <option value="Komputer Supply" {{ request('kategori') == 'Komputer Supply' ? 'selected' : '' }}>Komputer Supply</option>
                                <option value="Alat Kebersihan" {{ request('kategori') == 'Alat Kebersihan' ? 'selected' : '' }}>Alat Kebersihan</option>
                                <option value="Bahan Kebersihan" {{ request('kategori') == 'Bahan Kebersihan' ? 'selected' : '' }}>Bahan Kebersihan</option>
                                <option value="Pemeliharaan Jaringan Listrik" {{ request('kategori') == 'Pemeliharaan Jaringan Listrik' ? 'selected' : '' }}>Pemeliharaan Jaringan Listrik</option>
                                <option value="Pemeliharaan Air" {{ request('kategori') == 'Pemeliharaan Air' ? 'selected' : '' }}>Pemeliharaan Air</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="search" class="form-label">Cari Nama Barang</label>
                            <input type="text" name="search" id="search" class="form-control" placeholder="Cari nama barang..." value="{{ request('search') }}">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-search"></i> Filter
                            </button>
                            <a href="{{ route('barang-persediaan-transactions.masuk.index') }}" class="btn btn-secondary">
                                <i class="fas fa-redo"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Tanggal Masuk</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $transaction)
                                <tr>
                                    <td>{{ $loop->iteration + ($transactions->currentPage() - 1) * $transactions->perPage() }}</td>
                                    <td>{{ $transaction->nama_barang }}</td>
                                    <td>
                                        @if($transaction->barang && $transaction->barang->kategori == 'Alat Tulis Kantor')
                                            <span class="badge bg-primary">{{ $transaction->barang->kategori ?? '-' }}</span>
                                        @elseif($transaction->barang && $transaction->barang->kategori == 'Komputer Supply')
                                            <span class="badge bg-success">{{ $transaction->barang->kategori ?? '-' }}</span>
                                        @elseif($transaction->barang && $transaction->barang->kategori == 'Alat Kebersihan')
                                            <span class="badge bg-info">{{ $transaction->barang->kategori ?? '-' }}</span>
                                        @elseif($transaction->barang && $transaction->barang->kategori == 'Bahan Kebersihan')
                                            <span class="badge bg-warning text-dark">{{ $transaction->barang->kategori ?? '-' }}</span>
                                        @elseif($transaction->barang && $transaction->barang->kategori == 'Pemeliharaan Jaringan Listrik')
                                            <span class="badge bg-danger">{{ $transaction->barang->kategori ?? '-' }}</span>
                                        @elseif($transaction->barang && $transaction->barang->kategori == 'Pemeliharaan Air')
                                            <span class="badge bg-secondary">{{ $transaction->barang->kategori ?? '-' }}</span>
                                        @else
                                            <span class="badge bg-light text-dark">{{ $transaction->barang->kategori ?? '-' }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $transaction->jumlah }}</td>
                                    <td>{{ $transaction->satuan }}</td>
                                    <td>{{ \Carbon\Carbon::parse($transaction->tanggal_masuk)->format('d-m-Y') }}</td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('barang-persediaan-transactions.masuk.edit', $transaction->id) }}" 
                                               class="btn btn-warning btn-sm" title="Edit">
                                                <i class="fa fa-edit" style="color: white;"></i> Edit
                                            </a>
                                            <form action="{{ route('barang-persediaan-transactions.masuk.destroy', $transaction->id) }}" 
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                    <i class="fa fa-trash" style="color: white;"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center">Belum ada transaksi barang persediaan masuk</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0 text-muted">
                        Showing {{ $transactions->firstItem() ?: 0 }} to {{ $transactions->lastItem() ?: 0 }} of {{ $transactions->total() }} entries
                    </div>
                    <div>
                        {{ $transactions->links('vendor.pagination.bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
