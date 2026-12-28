@extends('layouts.kai')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Edit Transaksi Perlengkapan Pelatihan Masuk</h4>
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

                <form action="{{ route('perlengkapan-transactions.masuk.update', $transaction->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="perlengkapan_pelatihan_id">Pilih Perlengkapan <span class="text-danger">*</span></label>
                                <select class="form-control" id="perlengkapan_pelatihan_id" name="perlengkapan_pelatihan_id" required>
                                    <option value="">-- Pilih Perlengkapan --</option>
                                    @foreach($perlengkapans as $p)
                                        <option value="{{ $p->id }}" {{ old('perlengkapan_pelatihan_id', $transaction->perlengkapan_pelatihan_id) == $p->id ? 'selected' : '' }}>
                                            {{ $p->nama_perlengkapan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="jumlah">Jumlah Masuk <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="jumlah" name="jumlah" 
                                       value="{{ old('jumlah', $transaction->jumlah) }}" min="1" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tanggal_masuk">Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="tanggal_masuk" name="tanggal_masuk" 
                                       value="{{ old('tanggal_masuk', $transaction->tanggal_masuk) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="supplier">Supplier</label>
                                <input type="text" class="form-control" id="supplier" name="supplier" 
                                       value="{{ old('supplier', $transaction->supplier) }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="penerima_barang">Penerima Barang</label>
                        <input type="text" class="form-control" id="penerima_barang" name="penerima_barang" 
                               value="{{ old('penerima_barang', $transaction->penerima_barang) }}">
                    </div>

                    <div class="form-group">
                        <label for="keterangan">Keterangan</label>
                        <textarea class="form-control" id="keterangan" name="keterangan" rows="3">{{ old('keterangan', $transaction->keterangan) }}</textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="gambar">Ubah Bukti Gambar (Opsional)</label>
                        <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*">
                        <small class="text-muted">Format: jpeg, png, jpg | Max: 2MB. Kosongkan jika tidak diganti.</small>
                        
                        @if($transaction->gambar)
                        <div class="mt-2">
                            <label>Gambar Saat Ini:</label><br>
                            <img src="{{ asset('storage/' . $transaction->gambar) }}" 
                                 alt="Current Transaction Image" 
                                 width="100" 
                                 height="100" 
                                 style="object-fit: cover; border: 1px solid #ddd; border-radius: 4px;">
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="hapus_gambar" value="1" id="hapusGambar">
                                    <label class="form-check-label" for="hapusGambar">
                                        Hapus Gambar Saat Ini
                                    </label>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Update Transaksi
                        </button>
                        <a href="{{ route('perlengkapan-transactions.masuk.index') }}" class="btn btn-secondary">
                            <i class="fa fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection