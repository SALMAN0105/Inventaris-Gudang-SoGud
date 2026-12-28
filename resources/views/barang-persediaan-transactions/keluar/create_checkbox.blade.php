@extends('layouts.kai')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h4 class="card-title">Form Input Barang Persediaan Keluar</h4>
                <a href="{{ route('barang-persediaan-transactions.keluar.index') }}" class="btn btn-secondary btn-sm ms-auto">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
            </div>

            <div class="card-body">
                <form id="barangPersediaanKeluarForm" method="POST" 
                      action="{{ route('barang-persediaan-transactions.keluar.store') }}"
                      enctype="multipart/form-data">
                    @csrf

                    {{-- FILTER --}}
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <label>Kategori</label>
                            <select class="form-control" id="kategori_filter" name="kategori_filter">
                                <option value="">Semua Kategori</option>
                                <option value="Alat Tulis Kantor">Alat Tulis Kantor</option>
                                <option value="Komputer Supply">Komputer Supply</option>
                                <option value="Alat Kebersihan">Alat Kebersihan</option>
                                <option value="Bahan Kebersihan">Bahan Kebersihan</option>
                                <option value="Pemeliharaan Jaringan Listrik">Pemeliharaan Jaringan Listrik</option>
                                <option value="Pemeliharaan Air">Pemeliharaan Air</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label>Nama Barang</label>
                            <select class="form-control" id="barang_id" name="barang_id">
                                <option value="">-- Pilih Barang --</option>
                                @foreach($barangs as $barang)
                                    <option value="{{ $barang->id }}" 
                                            data-jumlah="{{ $barang->jumlah }}" 
                                            data-kategori="{{ $barang->kategori }}">
                                        {{ $barang->nama_barang }} (Tersedia: {{ $barang->jumlah }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- LOADING --}}
                    <div id="loading-indicator" class="alert alert-info text-center" style="display:none">
                        <i class="fa fa-spinner fa-spin"></i> Memuat barang-barang...
                    </div>

                    {{-- TABLE --}}
                    <div id="barang-section" style="display:none">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Pilih</th>
                                    <th>Nama Barang</th>
                                    <th>Kategori</th>
                                    <th>Stok</th>
                                    <th>Satuan</th>
                                    <th>Jumlah</th>
                                </tr>
                            </thead>
                            <tbody id="barang-list">
                                <tr>
                                    <td colspan="6" class="text-center">Pilih filter terlebih dahulu</td>
                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- INFO --}}
                    <div id="transaction-info" style="display:none">
                        <div class="row">
                            <div class="col-md-6">
                                <label>Tanggal Keluar *</label>
                                <input type="date" name="tanggal_keluar" class="form-control"
                                       value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label>Pengambil *</label>
                                <input type="text" name="instruktur" class="form-control" required>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-12">
                                <label>Keterangan</label>
                                <textarea name="keterangan" class="form-control" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-12">
                                <label>Gambar</label>
                                <input type="file" name="gambar" class="form-control" accept="image/*" onchange="previewImage(this)">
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
                    </div>

                    <div id="submit-section" class="mt-3" style="display:none">
                        <button class="btn btn-primary" id="submit-btn" disabled>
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
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    console.log('🔥 BARANG PERSEDIAAN KELUAR SCRIPT LOADED');

    const kategoriFilter = document.getElementById('kategori_filter');
    const barangSelect = document.getElementById('barang_id');
    const list = document.getElementById('barang-list');
    const loading = document.getElementById('loading-indicator');
    const section = document.getElementById('barang-section');
    const info = document.getElementById('transaction-info');
    const submitBtn = document.getElementById('submit-btn');
    
    // Store all barang options for filtering
    const allBarangOptions = Array.from(barangSelect.options).slice(1); // Exclude first option

    // Event listener for kategori filter
    kategoriFilter.addEventListener('change', () => {
        filterBarangByCategory();
        hideAllSections();
    });

    // Event listener for individual barang selection
    barangSelect.addEventListener('change', () => {
        if (!barangSelect.value) return;

        loading.style.display = 'block';
        section.style.display = 'block';

        // Get selected barang details
        const selectedOption = barangSelect.options[barangSelect.selectedIndex];
        const barangId = selectedOption.value;
        const namaBarang = selectedOption.text.split(' (Tersedia:')[0]; // Extract name from text
        const jumlah = selectedOption.getAttribute('data-jumlah');
        const kategori = selectedOption.getAttribute('data-kategori');

        // Clear the table and add single selected item
        list.innerHTML = '';

        list.innerHTML = `
            <tr>
                <td><input type="checkbox" class="chk" data-id="${barangId}"></td>
                <td>${namaBarang}</td>
                <td>${kategori}</td>
                <td>${jumlah}</td>
                <td>-</td>
                <td>
                    <input type="number" min="1" max="${jumlah}"
                           class="form-control qty"
                           name="barangs[${barangId}][jumlah]"
                           disabled>
                    <input type="hidden"
                           name="barangs[${barangId}][barang_id]"
                           value="${barangId}">
                </td>
            </tr>`;
        loading.style.display = 'none';
        info.style.display = 'block';
        document.getElementById('submit-section').style.display = 'block';

        // Add event listener to the checkbox
        const checkbox = document.querySelector('.chk');
        checkbox.addEventListener('change', e => {
            const qty = e.target.closest('tr').querySelector('.qty');
            qty.disabled = !e.target.checked;
            submitBtn.disabled = !document.querySelector('.chk:checked');
        });
    });

    // Filter barang options based on selected category
    function filterBarangByCategory() {
        const selectedKategori = kategoriFilter.value;
        
        // Clear current options except the first one
        while (barangSelect.options.length > 1) {
            barangSelect.remove(1);
        }
        
        // Filter and add options based on selected category
        allBarangOptions.forEach(option => {
            const optionKategori = option.getAttribute('data-kategori');
            if (!selectedKategori || optionKategori === selectedKategori) {
                barangSelect.add(option.cloneNode(true));
            }
        });
    }

    function hideAllSections() {
        section.style.display = 'none';
        info.style.display = 'none';
        document.getElementById('submit-section').style.display = 'none';
    }
    
    // Preview image when selected
    window.previewImage = function(input) {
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
    };
});
</script>
@endpush