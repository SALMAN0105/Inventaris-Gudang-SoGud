@extends('layouts.kai')

@section('content')
<div class="page-inner">
    <div class="page-header">
        <h4 class="page-title">Detail Barang Persediaan</h4>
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
                <a href="{{ route('barang-persediaan.index') }}">Barang Persediaan</a>
            </li>
            <li class="separator">
                <i class="flaticon-right-arrow"></i>
            </li>
            <li class="nav-item">
                <a href="#">Detail</a>
            </li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Detail Barang Persediaan</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 col-lg-6">
                            <div class="form-group">
                                <label>Nama Barang</label>
                                <p class="form-control-static">{{ $barangPersediaan->nama_barang }}</p>
                            </div>

                            <div class="form-group">
                                <label>Kode Barang</label>
                                <p class="form-control-static">{{ $barangPersediaan->kode_barang }}</p>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-6">
                            <div class="form-group">
                                <label>Gambar</label>
                                @if($barangPersediaan->gambar)
                                    <div>
                                        <img src="{{ asset('storage/' . $barangPersediaan->gambar) }}" 
                                             alt="Gambar Barang Persediaan" 
                                             style="max-width: 200px; max-height: 200px; object-fit: cover; border: 1px solid #ddd; border-radius: 4px;">
                                    </div>
                                @else
                                    <p class="text-muted">Tidak ada gambar</p>
                                @endif
                            </div>
                            
                            <div class="form-group">
                                <label>Jumlah</label>
                                <p class="form-control-static">{{ $barangPersediaan->jumlah }}</p>
                            </div>

                            <div class="form-group">
                                <label>Harga Satuan</label>
                                <p class="form-control-static">Rp {{ number_format($barangPersediaan->harga_satuan, 0, ',', '.') }}</p>
                            </div>

                            <div class="form-group">
                                <label>Lokasi</label>
                                <p class="form-control-static">{{ $barangPersediaan->lokasi ?? '-' }}</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-action d-flex justify-content-end">
                        <a href="{{ route('barang-persediaan.index') }}" class="btn btn-primary">Kembali</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection