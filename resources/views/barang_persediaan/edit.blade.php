@extends('layouts.kai')

@section('content')
<div class="page-inner">
    <div class="page-header">
       
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Form Edit Barang Persediaan</h4>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ route('barang-persediaan.update', $barangPersediaan->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            <div class="col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label>Nama Barang</label>
                                    <input type="text" class="form-control @error('nama_barang') is-invalid @enderror" name="nama_barang" placeholder="Nama Barang" value="{{ old('nama_barang', $barangPersediaan->nama_barang) }}">
                                    @error('nama_barang')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label>Kode Barang</label>
                                    <input type="text" class="form-control @error('kode_barang') is-invalid @enderror" name="kode_barang" placeholder="Kode Barang" value="{{ old('kode_barang', $barangPersediaan->kode_barang) }}">
                                    @error('kode_barang')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>



                                <div class="form-group">
                                    <label>Kategori *</label>
                                    <select class="form-control @error('kategori') is-invalid @enderror" name="kategori" required>
                                        <option value="">Pilih Kategori</option>
                                        <option value="Alat Tulis Kantor" {{ old('kategori', $barangPersediaan->kategori) == 'Alat Tulis Kantor' ? 'selected' : '' }}>Alat Tulis Kantor</option>
                                        <option value="Komputer Supply" {{ old('kategori', $barangPersediaan->kategori) == 'Komputer Supply' ? 'selected' : '' }}>Komputer Supply</option>
                                        <option value="Alat Kebersihan" {{ old('kategori', $barangPersediaan->kategori) == 'Alat Kebersihan' ? 'selected' : '' }}>Alat Kebersihan</option>
                                        <option value="Bahan Kebersihan" {{ old('kategori', $barangPersediaan->kategori) == 'Bahan Kebersihan' ? 'selected' : '' }}>Bahan Kebersihan</option>
                                        <option value="Pemeliharaan Jaringan Listrik" {{ old('kategori', $barangPersediaan->kategori) == 'Pemeliharaan Jaringan Listrik' ? 'selected' : '' }}>Pemeliharaan Jaringan Listrik</option>
                                        <option value="Pemeliharaan Air" {{ old('kategori', $barangPersediaan->kategori) == 'Pemeliharaan Air' ? 'selected' : '' }}>Pemeliharaan Air</option>
                                        <option value="Perlengkapan Lainnya" {{ old('kategori', $barangPersediaan->kategori) == 'Perlengkapan Lainnya' ? 'selected' : '' }}>Perlengkapan Lainnya</option>
                                    </select>
                                    @error('kategori')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label>Satuan *</label>
                                    <select class="form-control @error('satuan') is-invalid @enderror" name="satuan" required>
                                        <option value="">Pilih Satuan</option>
                                        <option value="Buah" {{ old('satuan', $barangPersediaan->satuan) == 'Buah' ? 'selected' : '' }}>Buah</option>
                                        <option value="Unit" {{ old('satuan', $barangPersediaan->satuan) == 'Unit' ? 'selected' : '' }}>Unit</option>
                                        <option value="Pack" {{ old('satuan', $barangPersediaan->satuan) == 'Pack' ? 'selected' : '' }}>Pack</option>
                                        <option value="Box" {{ old('satuan', $barangPersediaan->satuan) == 'Box' ? 'selected' : '' }}>Box</option>
                                        <option value="Dus" {{ old('satuan', $barangPersediaan->satuan) == 'Dus' ? 'selected' : '' }}>Dus</option>
                                        <option value="Lembar" {{ old('satuan', $barangPersediaan->satuan) == 'Lembar' ? 'selected' : '' }}>Lembar</option>
                                        <option value="Meter" {{ old('satuan', $barangPersediaan->satuan) == 'Meter' ? 'selected' : '' }}>Meter</option>
                                        <option value="Kilogram" {{ old('satuan', $barangPersediaan->satuan) == 'Kilogram' ? 'selected' : '' }}>Kilogram</option>
                                        <option value="Gram" {{ old('satuan', $barangPersediaan->satuan) == 'Gram' ? 'selected' : '' }}>Gram</option>
                                        <option value="Liter" {{ old('satuan', $barangPersediaan->satuan) == 'Liter' ? 'selected' : '' }}>Liter</option>
                                        <option value="Botol" {{ old('satuan') == 'Botol' ? 'selected' : '' }}>Botol</option>
                                        <option value="Mililiter" {{ old('satuan', $barangPersediaan->satuan) == 'Mililiter' ? 'selected' : '' }}>Mililiter</option>
                                        <option value="Pasang" {{ old('satuan', $barangPersediaan->satuan) == 'Pasang' ? 'selected' : '' }}>Pasang</option>
                                    </select>
                                    @error('satuan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label>Jumlah</label>
                                    <input type="number" class="form-control" value="{{ $barangPersediaan->jumlah }}" readonly>
                                </div>

                                <div class="form-group">
                                    <label>Lokasi</label>
                                    <input type="text" class="form-control @error('lokasi') is-invalid @enderror" name="lokasi" placeholder="Lokasi Penyimpanan" value="{{ old('lokasi', $barangPersediaan->lokasi ?? 'Gudang') }}">
                                    @error('lokasi')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Spesifikasi</label>
                            <textarea class="form-control @error('spesifikasi') is-invalid @enderror" name="spesifikasi" rows="3" placeholder="Spesifikasi atau keterangan barang">{{ old('spesifikasi', $barangPersediaan->spesifikasi) }}</textarea>
                            @error('spesifikasi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="card-action d-flex justify-content-end">
                            <a href="{{ route('barang-persediaan.index') }}" class="btn btn-danger">Batal</a>
                            <button class="btn btn-success ml-2" type="submit">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
