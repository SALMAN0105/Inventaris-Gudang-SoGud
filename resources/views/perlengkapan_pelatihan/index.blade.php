@extends('layouts.kai')

@section('title', 'Data Perlengkapan Pelatihan')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Data Perlengkapan Pelatihan</h4>
                    <div class="ms-auto d-flex gap-2">
                        <a href="{{ route('perlengkapan-pelatihan.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Tambah Perlengkapan
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
            
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="table-responsive mt-3">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Nama Perlengkapan</th>
                                <th>Satuan</th>
                                <th>Jumlah</th>
                                <th>Deskripsi</th>
                                <th>Gambar</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($perlengkapan as $item)
                                <tr>
                                    <td>{{ $loop->iteration + ($perlengkapan->currentPage() - 1) * $perlengkapan->perPage() }}</td>  
                                    <td>{{ $item->nama_perlengkapan }}</td>
                                    <td>{{ $item->satuan }}</td>
                                    <td>
                                        <span class="badge bg-{{ $item->sisa_stok > 0 ? 'success' : 'danger' }}">
                                            {{ $item->sisa_stok }}
                                        </span>
                                    </td>
                                    <td>{{ Str::limit($item->deskripsi, 50) }}</td>
                                    <td>
                                        @if($item->gambar)
                                            <a href="javascript:void(0)" 
                                               onclick="viewImage('{{ asset('storage/' . $item->gambar) }}', '{{ $item->nama_perlengkapan }}')">
                                                <img src="{{ asset('storage/' . $item->gambar) }}" 
                                                     alt="Gambar Perlengkapan" 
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
                                            <a href="{{ route('perlengkapan-pelatihan.show', $item->id) }}" 
                                               class="btn btn-primary btn-sm" title="Lihat Detail">
                                                <i class="fas fa-eye" style="color: white;"></i>
                                            </a>
                                            <a href="{{ route('perlengkapan-pelatihan.edit', $item->id) }}" 
                                               class="btn btn-warning btn-sm" title="Edit">
                                                <i class="fas fa-edit" style="color: white;"></i>
                                            </a>
                                            <form action="{{ route('perlengkapan-pelatihan.destroy', $item->id) }}" 
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus perlengkapan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                    <i class="fas fa-trash" style="color: white;"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center">Belum ada data perlengkapan pelatihan</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0 text-muted">
                        Showing {{ $perlengkapan->firstItem() ?: 0 }} to {{ $perlengkapan->lastItem() ?: 0 }} of {{ $perlengkapan->total() }} entries
                    </div>
                    <div>
                        {{ $perlengkapan->links('vendor.pagination.bootstrap-4') }}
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
                <img src="" id="modalPreviewImage" class="img-fluid rounded" alt="Preview" style="max-width: 350px; max-height: 60vh; object-fit: contain;">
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