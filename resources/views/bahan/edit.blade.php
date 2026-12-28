@extends('layouts.kai')

@section('title', 'Edit Bahan')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Edit Bahan</h4>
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

                <form action="{{ route('bahan.update', $bahan->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="kejuruan_id">Kejuruan <span class="text-danger">*</span></label>
                                <select class="form-control" id="kejuruan_id" name="kejuruan_id" required>
                                    <option value="">-- Pilih Kejuruan --</option>
                                    @foreach($kejuruanList as $kejuruan)
                                        <option value="{{ $kejuruan->id }}" {{ old('kejuruan_id', $bahan->kejuruan_id) == $kejuruan->id ? 'selected' : '' }}>
                                            {{ $kejuruan->kode_kejuruan }} - {{ $kejuruan->nama_kejuruan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="program_pelatihan_id">Program Pelatihan <span class="text-danger">*</span></label>
                                <select class="form-control" id="program_pelatihan_id" name="program_pelatihan_id" required>
                                    <option value="">-- Pilih Program Pelatihan --</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="paket_id">Paket <span class="text-danger">*</span></label>
                                <select class="form-control" id="paket_id" name="paket_id" required>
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
                                       value="{{ old('nama_bahan', $bahan->nama_bahan) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="spesifikasi">Spesifikasi <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="spesifikasi" name="spesifikasi" 
                                       value="{{ old('spesifikasi', $bahan->spesifikasi) }}" required>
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
                                    <option value="Tube" {{ old('satuan') == 'Tube' ? 'selected' : '' }}>Tube</option>
                                    <option value="Jargen" {{ old('satuan') == 'Jargen' ? 'selected' : '' }}>Jargen</option>
                                    <option value="Tube" {{ old('satuan') == 'Tube' ? 'selected' : '' }}>Tube</option>
                                    <option value="Buah" {{ old('satuan') == 'Buah' ? 'selected' : '' }}>Buah</option>
                                    <option value="Galon" {{ old('satuan') == 'Galon' ? 'selected' : '' }}>Galon</option>
                                    <option value="Roll" {{ old('satuan') == 'Roll' ? 'selected' : '' }}>Roll</option>
                                    <option value="lembar" {{ old('satuan') == 'lembar' ? 'selected' : '' }}>lembar</option>
                                    <option value="Biji" {{ old('satuan') == 'Biji' ? 'selected' : '' }}>Biji</option>
                                    <option value="Batang" {{ old('satuan') == 'Batang' ? 'selected' : '' }}>Batang</option>
                                    <option value="Meter" {{ old('satuan') == 'Meter' ? 'selected' : '' }}>Meter</option>
                                    <option value="Tabung" {{ old('satuan') == 'Tabung' ? 'selected' : '' }}>Tabung</option>
                                    <option value="Papan" {{ old('satuan') == 'Papan' ? 'selected' : '' }}>Papan</option>
                                    <option value="Kg" {{ old('satuan') == 'Kg' ? 'selected' : '' }}>Kg</option>
                                    <option value="Liter" {{ old('satuan') == 'Liter' ? 'selected' : '' }}>Liter</option>
                                    <option value="Akun" {{ old('satuan') == 'Akun' ? 'selected' : '' }}>Akun</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3">{{ old('deskripsi', $bahan->deskripsi) }}</textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="gambar">Gambar</label>
                        <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*">
                        <small class="text-muted">Format: jpeg, png, jpg | Max: 2MB</small>
                        @if($bahan->gambar)
                            <div class="mt-2">
                                <label>Current Image:</label><br>
                                <img src="{{ asset('storage/' . $bahan->gambar) }}" 
                                     alt="Current Bahan Image" 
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
                            <i class="fas fa-save"></i> Update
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
document.addEventListener('DOMContentLoaded', function() {
    const kejuruanSelect = document.getElementById('kejuruan_id');
    const programSelect = document.getElementById('program_pelatihan_id');
    const paketSelect = document.getElementById('paket_id');
    
    // Gunakan base URL Laravel agar fetch tidak salah alamat (404)
    const baseUrl = "{{ url('') }}"; 

    // 1. Fungsi Helper untuk Fetch Data yang lebih rapi
    function fetchDropdownData(url, targetSelect, defaultText, selectedId = null) {
        // Tampilkan status loading
        targetSelect.disabled = true;
        targetSelect.innerHTML = '<option value="">Sedang memuat data...</option>';

        fetch(baseUrl + url)
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                // Reset dropdown
                targetSelect.innerHTML = `<option value="">-- ${defaultText} --</option>`;
                
                // Looping data dan masukkan ke select
                data.forEach(item => {
                    // Karena response API beda nama field (nama_program vs nama_paket)
                    const textContent = item.nama_program || item.nama_paket;
                    let opt = new Option(textContent, item.id);
                    
                    // Jika id sama dengan data yang tersimpan di DB, jadikan selected
                    if (item.id == selectedId) {
                        opt.selected = true;
                    }
                    targetSelect.add(opt);
                });
                
                targetSelect.disabled = false;
            })
            .catch(error => {
                console.error('Error fetching data:', error);
                targetSelect.innerHTML = `<option value="">-- Gagal memuat data --</option>`;
            });
    }

    // 2. Logic saat load pertama kali (Mengambil data eksisting untuk Edit)
    const initialKejuruan = "{{ old('kejuruan_id', $bahan->kejuruan_id) }}";
    const initialProgram = "{{ old('program_pelatihan_id', $bahan->program_pelatihan_id) }}";
    const initialPaket = "{{ old('paket_id', $bahan->paket_id) }}";

    if (initialKejuruan) {
        fetchDropdownData(`/api/program-pelatihan-by-kejuruan/${initialKejuruan}`, programSelect, 'Pilih Program Pelatihan', initialProgram);
    }

    if (initialProgram) {
        fetchDropdownData(`/api/paket-by-program/${initialProgram}`, paketSelect, 'Pilih Paket', initialPaket);
    }

    // 3. Event Listener ketika user mengubah dropdown Kejuruan
    kejuruanSelect.addEventListener('change', function() {
        programSelect.innerHTML = '<option value="">-- Pilih Program Pelatihan --</option>';
        paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
        programSelect.disabled = true;
        paketSelect.disabled = true;

        if (this.value) {
            fetchDropdownData(`/api/program-pelatihan-by-kejuruan/${this.value}`, programSelect, 'Pilih Program Pelatihan');
        }
    });

    // 4. Event Listener ketika user mengubah dropdown Program Pelatihan
    programSelect.addEventListener('change', function() {
        paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
        paketSelect.disabled = true;

        if (this.value) {
            fetchDropdownData(`/api/paket-by-program/${this.value}`, paketSelect, 'Pilih Paket');
        }
    });
});
</script>
@endsection