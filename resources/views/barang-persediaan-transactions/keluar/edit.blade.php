@extends('layouts.kai')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Edit Transaksi Barang Persediaan Keluar</h4>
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

                <form action="{{ route('barang-persediaan-transactions.keluar.update', $transaction->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="barang_kategori">Kategori Barang</label>
                                <input type="text" class="form-control" id="barang_kategori" value="{{ $transaction->barang->kategori ?? '-' }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="barang_id">Barang <span class="text-danger">*</span></label>
                                <select class="form-control" id="barang_id" name="barang_id" required>
                                    <option value="">-- Pilih Barang --</option>
                                    @foreach($barangs as $barang)
                                        <option value="{{ $barang->id }}" 
                                            data-jumlah="{{ $barang->jumlah }}" 
                                            data-kategori="{{ $barang->kategori }}"
                                            {{ $transaction->barang_id == $barang->id ? 'selected' : '' }}>
                                            {{ $barang->nama_barang }} (Tersedia: {{ $barang->jumlah }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="jumlah">Jumlah <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="jumlah" name="jumlah" 
                                       value="{{ old('jumlah', $transaction->jumlah) }}" min="1" max="0" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tanggal_keluar">Tanggal Keluar <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="tanggal_keluar" name="tanggal_keluar" 
                                       value="{{ old('tanggal_keluar', $transaction->tanggal_keluar) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="instruktur">Pengambil</label>
                                <input type="text" class="form-control" id="instruktur" name="instruktur" 
                                       value="{{ old('instruktur', $transaction->instruktur) }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="keterangan">Keterangan</label>
                        <textarea class="form-control" id="keterangan" name="keterangan" rows="3">{{ old('keterangan', $transaction->keterangan) }}</textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="gambar">Gambar</label>
                        <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*">
                        <small class="text-muted">Format: jpeg, png, jpg | Max: 2MB</small>
                        @php
                            $hasImage = $transaction->gambar && \Illuminate\Support\Facades\Storage::disk('public')->exists($transaction->gambar);
                        @endphp
                        @if($hasImage)
                            <div class="mt-2">
                                <label>Current Image:</label><br>
                                <a href="#" class="image-link" data-bs-toggle="modal" data-bs-target="#currentImageModal">
                                    <img src="{{ route('image.show', ['path' => $transaction->gambar]) }}" 
                                         alt="Current Transaction Image" 
                                         width="100" 
                                         height="100" 
                                         style="object-fit: cover; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;"
                                         onerror="this.style.display='none'; this.nextSibling.style.display='inline';">
                                </a>
                                <span class="text-muted" style="display: none;">Gambar tidak dapat dimuat</span>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="hapus_gambar" value="1" id="hapusGambar">
                                    <label class="form-check-label" for="hapusGambar">
                                        Hapus Gambar Saat Ini
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Current Image Modal -->
                            <div class="modal fade" id="currentImageModal" tabindex="-1" aria-labelledby="currentImageModalLabel" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="currentImageModalLabel">Detail Gambar Transaksi</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body text-center">
                                            <img src="{{ route('image.show', ['path' => $transaction->gambar]) }}" 
                                                 alt="Current Transaction Image" 
                                                 class="img-fluid"
                                                 style="max-height: 70vh; width: auto;">
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Update
                        </button>
                        <a href="{{ route('barang-persediaan-transactions.keluar.index') }}" class="btn btn-secondary">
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
    const barangSelect = document.getElementById('barang_id');
    const jumlahInput = document.getElementById('jumlah');
    const kategoriField = document.getElementById('barang_kategori');
    
    // Set max value and category on page load
    const initialSelectedOption = barangSelect.options[barangSelect.selectedIndex];
    if (initialSelectedOption) {
        const maxJumlah = initialSelectedOption.getAttribute('data-jumlah');
        const kategori = initialSelectedOption.getAttribute('data-kategori');
        if (maxJumlah) {
            jumlahInput.max = maxJumlah;
            jumlahInput.placeholder = `Maksimal: ${maxJumlah}`;
        }
        kategoriField.value = kategori || '-';
    }
    
    barangSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const maxJumlah = selectedOption.getAttribute('data-jumlah');
        const kategori = selectedOption.getAttribute('data-kategori');
        
        if (maxJumlah) {
            jumlahInput.max = maxJumlah;
            jumlahInput.placeholder = `Maksimal: ${maxJumlah}`;
        } else {
            jumlahInput.max = 0;
            jumlahInput.placeholder = '';
        }
        
        kategoriField.value = kategori || '-';
    });
    
    // Handle image click to open modal
    const imageLinks = document.querySelectorAll('.image-link');
    imageLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
        });
    });
});
</script>
@endsection