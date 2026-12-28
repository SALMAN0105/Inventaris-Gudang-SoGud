@extends('layouts.kai')

@section('title', 'Edit Bahan Masuk')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Edit Bahan Masuk</h4>
                    <a href="{{ route('bahan-masuk.index') }}" class="btn btn-secondary btn-sm ms-auto">
                        <i class="fa fa-arrow-left"></i> Kembali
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

                <form action="{{ route('bahan-masuk.update', $bahanMasuk->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="kejuruan_id">Kejuruan <span class="text-danger">*</span></label>
                                <select class="form-control" id="kejuruan_id" name="kejuruan_id" required>
                                    <option value="">-- Pilih Kejuruan --</option>
                                    @foreach($kejuruanList as $kejuruan)
                                        <option value="{{ $kejuruan->id }}" {{ old('kejuruan_id', $bahanMasuk->kejuruan_id) == $kejuruan->id ? 'selected' : '' }}>
                                            {{ $kejuruan->nama_kejuruan }}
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
                                <label for="bahan_id">Bahan <span class="text-danger">*</span></label>
                                <select class="form-control" id="bahan_id" name="bahan_id" required>
                                    <option value="">-- Pilih Bahan --</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="jumlah">Jumlah <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="jumlah" name="jumlah" 
                                       value="{{ old('jumlah', $bahanMasuk->jumlah) }}" min="1" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tanggal_masuk">Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="tanggal_masuk" name="tanggal_masuk" 
                                       value="{{ old('tanggal_masuk', $bahanMasuk->tanggal_masuk) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="supplier">Supplier <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="supplier" name="supplier" 
                                       value="{{ old('supplier', $bahanMasuk->supplier) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="penerima_barang">Penerima Barang <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="penerima_barang" name="penerima_barang" 
                                       value="{{ old('penerima_barang', $bahanMasuk->penerima_barang) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="nip_penerima">NIP Penerima</label>
                                <input type="text" class="form-control" id="nip_penerima" name="nip_penerima" 
                                       placeholder="Contoh: 19910122 202012 2 016 (Opsional)"
                                       value="{{ old('nip_penerima', $bahanMasuk->nip_penerima) }}">
                                <small class="text-muted">Kosongkan jika tidak ada NIP</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="keterangan">Keterangan</label>
                        <select class="form-control" id="keterangan" name="keterangan">
                            <option value="">-- Pilih Keterangan --</option>
                            <option value="ya" {{ old('keterangan', $bahanMasuk->keterangan) == 'ya' ? 'selected' : '' }}>Ya</option>
                            <option value="tidak" {{ old('keterangan', $bahanMasuk->keterangan) == 'tidak' ? 'selected' : '' }}>Tidak</option>
                        </select>
                    </div>
                    


                    <div class="form-group mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Update
                        </button>
                        <a href="{{ route('bahan-masuk.index') }}" class="btn btn-secondary">
                            <i class="fa fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Fungsi bantuan untuk membuat URL absolut
const baseUrl = "{{ url('api/') }}";

// Event listener untuk Kejuruan
document.getElementById('kejuruan_id').addEventListener('change', function() {
    const kejuruanId = this.value;
    const programSelect = document.getElementById('program_pelatihan_id');
    const paketSelect = document.getElementById('paket_id');
    const bahanSelect = document.getElementById('bahan_id');
    
    programSelect.innerHTML = '<option value="">-- Pilih Program Pelatihan --</option>';
    paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
    bahanSelect.innerHTML = '<option value="">-- Pilih Bahan --</option>';
    programSelect.disabled = true;
    paketSelect.disabled = true;
    bahanSelect.disabled = true;
    
    if (kejuruanId) {
        programSelect.disabled = false;
        fetch(`${baseUrl}/program-pelatihan-by-kejuruan/${kejuruanId}`)
            .then(res => res.json())
            .then(data => {
                data.forEach(p => programSelect.add(new Option(p.nama_program, p.id)));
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
        paketSelect.disabled = false;
        fetch(`${baseUrl}/paket-by-program/${programId}`)
            .then(res => res.json())
            .then(data => {
                data.forEach(p => paketSelect.add(new Option(p.nama_paket, p.id)));
            });
    }
});

// Event listener untuk Paket
document.getElementById('paket_id').addEventListener('change', function() {
    const kejuruanId = document.getElementById('kejuruan_id').value;
    const programId = document.getElementById('program_pelatihan_id').value;
    const paketId = this.value;
    const bahanSelect = document.getElementById('bahan_id');
    
    bahanSelect.innerHTML = '<option value="">-- Pilih Bahan --</option>';
    if (paketId && kejuruanId && programId) {
        bahanSelect.disabled = false;
        fetch(`${baseUrl}/bahan-by-filters?kejuruan_id=${kejuruanId}&program_pelatihan_id=${programId}&paket_id=${paketId}`)
            .then(res => res.json())
            .then(data => {
                data.forEach(b => bahanSelect.add(new Option(b.nama_bahan, b.id)));
            });
    }
});

// Load data awal saat halaman Edit dimuat
document.addEventListener('DOMContentLoaded', function() {
    const kejuruanId = "{{ $bahanMasuk->kejuruan_id }}";
    const programId = "{{ $bahanMasuk->paket->program_pelatihan_id ?? '' }}";
    const paketId = "{{ $bahanMasuk->paket_id }}";
    const bahanId = "{{ $bahanMasuk->bahan_id }}";
    
    if (kejuruanId) {
        // Load Program
        fetch(`${baseUrl}/program-pelatihan-by-kejuruan/${kejuruanId}`)
            .then(res => res.json())
            .then(data => {
                const progSelect = document.getElementById('program_pelatihan_id');
                data.forEach(p => {
                    let opt = new Option(p.nama_program, p.id);
                    if (p.id == programId) opt.selected = true;
                    progSelect.add(opt);
                });
                progSelect.disabled = false;
            });
        
        // Load Paket
        if (programId) {
            fetch(`${baseUrl}/paket-by-program/${programId}`)
                .then(res => res.json())
                .then(data => {
                    const pktSelect = document.getElementById('paket_id');
                    data.forEach(p => {
                        let opt = new Option(p.nama_paket, p.id);
                        if (p.id == paketId) opt.selected = true;
                        pktSelect.add(opt);
                    });
                    pktSelect.disabled = false;
                });
        }
        
        // Load Bahan
        if (paketId) {
            fetch(`${baseUrl}/bahan-by-filters?kejuruan_id=${kejuruanId}&program_pelatihan_id=${programId}&paket_id=${paketId}`)
                .then(res => res.json())
                .then(data => {
                    const bhnSelect = document.getElementById('bahan_id');
                    data.forEach(b => {
                        let opt = new Option(b.nama_bahan, b.id);
                        if (b.id == bahanId) opt.selected = true;
                        bhnSelect.add(opt);
                    });
                    bhnSelect.disabled = false;
                });
        }
    }
});
</script>
@endsection