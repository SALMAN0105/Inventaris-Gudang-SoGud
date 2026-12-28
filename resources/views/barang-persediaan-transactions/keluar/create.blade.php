@extends('layouts.kai')

@section('title', 'Tambah Transaksi Barang Persediaan Keluar')

@section('content')
<div class="page-header">
    
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Input Barang Persediaan Keluar</h4>
                    <a href="{{ route('barang-persediaan-transactions.keluar.index') }}" class="btn btn-secondary btn-sm ms-auto">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('barang-persediaan-transactions.keluar.store') }}" method="POST" enctype="multipart/form-data" id="barangKeluarForm">
                    @csrf

                    <div class="progress-steps mb-4">
                        <div class="step active">
                            <div class="step-number">1</div>
                            <div class="step-label">Filter Barang</div>
                        </div>
                        <div class="step">
                            <div class="step-number">2</div>
                            <div class="step-label">Pilih Barang</div>
                        </div>
                        <div class="step">
                            <div class="step-number">3</div>
                            <div class="step-label">Detail Transaksi</div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="kategori_filter">Filter by Kategori</label>
                                <select class="form-control" id="kategori_filter">
                                    <option value="">Semua Kategori</option>
                                    <option value="Alat Tulis Kantor">Alat Tulis Kantor</option>
                                    <option value="Komputer Supply">Komputer Supply</option>
                                    <option value="Alat Kebersihan">Alat Kebersihan</option>
                                    <option value="Bahan Kebersihan">Bahan Kebersihan</option>
                                    <option value="Pemeliharaan Jaringan Listrik">Pemeliharaan Jaringan Listrik</option>
                                    <option value="Pemeliharaan Air">Pemeliharaan Air</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Barang Selection Section -->
                    <div id="barang-section" class="mb-4">
                        <h5>Daftar Barang</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Pilih</th>
                                        <th>Nama Barang</th>
                                        <th>Spesifikasi</th>
                                        <th>Kategori</th>
                                        <th>Stok Tersedia</th>
                                        <th>Satuan</th>
                                        <th>Jumlah Keluar</th>
                                    </tr>
                                </thead>
                                <tbody id="barang-list">
                                    @foreach($barangs as $barang)
                                        <tr data-kategori="{{ $barang->kategori }}">
                                            <td>
                                                <input type="checkbox" class="barang-checkbox" value="{{ $barang->id }}" 
                                                       onchange="toggleBarangInput({{ $barang->id }})">
                                            </td>
                                            <td>{{ $barang->nama_barang }}</td>
                                            <td>{{ $barang->spesifikasi ?? '-' }}</td>
                                            <td>{{ $barang->kategori }}</td>
                                            <td>{{ $barang->jumlah }}</td>
                                            <td>{{ $barang->satuan }}</td>
                                            <td>
                                                <input type="number" class="form-control barang-quantity" id="qty_{{ $barang->id }}" 
                                                       name="barangs[{{ $barang->id }}][jumlah]" min="1" max="{{$barang->jumlah}}" value="0" disabled 
                                                       style="width: 100px;" placeholder="Jumlah">
                                                <input type="hidden" name="barangs[{{ $barang->id }}][barang_id]" value="{{ $barang->id }}" disabled>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Step 3: Transaction Details -->
                    <div id="transaction-details-section" style="display: none;">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="tanggal_keluar">Tanggal Keluar <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="tanggal_keluar" name="tanggal_keluar" 
                                           value="{{ old('tanggal_keluar', date('Y-m-d')) }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="instruktur">Instruktur <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="instruktur" name="instruktur" 
                                           value="{{ old('instruktur') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="keterangan">Keterangan</label>
                            <textarea class="form-control" id="keterangan" name="keterangan" rows="3">{{ old('keterangan') }}</textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="gambar">Gambar</label>
                            <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*" onchange="previewImage(this)">
                            <small class="text-muted">Format: jpeg, png, jpg | Max: 2MB</small>
                            
                            <!-- Image Preview Container -->
                            <div id="imagePreviewContainer" style="display: none; margin-top: 10px;">
                                <label>Preview Gambar:</label><br>
                                <a href="#" class="image-preview-link" data-bs-toggle="modal" data-bs-target="#imagePreviewModal">
                                    <img id="imagePreview" src="" alt="Preview" style="max-width: 200px; max-height: 200px; object-fit: cover; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-group mt-3" id="submit-section" style="display: none;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                        <a href="{{ route('barang-persediaan-transactions.keluar.index') }}" class="btn btn-secondary">
                            <i class="fa fa-times"></i> Batal
                        </a>
                    </div>
                </form>
                
                <!-- Image Preview Modal -->
                <div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-labelledby="imagePreviewModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="imagePreviewModalLabel">Preview Gambar</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body text-center">
                                <img id="modalImagePreview" src="" alt="Preview" class="img-fluid" style="max-height: 70vh; width: auto;">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.progress-steps {
    display: flex;
    justify-content: space-between;
    position: relative;
    margin: 20px 0 40px;
}

