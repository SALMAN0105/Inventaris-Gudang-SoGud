@extends('layouts.kai')

@section('title', 'Data Bahan')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Data Bahan</h4>
                    <div class="ms-auto d-flex gap-2">
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#importBahanModal">
                            <i class="fas fa-file-excel"></i> Import Excel
                        </button>
                        <a href="{{ route('bahan.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Tambah Bahan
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

                <form method="GET" action="{{ route('bahan.index') }}" class="mb-3">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="kejuruan_id">Filter Kejuruan</label>
                                <select class="form-control" id="kejuruan_id" name="kejuruan_id" onchange="this.form.submit()">
                                    <option value="">-- Semua Kejuruan --</option>
                                    @foreach($kejuruanList as $kejuruan)
                                        <option value="{{ $kejuruan->id }}" {{ request('kejuruan_id') == $kejuruan->id ? 'selected' : '' }}>
                                            {{ $kejuruan->kode_kejuruan }} - {{ $kejuruan->nama_kejuruan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="program_pelatihan_id">Filter Program Pelatihan</label>
                                <select class="form-control" id="program_pelatihan_id" name="program_pelatihan_id" onchange="this.form.submit()">
                                    <option value="">-- Semua Program --</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="paket_id">Filter Paket</label>
                                <select class="form-control" id="paket_id" name="paket_id" onchange="this.form.submit()">
                                    <option value="">-- Semua Paket --</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Nama Persediaan</th>
                                <th>Satuan</th>
                                <th>Jumlah Stok</th>
                                <th>Spesifikasi</th>
                                <th>Gambar</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bahan as $item)
                                <tr>
                                    <td>{{ $loop->iteration + ($bahan->currentPage() - 1) * $bahan->perPage() }}</td>
                                    <td>{{ $item->nama_bahan }}</td>
                                    <td>{{ $item->satuan }}</td>
                                    <td>
                                        <span class="badge bg-{{ $item->current_stock > 0 ? 'success' : ($item->current_stock == 0 ? 'danger' : 'warning') }}">
                                            {{ $item->current_stock }}
                                        </span>
                                    </td>
                                    <td>{{ $item->spesifikasi }}</td>
                                    <td>
                                        @if($item->gambar)
                                            {{-- Penambahan fungsi klik pada gambar --}}
                                            <a href="javascript:void(0)" onclick="viewImage('{{ asset('storage/' . $item->gambar) }}', '{{ $item->nama_bahan }}')">
                                                <img src="{{ asset('storage/' . $item->gambar) }}" 
                                                     alt="Gambar Bahan" 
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
                                            <a href="{{ route('bahan.show', $item->id) }}" 
                                               class="btn btn-primary btn-sm" title="Lihat Detail">
                                                <i class="fas fa-eye" style="color: white;"></i>
                                            </a>
                                            <a href="{{ route('bahan.edit', $item->id) }}" 
                                               class="btn btn-warning btn-sm" title="Edit">
                                                <i class="fas fa-edit" style="color: white;"></i>
                                            </a>
                                            <form action="{{ route('bahan.destroy', $item->id) }}" 
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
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
                                    <td colspan="7" class="text-center">Belum ada data bahan</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0 text-muted">
                        Showing {{ $bahan->firstItem() ?: 0 }} to {{ $bahan->lastItem() ?: 0 }} of {{ $bahan->total() }} entries
                    </div>
                    <div>
                        {{ $bahan->withQueryString()->links('vendor.pagination.bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Import Excel Bahan -->
<div class="modal fade" id="importBahanModal" tabindex="-1" aria-labelledby="importBahanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importBahanModalLabel">Import Data Bahan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('bahan.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="file_excel" class="form-label">Pilih File Excel (.xls, .xlsx)</label>
                        <input type="file" name="file_excel" id="file_excel" class="form-control" accept=".xls,.xlsx" required>
                    </div>

                    <div class="alert alert-info mb-0">
                        <strong>Format Excel:</strong>
                        <p class="mb-2">Baris pertama harus berisi header berikut:</p>
                        <code>kejuruan, program_pelatihan, kode_paket, nama_bahan, spesifikasi, satuan, deskripsi, jumlah</code>
                        <hr>
                        <p class="mb-1"><strong>Kolom yang dibaca:</strong> kejuruan, program_pelatihan, kode_paket, nama_bahan, spesifikasi, satuan, deskripsi, jumlah.</p>
                        <p class="mb-0"><strong>Catatan:</strong> nama kejuruan dan program pelatihan harus sama dengan data aplikasi. Gunakan kode paket, misalnya <code>SE01</code>.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-file-import"></i> Import
                    </button>
                </div>
            </form>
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

{{-- Script Gabungan (Filter API & Image View) --}}
<script>
// Fungsi untuk Melihat Gambar
function viewImage(src, title) {
    document.getElementById('modalPreviewImage').src = src;
    document.getElementById('imagePreviewModalLabel').innerText = 'Gambar: ' + title;
    var myModal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
    myModal.show();
}

// Fungsi untuk Filter Cascading
document.addEventListener('DOMContentLoaded', function() {
    const kejuruanSelect = document.getElementById('kejuruan_id');
    const programSelect = document.getElementById('program_pelatihan_id');
    const paketSelect = document.getElementById('paket_id');
    
    const currentProgramId = "{{ request('program_pelatihan_id') }}";
    const currentPaketId = "{{ request('paket_id') }}";
    
    function populatePrograms(kejuruanId) {
        programSelect.innerHTML = '<option value="">-- Semua Program --</option>';
        if (!kejuruanId) return;
        
        fetch("{{ url('api/program-pelatihan-by-kejuruan') }}/" + kejuruanId)
            .then(res => res.json())
            .then(data => {
                data.forEach(p => {
                    let opt = new Option(p.nama_program, p.id);
                    if (p.id == currentProgramId) opt.selected = true;
                    programSelect.add(opt);
                });
            });
    }
    
    function populatePakets(programId) {
        paketSelect.innerHTML = '<option value="">-- Semua Paket --</option>';
        if (!programId) return;
        
        fetch("{{ url('api/paket-by-program') }}/" + programId)
            .then(res => res.json())
            .then(data => {
                data.forEach(p => {
                    let opt = new Option(p.nama_paket, p.id);
                    if (p.id == currentPaketId) opt.selected = true;
                    paketSelect.add(opt);
                });
            });
    }
    
    kejuruanSelect.addEventListener('change', function() {
        populatePrograms(this.value);
        // Script ini otomatis submit form saat filter berubah
    });
    
    programSelect.addEventListener('change', function() {
        populatePakets(this.value);
    });
    
    if (kejuruanSelect.value) populatePrograms(kejuruanSelect.value);
    if (currentProgramId) populatePakets(currentProgramId);
});
</script>
@endsection