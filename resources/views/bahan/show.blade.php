@extends('layouts.kai')

@section('content')
<div class="page-inner">
    <div class="page-header">
        <h4 class="page-title">Detail Bahan</h4>
        <ul class="breadcrumbs">
            <li class="nav-home">
                <a href="{{ route('home') }}">
                    <i class="flaticon-home"></i>
                </a>
            </li>
            <li class="separator">
                <i class="flaticon-right-arrow"></i>
            </li>
            <li class="nav-item">
                <a href="{{ route('bahan.index') }}">Bahan</a>
            </li>
            <li class="separator">
                <i class="flaticon-right-arrow"></i>
            </li>
            <li class="nav-item">
                <a href="#">{{ $bahan->nama_bahan }}</a>
            </li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title">Detail Bahan</h4>
                    <div>
                        <a href="{{ route('bahan.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <a href="{{ route('bahan.edit', $bahan->id) }}" class="btn btn-primary">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="kode_bahan">Kode Bahan</label>
                                <input type="text" class="form-control" id="kode_bahan" value="{{ $bahan->kode_bahan }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nama_bahan">Nama Bahan</label>
                                <input type="text" class="form-control" id="nama_bahan" value="{{ $bahan->nama_bahan }}" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="spesifikasi">Spesifikasi</label>
                                <input type="text" class="form-control" id="spesifikasi" value="{{ $bahan->spesifikasi }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="satuan">Satuan</label>
                                <input type="text" class="form-control" id="satuan" value="{{ $bahan->satuan }}" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="kategori">Kategori</label>
                                <input type="text" class="form-control" id="kategori" value="{{ $bahan->kategori }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="gudang">Gudang</label>
                                <input type="text" class="form-control" id="gudang" value="{{ $bahan->gudang->nama_gudang ?? '-' }}" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="deskripsi">Deskripsi</label>
                                <textarea class="form-control" id="deskripsi" rows="3" readonly>{{ $bahan->deskripsi }}</textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="gambar">Gambar</label>
                                @if($bahan->gambar)
                                    <div>
                                        <img src="{{ asset('storage/' . $bahan->gambar) }}" 
                                             alt="Gambar Bahan" 
                                             style="max-width: 200px; max-height: 200px; object-fit: cover; border: 1px solid #ddd; border-radius: 4px;">
                                    </div>
                                @else
                                    <p class="text-muted">Tidak ada gambar</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="stok">Stok Tersedia</label>
                                <input type="text" class="form-control" id="stok" value="{{ $bahan->getStokGudang() }}" readonly>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection