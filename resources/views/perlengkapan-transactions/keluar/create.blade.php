@extends('layouts.kai')

@section('title', 'Tambah Perlengkapan Pelatihan Keluar')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h4 class="card-title">Form Input Perlengkapan Pelatihan Keluar</h4>
                <a href="{{ route('perlengkapan-transactions.keluar.index') }}" class="btn btn-secondary btn-sm ms-auto">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
            </div>

            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <strong>Maaf!</strong> Ada kesalahan pada input Anda:<br><br>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="perlengkapanKeluarForm" method="POST" action="{{ route('perlengkapan-transactions.keluar.store') }}" enctype="multipart/form-data">
                    @csrf

                    <!-- Daftar Perlengkapan Langsung Ditampilkan -->
                    <div id="perlengkapan-section" class="mb-4">
                        <h5>Pilih Perlengkapan yang Dikeluarkan</h5>
                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-bordered table-head-bg-primary">
                                <thead>
                                    <tr>
                                        <th width="5%">Pilih</th>
                                        <th>Nama Perlengkapan</th>
                                        <th>Sisa Stok Saat Ini</th>
                                        <th width="20%">Jumlah Keluar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($perlengkapans as $p)
                                    <tr>
                                        <td class="text-center">
                                            <!-- Matikan checkbox jika stok 0 -->
                                            <input type="checkbox" class="perlengkapan-checkbox form-check-input" 
                                                   value="{{ $p->id }}" 
                                                   onchange="togglePerlengkapanInput({{ $p->id }})"
                                                   {{ $p->jumlah <= 0 ? 'disabled' : '' }}>
                                        </td>
                                        <td>{{ $p->nama_perlengkapan }}</td>
                                        <td>
                                            <span class="badge bg-{{ $p->jumlah > 0 ? 'success' : 'danger' }}">
                                                {{ $p->jumlah }} {{ $p->satuan }}
                                            </span>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm" 
                                                   id="qty_{{ $p->id }}" 
                                                   name="perlengkapan[{{ $p->id }}][jumlah]" 
                                                   min="1" max="{{ $p->jumlah }}" value="1" disabled>
                                            <input type="hidden" id="hidden_id_{{ $p->id }}" name="perlengkapan[{{ $p->id }}][perlengkapan_pelatihan_id]" value="{{ $p->id }}" disabled>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="text-center">Data perlengkapan master kosong.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Informasi Transaksi (Akan muncul jika ada barang dicentang) -->
                    <div id="transaction-info-section" style="display: none;">
                        <hr>
                        <h5>Informasi Transaksi Keluar</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Tanggal Keluar <span class="text-danger">*</span></label>
                                    <input type="date" name="tanggal_keluar" class="form-control" value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Instruktur (Peminjam) <span class="text-danger">*</span></label>
                                    <input type="text" name="instruktur" class="form-control" value="{{ old('instruktur') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Gambar Bukti (Opsional)</label>
                                    <input type="file" name="gambar" class="form-control" accept="image/*">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Keterangan Tambahan</label>
                                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Opsional...">{{ old('keterangan') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mt-3">
                            <button type="submit" class="btn btn-primary" id="submit-btn">
                                <i class="fa fa-save"></i> Simpan Transaksi Keluar
                            </button>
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