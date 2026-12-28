@extends('layouts.kai')

@section('title', 'Tambah Transaksi Barang Persediaan Masuk')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Input Barang Persediaan Masuk</h4>
                    <a href="{{ route('barang-persediaan-transactions.masuk.index') }}" class="btn btn-secondary btn-sm ms-auto">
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

                    <form action="{{ route('barang-persediaan-transactions.masuk.store') }}" method="POST" id="barangMasukForm">
                    @csrf
                    <!-- Step 1: Selection Filters -->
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
                                        <th>Satuan</th>
                                        <th>Jumlah</th>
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
                                            <td>{{ $barang->satuan }}</td>
                                            <td>
                                                <input type="number" class="form-control barang-quantity" id="qty_{{ $barang->id }}" 
                                                       name="barangs[{{ $barang->id }}][jumlah]" min="1" value="0" disabled 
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
                                    <label for="tanggal_masuk">Tanggal Masuk <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="tanggal_masuk" name="tanggal_masuk" 
                                           value="{{ old('tanggal_masuk', date('Y-m-d')) }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="keterangan">Keterangan</label>
                            <textarea class="form-control" id="keterangan" name="keterangan" rows="3">{{ old('keterangan') }}</textarea>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-group mt-3" id="submit-section" style="display: none;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                        <a href="{{ route('barang-persediaan-transactions.masuk.index') }}" class="btn btn-secondary">
                            <i class="fa fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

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

// Clean up form before submission
document.getElementById('barangMasukForm').addEventListener('submit', function(e) {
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
