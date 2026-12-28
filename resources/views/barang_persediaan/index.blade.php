@extends('layouts.kai')

@section('content')
<div class="page-inner">
    <div class="page-header">
        <h4 class="page-title">Barang Persediaan</h4>
        <ul class="breadcrumbs">
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Daftar Barang Persediaan</h4>
                        <div class="ms-auto">
                            <button type="button" class="btn btn-success btn-round me-2" data-bs-toggle="modal" data-bs-target="#importModal">
                                <i class="fa fa-file-excel"></i>
                                Import Excel
                            </button>
                            <a href="{{ route('barang-persediaan.create') }}" class="btn btn-primary btn-round">
                                <i class="fa fa-plus"></i>
                                Tambah Barang
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Filter Form -->
                    <form method="GET" action="{{ route('barang-persediaan.index') }}" class="mb-4">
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
                                    <option value="Perlengkapan Lainnya" {{ request('kategori') == 'Perlengkapan Lainnya' ? 'selected' : '' }}>Perlengkapan Lainnya</option>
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
                                <a href="{{ route('barang-persediaan.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-redo"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Persediaan</th>
                                    <th>Kategori</th>
                                    <th>Spesifikasi</th>
                                    <th>Satuan</th>
                                    <th>Jumlah</th>
                                    <th>Lokasi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($barangPersediaan as $item)
                                <tr>
                                    <td>{{ $loop->iteration + ($barangPersediaan->currentPage() - 1) * $barangPersediaan->perPage() }}</td>
                                    <td>{{ $item->nama_barang }}</td>
                                    <td>
                                        @if($item->kategori == 'Alat Tulis Kantor')
                                            <span class="badge bg-primary">{{ $item->kategori }}</span>
                                        @elseif($item->kategori == 'Komputer Supply')
                                            <span class="badge bg-success">{{ $item->kategori }}</span>
                                        @elseif($item->kategori == 'Alat Kebersihan')
                                            <span class="badge bg-info">{{ $item->kategori }}</span>
                                        @elseif($item->kategori == 'Bahan Kebersihan')
                                            <span class="badge bg-warning text-dark">{{ $item->kategori }}</span>
                                        @elseif($item->kategori == 'Pemeliharaan Jaringan Listrik')
                                            <span class="badge bg-danger">{{ $item->kategori }}</span>
                                        @elseif($item->kategori == 'Pemeliharaan Air')
                                            <span class="badge bg-secondary">{{ $item->kategori }}</span>
                                        @else
                                            <span class="badge bg-light text-dark">{{ $item->kategori ?? '-' }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $item->spesifikasi ?? '-' }}</td>
                                    <td>{{ $item->satuan ?? '-' }}</td>
                                    <td>{{ $item->current_stock }}</td>
                                    <td>{{ $item->lokasi ?? '-' }}</td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('barang-persediaan.show', $item->id) }}" 
                                               class="btn btn-primary btn-sm" title="Lihat Detail">
                                                <i class="fas fa-eye" style="color: white;"></i> Detail
                                            </a>
                                            <a href="{{ route('barang-persediaan.edit', $item->id) }}" 
                                               class="btn btn-warning btn-sm" title="Edit">
                                                <i class="fas fa-edit" style="color: white;"></i> Edit
                                            </a>
                                            <form action="{{ route('barang-persediaan.destroy', $item->id) }}" 
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus barang ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                    <i class="fas fa-trash" style="color: white;"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center">Tidak ada data barang persediaan</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                Showing {{ $barangPersediaan->firstItem() ?? 0 }} to {{ $barangPersediaan->lastItem() ?? 0 }} of {{ $barangPersediaan->total() }} results
                            </div>
                            <div>
                                {{ $barangPersediaan->links('pagination::bootstrap-4') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importModalLabel">Import Data Barang Persediaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('barang-persediaan.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="file" class="form-label">Pilih File Excel (.xls, .xlsx)</label>
                        <input type="file" name="file" id="file" class="form-control" required>
                    </div>
                    <div class="alert alert-info">
                        <strong>Format Excel:</strong>
                        <p class="mb-0">File harus memiliki header: <code>nama_barang</code>, <code>kode_barang</code>, <code>kategori</code>, <code>satuan</code>, <code>lokasi</code>, <code>spesifikasi</code>.</p>
                        <hr>
                        <strong>Kategori yang diperbolehkan:</strong>
                        <ul class="mb-0">
                            <li>Alat Tulis Kantor</li>
                            <li>Komputer Supply</li>
                            <li>Alat Kebersihan</li>
                            <li>Bahan Kebersihan</li>
                            <li>Pemeliharaan Jaringan Listrik</li>
                            <li>Pemeliharaan Air</li>
                            <li>Perlengkapan Lainnya</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
