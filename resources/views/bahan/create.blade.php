@extends('layouts.kai')

@section('title', 'Tambah Bahan')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Tambah Bahan</h4>
                    <a href="{{ route('bahan.index') }}" class="btn btn-secondary btn-sm ms-auto">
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

                <form action="{{ route('bahan.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="kejuruan_id">Kejuruan <span class="text-danger">*</span></label>
                                <select class="form-control" id="kejuruan_id" name="kejuruan_id" required>
                                    <option value="">-- Pilih Kejuruan --</option>
                                    @foreach($kejuruanList as $kejuruan)
                                        <option value="{{ $kejuruan->id }}" {{ old('kejuruan_id') == $kejuruan->id ? 'selected' : '' }}>
                                            {{ $kejuruan->kode_kejuruan }} - {{ $kejuruan->nama_kejuruan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="program_pelatihan_id">Program Pelatihan <span class="text-danger">*</span></label>
                                <select class="form-control" id="program_pelatihan_id" name="program_pelatihan_id" disabled required>
                                    <option value="">-- Pilih Program Pelatihan --</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="paket_id">Paket <span class="text-danger">*</span></label>
                                <select class="form-control" id="paket_id" name="paket_id" disabled required>
                                    <option value="">-- Pilih Paket --</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nama_bahan">Nama Bahan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama_bahan" name="nama_bahan" 
                                       value="{{ old('nama_bahan') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="spesifikasi">Spesifikasi <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="spesifikasi" name="spesifikasi" 
                                       value="{{ old('spesifikasi') }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="satuan">Satuan <span class="text-danger">*</span></label>
                                <select class="form-control" id="satuan" name="satuan" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    
                                    <!-- Daftar Satuan Baru -->
                                    <option value="PCS" {{ old('satuan') == 'PCS' ? 'selected' : '' }}>PCS</option>
                                    <option value="Meter" {{ old('satuan') == 'Meter' ? 'selected' : '' }}>Meter</option>
                                    <option value="Unit" {{ old('satuan') == 'Unit' ? 'selected' : '' }}>Unit</option>
                                    <option value="Pack" {{ old('satuan') == 'Pack' ? 'selected' : '' }}>Pack</option>
                                    <option value="Box" {{ old('satuan') == 'Box' ? 'selected' : '' }}>Box</option>
                                    <option value="Lusin" {{ old('satuan') == 'Lusin' ? 'selected' : '' }}>Lusin</option>
                                    <option value="Gram" {{ old('satuan') == 'Gram' ? 'selected' : '' }}>Gram</option>
                                    <option value="Gross" {{ old('satuan') == 'Gross' ? 'selected' : '' }}>Gross</option>
                                    <option value="Kodi" {{ old('satuan') == 'Kodi' ? 'selected' : '' }}>Kodi</option>
                                    <option value="Rim" {{ old('satuan') == 'Rim' ? 'selected' : '' }}>Rim</option>
                                    <option value="Slop" {{ old('satuan') == 'Slop' ? 'selected' : '' }}>Slop</option>
                                    <option value="Dozen" {{ old('satuan') == 'Dozen' ? 'selected' : '' }}>Dozen</option>
                                    <option value="Set" {{ old('satuan') == 'Set' ? 'selected' : '' }}>Set</option>
                                    <option value="Pasang" {{ old('satuan') == 'Pasang' ? 'selected' : '' }}>Pasang</option>
                                    <option value="Bungkus" {{ old('satuan') == 'Bungkus' ? 'selected' : '' }}>Bungkus</option>
                                    <option value="Botol" {{ old('satuan') == 'Botol' ? 'selected' : '' }}>Botol</option>
                                    <option value="Strip" {{ old('satuan') == 'Strip' ? 'selected' : '' }}>Strip</option>
                                    <option value="Kaleng" {{ old('satuan') == 'Kaleng' ? 'selected' : '' }}>Kaleng</option>
                                    <option value="Jargen" {{ old('satuan') == 'Jargen' ? 'selected' : '' }}>Jargen</option>
                                    <option value="Tube" {{ old('satuan') == 'Tube' ? 'selected' : '' }}>Tube</option>
                                    <option value="Buah" {{ old('satuan') == 'Buah' ? 'selected' : '' }}>Buah</option>
                                    <option value="Ember" {{ old('satuan') == 'Ember' ? 'selected' : '' }}>Ember</option>
                                    <option value="Galon" {{ old('satuan') == 'Galon' ? 'selected' : '' }}>Galon</option>
                                    <option value="Roll" {{ old('satuan') == 'Roll' ? 'selected' : '' }}>Roll</option>
                                    <option value="lembar" {{ old('satuan') == 'lembar' ? 'selected' : '' }}>lembar</option>
                                    <option value="Biji" {{ old('satuan') == 'Biji' ? 'selected' : '' }}>Biji</option>
                                    <option value="Batang" {{ old('satuan') == 'Batang' ? 'selected' : '' }}>Batang</option>
                                    <option value="Meter" {{ old('satuan') == 'Meter' ? 'selected' : '' }}>Meter</option>
                                    <option value="Tabung" {{ old('satuan') == 'Tabung' ? 'selected' : '' }}>Tabung</option>
                                    <option value="Papan" {{ old('satuan') == 'Papan' ? 'selected' : '' }}>Papan</option>
                                    <option value="Akun" {{ old('satuan') == 'Akun' ? 'selected' : '' }}>Akun</option>
                                    <!-- Satuan lama yang umum (Kg & Liter) tetap dipertahankan jika diperlukan -->
                                    <option value="Kg" {{ old('satuan') == 'Kg' ? 'selected' : '' }}>Kg</option>
                                    <option value="Liter" {{ old('satuan') == 'Liter' ? 'selected' : '' }}>Liter</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3">{{ old('deskripsi') }}</textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="gambar">Gambar</label>
                        <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*">
                        <small class="text-muted">Format: jpeg, png, jpg | Max: 2MB</small>
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan
                        </button>
                        <a href="{{ route('bahan.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Event listener untuk Kejuruan
document.getElementById('kejuruan_id').addEventListener('change', function() {
    const kejuruanId = this.value;
    const programSelect = document.getElementById('program_pelatihan_id');
    const paketSelect = document.getElementById('paket_id');
    
    // Reset dropdown
    programSelect.innerHTML = '<option value="">-- Pilih Program Pelatihan --</option>';
    paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
    programSelect.disabled = true;
    paketSelect.disabled = true;
    
    if (kejuruanId) {
        // Menggunakan url() agar tidak error di hosting cPanel
        fetch("{{ url('api/program-pelatihan-by-kejuruan') }}/" + kejuruanId)
            .then(response => {
                if (!response.ok) throw new Error('Gagal memuat');
                return response.json();
            })
            .then(data => {
                programSelect.disabled = false;
                data.forEach(program => {
                    const option = document.createElement('option');
                    option.value = program.id;
                    option.textContent = program.nama_program;
                    programSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Error:', error);
                programSelect.innerHTML = '<option value="">Gagal memuat data</option>';
            });
    }
});

// Event listener untuk Program Pelatihan
document.getElementById('program_pelatihan_id').addEventListener('change', function() {
    const programId = this.value;
    const paketSelect = document.getElementById('paket_id');
    
    paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
    paketSelect.disabled = true;
    
    if (programId) {
        fetch("{{ url('api/paket-by-program') }}/" + programId)
            .then(response => {
                if (!response.ok) throw new Error('Gagal memuat');
                return response.json();
            })
            .then(data => {
                paketSelect.disabled = false;
                data.forEach(paket => {
                    const option = document.createElement('option');
                    option.value = paket.id;
                    option.textContent = paket.nama_paket;
                    paketSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Error:', error);
                paketSelect.innerHTML = '<option value="">Gagal memuat data</option>';
            });
    }
});
</script>
@endsection