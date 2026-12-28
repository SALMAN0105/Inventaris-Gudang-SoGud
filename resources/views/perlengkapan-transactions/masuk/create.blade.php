@extends('layouts.kai')

@section('title', 'Tambah Perlengkapan Pelatihan Masuk')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Input Perlengkapan Pelatihan Masuk</h4>
                    <a href="{{ route('perlengkapan-transactions.masuk.index') }}" class="btn btn-secondary btn-sm ms-auto">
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

                <form action="{{ route('perlengkapan-transactions.masuk.store') }}" method="POST" enctype="multipart/form-data" id="perlengkapanMasukForm">
                    @csrf
                    
                    <!-- Daftar Perlengkapan Langsung Ditampilkan -->
                    <div id="perlengkapan-section" class="mb-4">
                        <h5>Pilih Perlengkapan yang Masuk</h5>
                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-bordered table-head-bg-primary">
                                <thead>
                                    <tr>
                                        <th width="5%">Pilih</th>
                                        <th>Nama Perlengkapan</th>
                                        <th>Satuan</th>
                                        <th width="20%">Jumlah Masuk</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($perlengkapans as $p)
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="perlengkapan-checkbox form-check-input" value="{{ $p->id }}" onchange="togglePerlengkapanInput({{ $p->id }})">
                                        </td>
                                        <td>{{ $p->nama_perlengkapan }}</td>
                                        <td>{{ $p->satuan }}</td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm" id="qty_{{ $p->id }}" name="perlengkapan[{{ $p->id }}][jumlah]" min="1" value="1" disabled>
                                            <input type="hidden" id="hidden_id_{{ $p->id }}" name="perlengkapan[{{ $p->id }}][perlengkapan_pelatihan_id]" value="{{ $p->id }}" disabled>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="text-center">Data perlengkapan master kosong. Silakan isi master data terlebih dahulu.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Informasi Transaksi (Akan muncul jika ada barang dicentang) -->
                    <div id="transaction-info-section" style="display: none;">
                        <hr>
                        <h5>Informasi Transaksi</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="tanggal_masuk">Tanggal Masuk <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="tanggal_masuk" name="tanggal_masuk" 
                                           value="{{ old('tanggal_masuk', date('Y-m-d')) }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="supplier">Supplier <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="supplier" name="supplier" 
                                           value="{{ old('supplier') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="penerima_barang">Penerima Barang <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="penerima_barang" name="penerima_barang" 
                                           value="{{ old('penerima_barang') }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="gambar">Bukti Gambar</label>
                                    <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*">
                                    <small class="text-muted">Format: jpeg, png, jpg | Max: 2MB</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="keterangan">Keterangan</label>
                                    <textarea class="form-control" id="keterangan" name="keterangan" rows="2" placeholder="Masukkan keterangan tambahan...">{{ old('keterangan') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> Simpan Transaksi
                            </button>
                            <a href="{{ route('perlengkapan-transactions.masuk.index') }}" class="btn btn-secondary">
                                <i class="fa fa-times"></i> Batal
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function togglePerlengkapanInput(id) {
    const chk = document.querySelector(`input[value="${id}"]`);
    const inputQty = document.getElementById(`qty_${id}`);
    const inputHiddenId = document.getElementById(`hidden_id_${id}`);
    
    // Aktifkan/Matikan input berdasarkan status centang
    const isNotChecked = !chk.checked;
    inputQty.disabled = isNotChecked;
    inputHiddenId.disabled = isNotChecked;
    
    checkPerlengkapanSelection();
}

function checkPerlengkapanSelection() {
    const count = document.querySelectorAll('.perlengkapan-checkbox:checked').length;
    // Munculkan form bawah jika minimal ada 1 barang dicentang
    document.getElementById('transaction-info-section').style.display = count > 0 ? 'block' : 'none';
}
</script>
@endsection