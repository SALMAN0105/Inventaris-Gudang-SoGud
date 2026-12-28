@extends('layouts.kai')

@section('title', 'Edit Bahan Keluar')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Edit Bahan Keluar</h4>
                    <a href="{{ route('bahan-keluar.index') }}" class="btn btn-secondary btn-sm ms-auto">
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

                <form action="{{ route('bahan-keluar.update', $bahanKeluar->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="kejuruan_id">Kejuruan <span class="text-danger">*</span></label>
                                <select class="form-control" id="kejuruan_id" name="kejuruan_id" required>
                                    <option value="">-- Pilih Kejuruan --</option>
                                    @foreach($kejuruanList as $kejuruan)
                                        <option value="{{ $kejuruan->id }}" {{ old('kejuruan_id', $bahanKeluar->kejuruan_id) == $kejuruan->id ? 'selected' : '' }}>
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
                                       value="{{ old('jumlah', $bahanKeluar->jumlah) }}" min="0" max="" required>
                                <small class="form-text text-muted" id="stok-info">Silakan pilih bahan terlebih dahulu</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tanggal_keluar">Tanggal Keluar <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="tanggal_keluar" name="tanggal_keluar" 
                                       value="{{ old('tanggal_keluar', $bahanKeluar->tanggal_keluar) }}" required>
                            </div>
                        </div>

                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="instruktur">Instruktur / Penerima Barang <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="instruktur" name="instruktur" 
                                       value="{{ old('instruktur', $bahanKeluar->instruktur) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nip_instruktur">NIP Instruktur / Penerima</label>
                                <input type="text" class="form-control" id="nip_instruktur" name="nip_instruktur" 
                                       placeholder="Contoh: 19910122 202012 2 016" value="{{ old('nip_instruktur', $bahanKeluar->nip_instruktur) }}">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="petugas_gudang">Petugas Gudang <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="petugas_gudang" name="petugas_gudang" 
                                       value="{{ old('petugas_gudang', $bahanKeluar->petugas_gudang ?? 'Yuslan, S.T') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nip_petugas_gudang">NIP Petugas Gudang</label>
                                <input type="text" class="form-control" id="nip_petugas_gudang" name="nip_petugas_gudang" 
                                       value="{{ old('nip_petugas_gudang', $bahanKeluar->nip_petugas_gudang ?? '19950408 202505 1 002') }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="keterangan">Keterangan</label>
                        <textarea class="form-control" id="keterangan" name="keterangan" rows="3">{{ old('keterangan', $bahanKeluar->keterangan) }}</textarea>
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Update
                        </button>
                        <a href="{{ route('bahan-keluar.index') }}" class="btn btn-secondary">
                            <i class="fa fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Gunakan URL absolut agar aman di hosting
const baseUrl = "{{ url('api/') }}";

// Fungsi helper untuk fetch stok
function getAvailableStock(bahanId, paketId) {
    if (!bahanId || !paketId) return Promise.resolve(null);
    return fetch(`${baseUrl}/bahan/${bahanId}/stock?paket_id=${paketId}`)
        .then(response => response.json())
        .then(data => data.stok_tersedia || 0)
        .catch(err => { console.error(err); return null; });
}

document.addEventListener('DOMContentLoaded', function() {
    const kejuruanSelect = document.getElementById('kejuruan_id');
    const programSelect = document.getElementById('program_pelatihan_id');
    const paketSelect = document.getElementById('paket_id');
    const bahanSelect = document.getElementById('bahan_id');
    const jumlahInput = document.getElementById('jumlah');
    const stokInfo = document.getElementById('stok-info');

    // 1. Initial Load (Edit Mode)
    const initKejuruan = "{{ $bahanKeluar->kejuruan_id }}";
    const initProgram = "{{ $bahanKeluar->paket->program_pelatihan_id ?? '' }}";
    const initPaket = "{{ $bahanKeluar->paket_id }}";
    const initBahan = "{{ $bahanKeluar->bahan_id }}";

    if (initKejuruan) {
        // Load Program
        fetch(`${baseUrl}/program-pelatihan-by-kejuruan/${initKejuruan}`)
            .then(res => res.json())
            .then(data => {
                programSelect.innerHTML = '<option value="">-- Pilih Program Pelatihan --</option>';
                data.forEach(p => {
                    let opt = new Option(p.nama_program, p.id);
                    if(p.id == initProgram) opt.selected = true;
                    programSelect.add(opt);
                });
                programSelect.disabled = false;
            });
    }

    if (initProgram) {
        fetch(`${baseUrl}/paket-by-program/${initProgram}`)
            .then(res => res.json())
            .then(data => {
                paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
                data.forEach(p => {
                    let opt = new Option(p.nama_paket, p.id);
                    if(p.id == initPaket) opt.selected = true;
                    paketSelect.add(opt);
                });
                paketSelect.disabled = false;
            });
    }

    if (initPaket) {
        fetch(`${baseUrl}/bahan-by-filters?kejuruan_id=${initKejuruan}&program_pelatihan_id=${initProgram}&paket_id=${initPaket}`)
            .then(res => res.json())
            .then(data => {
                bahanSelect.innerHTML = '<option value="">-- Pilih Bahan --</option>';
                data.forEach(b => {
                    let opt = new Option(b.nama_bahan, b.id);
                    if(b.id == initBahan) opt.selected = true;
                    bahanSelect.add(opt);
                });
                bahanSelect.disabled = false;
            });
    }

    // 2. Event Listeners
    kejuruanSelect.addEventListener('change', function() {
        programSelect.innerHTML = '<option value="">-- Pilih Program Pelatihan --</option>';
        paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
        bahanSelect.innerHTML = '<option value="">-- Pilih Bahan --</option>';
        programSelect.disabled = !this.value;
        if (this.value) {
            fetch(`${baseUrl}/program-pelatihan-by-kejuruan/${this.value}`)
                .then(res => res.json())
                .then(data => data.forEach(p => programSelect.add(new Option(p.nama_program, p.id))));
        }
    });

    programSelect.addEventListener('change', function() {
        paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
        paketSelect.disabled = !this.value;
        if (this.value) {
            fetch(`${baseUrl}/paket-by-program/${this.value}`)
                .then(res => res.json())
                .then(data => data.forEach(p => paketSelect.add(new Option(p.nama_paket, p.id))));
        }
    });

    bahanSelect.addEventListener('change', function() {
        if (this.value && paketSelect.value) {
            getAvailableStock(this.value, paketSelect.value).then(stok => {
                stokInfo.textContent = `Stok tersedia: ${stok}`;
                jumlahInput.max = stok;
            });
        }
    });
});
</script>
@endsection