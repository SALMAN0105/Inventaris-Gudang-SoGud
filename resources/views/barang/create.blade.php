@extends('layouts.kai')

@section('title', 'Tambah Barang')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Tambah Barang</h4>
                    <a href="{{ route('barang.index') }}" class="btn btn-secondary btn-sm ms-auto">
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

                <form action="{{ route('barang.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="row">
                        <!-- Baris 1: Nama & Kategori -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nama_barang">Nama Barang <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama_barang" name="nama_barang" value="{{ old('nama_barang') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="kategori_select">Kategori Barang</label>
                                <select class="form-control" id="kategori_select" name="kategori_select" onchange="checkKategori(this.value)">
                                    @php 
                                        $kategori = old('kategori', '');
                                        $isLainLain = !in_array($kategori, ['PERALATAN', 'SUKU CADANG', 'BARANG JADI / SETENGAH JADI']) && !empty($kategori);
                                    @endphp
                                    <option value="">-- Pilih Kategori --</option>
                                    <option value="PERALATAN" {{ $kategori == 'PERALATAN' ? 'selected' : '' }}>PERALATAN</option>
                                    <option value="SUKU CADANG" {{ $kategori == 'SUKU CADANG' ? 'selected' : '' }}>SUKU CADANG</option>
                                    <option value="BARANG JADI / SETENGAH JADI" {{ $kategori == 'BARANG JADI / SETENGAH JADI' ? 'selected' : '' }}>BARANG JADI / SETENGAH JADI</option>
                                    <option value="LAIN-LAIN" {{ $isLainLain ? 'selected' : '' }}>LAIN - LAIN</option>
                                </select>
                                <input type="text" class="form-control mt-2" id="kategori_lain" name="kategori_lain" 
                                       placeholder="Tuliskan kategori lain..." 
                                       value="{{ $isLainLain ? $kategori : '' }}" 
                                       style="display: {{ $isLainLain ? 'block' : 'none' }};">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Baris 2: Jumlah & Satuan -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="jumlah">Jumlah</label>
                                <input type="number" class="form-control" id="jumlah" name="jumlah" value="{{ old('jumlah', 1) }}" min="1">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="satuan">Satuan</label>
                                <input type="text" class="form-control" id="satuan" name="satuan" value="{{ old('satuan') }}" placeholder="Contoh: Unit, Kg, Pcs">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Baris 3: Kondisi & Lokasi -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="kondisi">Kondisi</label>
                                <select class="form-control" id="kondisi" name="kondisi">
                                    <option value="baik">Baik</option>
                                    <option value="rusak ringan">Rusak Ringan</option>
                                    <option value="rusak berat">Rusak Berat</option>
                                    <option value="tidak di ketahui">Tidak Diketahui</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="lokasi">Lokasi</label>
                                <input type="text" class="form-control" id="lokasi" name="lokasi" value="{{ old('lokasi') }}">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Baris 4: Penanggung Jawab -->
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="penanggung_jawab">Penanggung Jawab</label>
                                <input type="text" class="form-control" id="penanggung_jawab" name="penanggung_jawab" value="{{ old('penanggung_jawab') }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="spesifikasi">Spesifikasi <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="spesifikasi" name="spesifikasi" rows="3" required>{{ old('spesifikasi') }}</textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="gambar">Gambar</label>
                        <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*">
                        <small class="text-muted">Format: jpeg, png, jpg | Max: 2MB</small>
                    </div>

                    <div class="form-group mt-4">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa fa-save"></i> Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function checkKategori(val) {
        var element = document.getElementById('kategori_lain');
        if(val == 'LAIN-LAIN'){
            element.style.display = 'block';
            element.required = true;
        } else {
            element.style.display = 'none';
            element.required = false;
        }
    }
</script>
@endsection