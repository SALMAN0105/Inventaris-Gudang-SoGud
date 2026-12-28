@extends('layouts.kai')

@section('title', 'Edit Perlengkapan')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Edit Perlengkapan Pelatihan</h4>
                    <a href="{{ route('perlengkapan-pelatihan.index') }}" class="btn btn-secondary btn-sm ms-auto">
                        <i class="fas fa-arrow-left"></i> Kembali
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

                <form action="{{ route('perlengkapan-pelatihan.update', $perlengkapan->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="nama_perlengkapan">Nama Perlengkapan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama_perlengkapan" name="nama_perlengkapan" 
                                       value="{{ old('nama_perlengkapan', $perlengkapan->nama_perlengkapan) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="satuan">Satuan <span class="text-danger">*</span></label>
                                <select class="form-control" id="satuan" name="satuan" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    <option value="buah" {{ old('satuan', $perlengkapan->satuan) == 'buah' ? 'selected' : '' }}>Buah</option>
                                    <option value="pcs" {{ old('satuan', $perlengkapan->satuan) == 'pcs' ? 'selected' : '' }}>Pcs</option>
                                    <option value="set" {{ old('satuan', $perlengkapan->satuan) == 'set' ? 'selected' : '' }}>Set</option>
                                    <option value="unit" {{ old('satuan', $perlengkapan->satuan) == 'unit' ? 'selected' : '' }}>Unit</option>
                                    <option value="pack" {{ old('satuan', $perlengkapan->satuan) == 'pack' ? 'selected' : '' }}>Pack</option>
                                    <option value="liter" {{ old('satuan', $perlengkapan->satuan) == 'liter' ? 'selected' : '' }}>Liter</option>
                                    <option value="kg" {{ old('satuan', $perlengkapan->satuan) == 'kg' ? 'selected' : '' }}>Kg</option>
                                    <option value="meter" {{ old('satuan', $perlengkapan->satuan) == 'meter' ? 'selected' : '' }}>Meter</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="deskripsi">Deskripsi</label>
                                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3">{{ old('deskripsi', $perlengkapan->deskripsi) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="gambar">Ubah Gambar (Opsional)</label>
                        <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*">
                        <small class="text-muted">Format: jpeg, png, jpg | Max: 2MB. Kosongkan jika tidak ingin mengubah gambar.</small>
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update
                        </button>
                        <a href="{{ route('perlengkapan-pelatihan.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection