@extends('layouts.kai')

@section('content')
<div class="page-inner">
    <div class="page-header">
        <h4 class="page-title">Tambah Barang Persediaan</h4>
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
                <a href="#">Tambah</a>
            </li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Form Tambah Barang Persediaan</h4>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ route('barang-persediaan.store') }}" method="POST">
                        @csrf
                        
                        <div class="row">
                            <div class="col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label>Nama Barang</label>
                                    <input type="text" class="form-control @error('nama_barang') is-invalid @enderror" name="nama_barang" placeholder="Nama Barang" value="{{ old('nama_barang') }}">
                                    @error('nama_barang')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label>Kategori *</label>
                                    <select class="form-control @error('kategori') is-invalid @enderror" name="kategori" required>
                                        <option value="">Pilih Kategori</option>
                                        <option value="Alat Tulis Kantor" {{ old('kategori') == 'Alat Tulis Kantor' ? 'selected' : '' }}>Alat Tulis Kantor</option>
                                        <option value="Komputer Supply" {{ old('kategori') == 'Komputer Supply' ? 'selected' : '' }}>Komputer Supply</option>
                                        <option value="Alat Kebersihan" {{ old('kategori') == 'Alat Kebersihan' ? 'selected' : '' }}>Alat Kebersihan</option>
                                        <option value="Bahan Kebersihan" {{ old('kategori') == 'Bahan Kebersihan' ? 'selected' : '' }}>Bahan Kebersihan</option>
                                        <option value="Pemeliharaan Jaringan Listrik" {{ old('kategori') == 'Pemeliharaan Jaringan Listrik' ? 'selected' : '' }}>Pemeliharaan Jaringan Listrik</option>
                                        <option value="Pemeliharaan Air" {{ old('kategori') == 'Pemeliharaan Air' ? 'selected' : '' }}>Pemeliharaan Air</option>
                                        <option value="Perlengkapan Lainnya" {{ old('kategori') == 'Perlengkapan Lainnya' ? 'selected' : '' }}>Perlengkapan Lainnya</option>
                                    </select>
                                    @error('kategori')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label>Satuan</label>
                                    <select class="form-control @error('satuan') is-invalid @enderror" name="satuan">
                                        <option value="">Pilih Satuan</option>
                                        <option value="Buah" {{ old('satuan') == 'Buah' ? 'selected' : '' }}>Buah</option>
                                        <option value="Unit" {{ old('satuan') == 'Unit' ? 'selected' : '' }}>Unit</option>
                                        <option value="Pcs" {{ old('satuan') == 'Pcs' ? 'selected' : '' }}>Pcs</option>
                                        <option value="Pack" {{ old('satuan') == 'Pack' ? 'selected' : '' }}>Pack</option>
                                        <option value="Lusin" {{ old('satuan') == 'Lusin' ? 'selected' : '' }}>Lusin</option>
                                        <option value="Box" {{ old('satuan') == 'Box' ? 'selected' : '' }}>Box</option>
                                        <option value="Dus" {{ old('satuan') == 'Dus' ? 'selected' : '' }}>Dus</option>
                                        <option value="RIM" {{ old('satuan') == 'RIM' ? 'selected' : '' }}>RIM</option>
                                        <option value="Lembar" {{ old('satuan') == 'Lembar' ? 'selected' : '' }}>Lembar</option>
                                        <option value="Meter" {{ old('satuan') == 'Meter' ? 'selected' : '' }}>Meter</option>
                                        <option value="Kilogram" {{ old('satuan') == 'Kilogram' ? 'selected' : '' }}>Kilogram</option>
                                        <option value="Gram" {{ old('satuan') == 'Gram' ? 'selected' : '' }}>Gram</option>
                                        <option value="Liter" {{ old('satuan') == 'Liter' ? 'selected' : '' }}>Liter</option>
                                        <option value="Mililiter" {{ old('satuan') == 'Mililiter' ? 'selected' : '' }}>Mililiter</option>
                                        <option value="Botol" {{ old('satuan') == 'Botol' ? 'selected' : '' }}>Botol</option>
                                        <option value="Pasang" {{ old('satuan') == 'Pasang' ? 'selected' : '' }}>Pasang</option>
                                    </select>
                                    @error('satuan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label>Lokasi</label>
                                    <input type="text" class="form-control @error('lokasi') is-invalid @enderror" name="lokasi" placeholder="Lokasi Penyimpanan" value="{{ old('lokasi', 'Gudang') }}">
                                    @error('lokasi')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Spesifikasi</label>
                            <textarea class="form-control @error('spesifikasi') is-invalid @enderror" name="spesifikasi" rows="3" placeholder="Spesifikasi atau keterangan barang">{{ old('spesifikasi') }}</textarea>
                            @error('spesifikasi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="card-action d-flex justify-content-end">
                            <a href="{{ route('barang-persediaan.index') }}" class="btn btn-danger">Batal</a>
                            <button class="btn btn-success ml-2" type="submit">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
