@extends('layouts.kai')

@section('content')
<div class="page-inner">
    <div class="page-header">
        <h4 class="page-title">Detail Perlengkapan Pelatihan</h4>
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
                <a href="{{ route('perlengkapan-pelatihan.index') }}">Perlengkapan Pelatihan</a>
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
                        <h4 class="card-title">Detail Perlengkapan Pelatihan</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 col-lg-6">
                            <div class="form-group">
                                <label>Nama Perlengkapan</label>
                                <p class="form-control-static">{{ $perlengkapan->nama_perlengkapan }}</p>
                            </div>

                            <div class="form-group">
                                <label>Satuan</label>
                                <p class="form-control-static">{{ $perlengkapan->satuan }}</p>
                            </div>

                            <div class="form-group">
                                <label>Jumlah</label>
                                <p class="form-control-static">{{ $perlengkapan->jumlah }}</p>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-6">
                            <div class="form-group">
                                <label>Gambar</label>
                                @if($perlengkapan->gambar)
                                    <div>
                                        <img src="{{ asset('storage/' . $perlengkapan->gambar) }}" 
                                             alt="Gambar Perlengkapan" 
                                             style="max-width: 200px; max-height: 200px; object-fit: cover; border: 1px solid #ddd; border-radius: 4px;">
                                    </div>
                                @else
                                    <p class="text-muted">Tidak ada gambar</p>
                                @endif
                            </div>
                            
                            <div class="form-group">
                                <label>Deskripsi</label>
                                <p class="form-control-static">{{ $perlengkapan->deskripsi ?? '-' }}</p>
                            </div>
                        </div>
                    
                    <div class="card-action d-flex justify-content-end">
                        <a href="{{ route('perlengkapan-pelatihan.index') }}" class="btn btn-primary">Kembali</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection