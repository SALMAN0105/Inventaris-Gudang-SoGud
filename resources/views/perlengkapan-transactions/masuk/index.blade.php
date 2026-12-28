@extends('layouts.kai')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Transaksi Perlengkapan Pelatihan Masuk</h4>
                    <a href="{{ route('perlengkapan-transactions.masuk.create') }}" class="btn btn-primary btn-sm ms-auto">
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

                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Nama Perlengkapan</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Tanggal Masuk</th>
                                <th>Supplier</th>
                                <th>Penerima</th>
                                <th>Gambar</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $transaction)
                                <tr>
                                    <td>{{ $loop->iteration + ($transactions->currentPage() - 1) * $transactions->perPage() }}</td>
                                    <td>{{ $transaction->nama_perlengkapan }}</td>
                                    <td>{{ $transaction->jumlah }}</td>
                                    <td>{{ $transaction->satuan }}</td>
                                    <td>{{ \Carbon\Carbon::parse($transaction->tanggal_masuk)->format('d-m-Y') }}</td>
                                    <td>{{ $transaction->supplier ?? '-' }}</td>
                                    <td>{{ $transaction->penerima_barang ?? '-' }}</td>
                                    
                                    <td>
                                        @if($transaction->gambar)
                                            <img src="{{ asset('storage/' . $transaction->gambar) }}" 
                                                 alt="Bukti Masuk" 
                                                 width="80" 
                                                 height="80" 
                                                 style="object-fit: cover; border-radius: 5px; border: 1px solid #ddd; cursor: pointer;"
                                                 onclick="viewImage('{{ asset('storage/' . $transaction->gambar) }}', '{{ $transaction->nama_perlengkapan }}')"
                                                 title="Klik untuk memperbesar">
                                        @else
                                            <span class="badge bg-secondary">Tidak ada gambar</span>
                                        @endif
                                    </td>

                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('perlengkapan-transactions.masuk.edit', $transaction->id) }}" 
                                               class="btn btn-warning btn-sm" title="Edit">
                                                <i class="fa fa-edit" style="color: white;"></i> Edit
                                            </a>
                                            <form action="{{ route('perlengkapan-transactions.masuk.destroy', $transaction->id) }}" 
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
                                    <td colspan="9" class="text-center py-4">
                                        <div class="text-muted">
                                            <i class="fa fa-inbox fa-3x mb-3 d-block"></i>
                                            Belum ada transaksi perlengkapan pelatihan masuk
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0 text-muted small">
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

<!-- Modal Preview Gambar -->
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