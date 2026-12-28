@extends('layouts.kai')

@section('title', 'Data Barang')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h1>Data Barang</h1>
                    <a href="{{ route('barang.create') }}" class="btn btn-primary btn-sm ms-auto">
                        <i class="fa fa-plus"></i> Tambah Barang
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

                <form method="GET" action="{{ route('barang.index') }}" class="mb-3">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Cari nama barang..." value="{{ request('search') }}">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fa fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-control" name="kondisi" onchange="this.form.submit()">
                                <option value="">-- Semua Kondisi --</option>
                                <option value="baik" {{ request('kondisi') == 'baik' ? 'selected' : '' }}>Baik</option>
                                <option value="rusak ringan" {{ request('kondisi') == 'rusak ringan' ? 'selected' : '' }}>Rusak Ringan</option>
                                <option value="rusak berat" {{ request('kondisi') == 'rusak berat' ? 'selected' : '' }}>Rusak Berat</option>
                                <option value="tidak di ketahui" {{ request('kondisi') == 'tidak di ketahui' ? 'selected' : '' }}>Tidak Diketahui</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="penanggung_jawab" placeholder="Cari penanggung jawab..." value="{{ request('penanggung_jawab') }}">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary w-100" type="submit">
                                <i class="fa fa-filter"></i> Filter
                            </button>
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
                               
                                <th>Stok</th>
                                <th>Kondisi</th>
                                <th>Lokasi</th>
                               
                                <th>Tanggal Masuk</th> <!-- TAMBAHAN TANGGAL MASUK -->
                                <th>Gambar</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($barang as $item)
                                <tr>
                                    <td>{{ $loop->iteration + ($barang->currentPage() - 1) * $barang->perPage() }}</td>
                                    <td>{{ $item->nama_barang }}</td>
                                    <td>{{ $item->kategori ?? '-' }}</td> 
                                   
                                    <td>
                                        <span class="badge bg-{{ $item->getStokAttribute() > 0 ? 'success' : ($item->getStokAttribute() == 0 ? 'danger' : 'warning') }}">
                                            {{ $item->getStokAttribute() }}
                                        </span>
                                    </td>
                                    <td>{{ $item->kondisi }}</td>
                                    <td>{{ $item->lokasi }}</td>
                                    
                                    <!-- FORMAT TANGGAL MASUK (Berdasarkan waktu diinput ke sistem) -->
                                    <td>{{ $item->created_at ? $item->created_at->format('d-m-Y') : '-' }}</td>
                                    
                                    <td>
                                        @if($item->gambar)
                                            <a href="javascript:void(0)" onclick="viewImage('{{ asset('storage/' . $item->gambar) }}', '{{ $item->nama_barang }}')">
                                                <img src="{{ asset('storage/' . $item->gambar) }}" 
                                                     alt="Gambar Barang" 
                                                     width="50" 
                                                     height="50" 
                                                     style="object-fit: cover; border: 1px solid #ddd; border-radius: 4px; cursor: zoom-in;">
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <!-- TAMBAHAN TOMBOL DETAIL -->
                                            <a href="{{ route('barang.show', $item->id) }}"
                                               class="btn btn-info btn-sm" title="Detail">
                                                <i class="fa fa-eye" style="color: white;"></i>
                                            </a>
                                            <!-- EDIT & DELETE -->
                                            <a href="{{ route('barang.edit', $item->id) }}"
                                               class="btn btn-warning btn-sm" title="Edit">
                                                <i class="fa fa-edit" style="color: white;"></i>
                                            </a>
                                            <form action="{{ route('barang.destroy', $item->id) }}"
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                    <i class="fa fa-trash" style="color: white;"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center">Belum ada data barang</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0 text-muted">
                        Showing {{ $barang->firstItem() ?: 0 }} to {{ $barang->lastItem() ?: 0 }} of {{ $barang->total() }} entries
                    </div>
                    <div>
                        {{ $barang->links('vendor.pagination.bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal untuk Preview Gambar -->
<div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-labelledby="imagePreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imagePreviewModalLabel">Preview Gambar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img src="" id="modalPreviewImage" class="img-fluid rounded" alt="Preview" style="max-height: 500px;">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    function viewImage(src, title) {
        document.getElementById('modalPreviewImage').src = src;
        document.getElementById('imagePreviewModalLabel').innerText = 'Gambar: ' + title;
        var myModal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
        myModal.show();
    }
</script>

@endsection