.progress-steps::before {
    content: '';
    position: absolute;
    top: 20px;
    left: 0;
    right: 0;
    height: 3px;
    background-color: #e0e0e0;
    z-index: 1;
}

.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    z-index: 2;
    width: 100%;
}

.step:not(:last-child) {
    margin-right: 10px;
}

.step.active .step-number {
    background-color: #4361ee;
    color: white;
}

.step.completed .step-number {
    background-color: #28a745;
    color: white;
}

.step-number {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #e0e0e0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin-bottom: 8px;
    border: 2px solid white;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.step-label {
    text-align: center;
    font-size: 14px;
    color: #666;
    font-weight: 500;
}

.step.active .step-label {
    color: #4361ee;
    font-weight: 600;
}

.step.completed .step-label {
    color: #28a745;
    font-weight: 600;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const kategoriFilter = document.getElementById('kategori_filter');
    const barangList = document.getElementById('barang-list');
    const allRows = Array.from(barangList.querySelectorAll('tr'));

    kategoriFilter.addEventListener('change', function() {
        const selectedKategori = this.value;
        
        allRows.forEach(row => {
            const rowKategori = row.getAttribute('data-kategori');
            if (!selectedKategori || rowKategori === selectedKategori) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
                const checkbox = row.querySelector('.barang-checkbox');
                if (checkbox && checkbox.checked) {
                    checkbox.checked = false;
                    toggleBarangInput(checkbox.value);
                }
            }
        });
    });
});

function toggleBarangInput(barangId) {
    const checkbox = document.querySelector(`input[value="${barangId}"].barang-checkbox`);
    const qtyInput = document.getElementById(`qty_${barangId}`);
    const hiddenInput = qtyInput.nextElementSibling;
    
    if (checkbox.checked) {
        qtyInput.disabled = false;
        hiddenInput.disabled = false;
        qtyInput.focus();
    } else {
        qtyInput.disabled = true;
        hiddenInput.disabled = true;
        qtyInput.value = '0';
    }
    
    checkBarangSelection();
}

function checkBarangSelection() {
    const checkboxes = document.querySelectorAll('.barang-checkbox:checked');
    const transactionDetailsSection = document.getElementById('transaction-details-section');
    const submitSection = document.getElementById('submit-section');
    
    if (checkboxes.length > 0) {
        transactionDetailsSection.style.display = 'block';
        submitSection.style.display = 'block';
    } else {
        transactionDetailsSection.style.display = 'none';
        submitSection.style.display = 'none';
    }
}

// Preview image when selected
function previewImage(input) {
    const previewContainer = document.getElementById('imagePreviewContainer');
    const previewImage = document.getElementById('imagePreview');
    const modalPreviewImage = document.getElementById('modalImagePreview');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            previewImage.src = e.target.result;
            modalPreviewImage.src = e.target.result;
            previewContainer.style.display = 'block';
            
            // Update modal image when clicked
            document.querySelectorAll('.image-preview-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                });
            });
        }
        
        reader.readAsDataURL(input.files[0]);
    } else {
        previewContainer.style.display = 'none';
    }
}

// Clean up form before submission
document.getElementById('barangKeluarForm').addEventListener('submit', function(e) {
    const rows = document.querySelectorAll('#barang-list tr');
    
    rows.forEach(row => {
        const checkbox = row.querySelector('.barang-checkbox');
        if (checkbox && !checkbox.checked) {
            const inputs = row.querySelectorAll('input');
            inputs.forEach(input => {
                if(input.type !== 'checkbox') {
                    input.disabled = true;
                }
            });
        }
    });
});
</script>
@endsection
