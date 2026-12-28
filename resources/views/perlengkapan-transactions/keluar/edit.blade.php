@extends('layouts.kai')

@section('title', 'Edit Perlengkapan Pelatihan Keluar')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Edit Transaksi Perlengkapan Pelatihan Keluar</h4>
                    <a href="{{ route('perlengkapan-transactions.keluar.index') }}" class="btn btn-secondary btn-sm ms-auto">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('perlengkapan-transactions.keluar.update', $transaction->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="perlengkapan_pelatihan_id">Pilih Perlengkapan <span class="text-danger">*</span></label>
                                <select class="form-control" id="perlengkapan_pelatihan_id" name="perlengkapan_pelatihan_id" required>
                                    <option value="">-- Pilih Perlengkapan --</option>
                                    @foreach($perlengkapans as $p)
                                        <!-- Logika stok: Tampilkan stok saat ini (ditambah jumlah transaksi lama yang akan dikembalikan sementara saat edit) -->
                                        @php $currentAvailable = $p->jumlah + ($transaction->perlengkapan_pelatihan_id == $p->id ? $transaction->jumlah : 0); @endphp
                                        <option value="{{ $p->id }}" {{ old('perlengkapan_pelatihan_id', $transaction->perlengkapan_pelatihan_id) == $p->id ? 'selected' : '' }}>
                                            {{ $p->nama_perlengkapan }} (Max Tersedia: {{ $currentAvailable }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="jumlah">Jumlah Keluar <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="jumlah" name="jumlah" 
                                       value="{{ old('jumlah', $transaction->jumlah) }}" min="1" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tanggal Keluar <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_keluar" class="form-control" value="{{ old('tanggal_keluar', $transaction->tanggal_keluar) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Instruktur (Peminjam) <span class="text-danger">*</span></label>
                                <input type="text" name="instruktur" class="form-control" value="{{ old('instruktur', $transaction->instruktur) }}" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Gambar Bukti (Opsional)</label>
                                <input type="file" name="gambar" class="form-control" accept="image/*">
                                @if($transaction->gambar)
                                    <div class="mt-2">
                                        <p class="text-muted">Gambar saat ini:</p>
                                        <img src="{{ asset('storage/' . $transaction->gambar) }}" alt="Gambar Transaksi" width="100" style="border-radius: 5px;">
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" name="hapus_gambar" value="1" id="hapus_gambar">
                                            <label class="form-check-label" for="hapus_gambar">Hapus gambar saat ini</label>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea name="keterangan" class="form-control" rows="3">{{ old('keterangan', $transaction->keterangan) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mt-4">
                        <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Update Transaksi</button>
                        <a href="{{ route('perlengkapan-transactions.keluar.index') }}" class="btn btn-secondary"> Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection