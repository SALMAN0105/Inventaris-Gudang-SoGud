@extends('layouts.kai')

@section('title', 'Tambah Bahan Keluar')

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
           
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Tambah Bahan Keluar</h4>
                    <a href="{{ route('bahan-keluar.index') }}" class="btn btn-secondary btn-sm ms-auto">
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

                @if(session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                @endif

                <form action="{{ route('bahan-keluar.store') }}" method="POST" id="bahanKeluarForm">
                    @csrf
                    
                    <!-- Progress Indicator -->
                    <div class="progress-steps mb-4">
                        <div class="step active">
                            <div class="step-number">1</div>
                            <div class="step-label">Pilih Program</div>
                        </div>
                        <div class="step">
                            <div class="step-number">2</div>
                            <div class="step-label">Pilih Bahan</div>
                        </div>
                        <div class="step">
                            <div class="step-number">3</div>
                            <div class="step-label">Detail Transaksi</div>
                        </div>
                    </div>
                    
                    <!-- Step 1: Selection Filters -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="kejuruan_id">Kejuruan <span class="text-danger">*</span></label>
                                <select class="form-select" id="kejuruan_id" name="kejuruan_id" required>
                                    <option value="">-- Pilih Kejuruan --</option>
                                    @foreach($kejuruanList as $kejuruan)
                                        <option value="{{ $kejuruan->id }}">{{ $kejuruan->nama_kejuruan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="program_pelatihan_id">Program Pelatihan <span class="text-danger">*</span></label>
                                <select class="form-select" id="program_pelatihan_id" name="program_pelatihan_id" disabled required>
                                    <option value="">-- Pilih Program Pelatihan --</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="paket_id">Paket <span class="text-danger">*</span></label>
                                <select class="form-select" id="paket_id" name="paket_id" disabled required>
                                    <option value="">-- Pilih Paket --</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Material Selection Section -->
                    <div id="materials-section" class="mb-4" style="display: none;">
                        <h5 class="mb-3">Daftar Bahan <i class="fas fa-box-open"></i></h5>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 5%;">Pilih</th>
                                         <th>Nama Bahan</th>
                                        <th>Spesifikasi</th>
                                        <th>Satuan</th>
                                        <th style="width: 10%;">Stok Tersedia</th>
                                        <th style="width: 15%;">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody id="materials-list">
                                    <!-- Materials will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Step 3: Date, Instructor, Signatures, and Other Information (Initially hidden) -->
                    <div id="date-section" class="row mt-4" style="display: none;">
                        <!-- Kolom Kiri: Informasi Transaksi -->
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="tanggal_keluar">Tanggal Keluar <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="tanggal_keluar" name="tanggal_keluar" 
                                       value="{{ old('tanggal_keluar', date('Y-m-d')) }}" required>
                            </div>

                            <div class="form-group mb-3">
                                <label for="keterangan">Keterangan</label>
                                <textarea class="form-control" id="keterangan" name="keterangan" rows="3" placeholder="Masukkan keterangan tambahan...">{{ old('keterangan') }}</textarea>
                            </div>

                            <div class="form-group mb-3">
                                <label for="gambar">Gambar</label>
                                <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*">
                                <small class="text-muted d-block">Format: jpeg, png, jpg | Max: 2MB</small>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Data Penandatangan (Template TTD) -->
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="instruktur">Instruktur / Penerima Barang <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="instruktur" name="instruktur" 
                                       placeholder="Nama Penerima / Instruktur" value="{{ old('instruktur') }}" required>
                            </div>

                            <div class="form-group mb-3">
                                <label for="nip_instruktur">NIP Instruktur / Penerima</label>
                                <input type="text" class="form-control" id="nip_instruktur" name="nip_instruktur" 
                                       placeholder="Contoh: 19910122 202012 2 016" value="{{ old('nip_instruktur') }}">
                            </div>

                            <div class="form-group mb-3">
                                <label for="petugas_gudang">Petugas Gudang <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="petugas_gudang" name="petugas_gudang" 
                                       placeholder="Nama Petugas Gudang" value="{{ old('petugas_gudang', 'Yuslan, S.T') }}" required>
                            </div>

                            <div class="form-group mb-3">
                                <label for="nip_petugas_gudang">NIP Petugas Gudang</label>
                                <input type="text" class="form-control" id="nip_petugas_gudang" name="nip_petugas_gudang" 
                                       placeholder="Contoh: 19950408 202505 1 002" value="{{ old('nip_petugas_gudang', '19950408 202505 1 002') }}">
                            </div>

                            <div class="p-3 border rounded bg-light mb-3">
                                <div class="text-muted small fw-bold mb-1"><i class="fa fa-info-circle"></i> Mengetahui (Konstan / Default):</div>
                                <div class="fw-semibold text-dark">Anshari, S.Sos., M.Ak</div>
                                <div class="text-muted small">NIP. 19770731 200312 1 007</div>
                                <input type="hidden" name="mengetahui" value="Anshari, S.Sos., M.Ak">
                                <input type="hidden" name="nip_mengetahui" value="19770731 200312 1 007">
                            </div>
                        </div>
                    </div>

                    <div id="other-section" style="display: none;"></div>

                    <!-- Submit Button (Initially hidden) -->
                    <div class="form-group mt-4" id="submit-section" style="display: none;">
                        <hr>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fa fa-save"></i> Simpan
                            </button>
                            <a href="{{ route('bahan-keluar.index') }}" class="btn btn-secondary btn-lg">
                                <i class="fa fa-times"></i> Batal
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.progress-steps {
    display: flex;
    justify-content: space-between;
    position: relative;
    margin: 20px 0 40px;
}

.progress-steps::before {
    content: '';
    position: absolute;
    top: 20px;
    left: 0;
    right: 0;
    height: 3px;
    background-color: #e0e0e0;
    z-index: 1;
}

.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    z-index: 2;
    width: 100%;
}

.step:not(:last-child) {
    margin-right: 10px;
}

.step.active .step-number {
    background-color: #4361ee;
    color: white;
}

.step.completed .step-number {
    background-color: #28a745;
    color: white;
}

.step-number {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #e0e0e0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin-bottom: 8px;
    border: 2px solid white;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.step-label {
    text-align: center;
    font-size: 14px;
    color: #666;
    font-weight: 500;
}

.step.active .step-label {
    color: #4361ee;
    font-weight: 600;
}

.step.completed .step-label {
    color: #28a745;
    font-weight: 600;
}

.table th, .table td {
    vertical-align: middle;
}

.form-check-input:checked {
    background-color: #4361ee;
    border-color: #4361ee;
}
</style>

<script>
// Base URL untuk API agar aman di hosting
const baseUrl = "{{ url('api/') }}";

// Event listener untuk Kejuruan
document.getElementById('kejuruan_id').addEventListener('change', function() {
    const kejuruanId = this.value;
    const programSelect = document.getElementById('program_pelatihan_id');
    const paketSelect = document.getElementById('paket_id');
    
    programSelect.innerHTML = '<option value="">-- Pilih Program Pelatihan --</option>';
    paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
    programSelect.disabled = true;
    paketSelect.disabled = true;
    document.getElementById('materials-section').style.display = 'none';
    
    if (kejuruanId) {
        programSelect.disabled = false;
        fetch(`${baseUrl}/program-pelatihan-by-kejuruan/${kejuruanId}`)
            .then(response => response.json())
            .then(data => {
                programSelect.innerHTML = '<option value="">-- Pilih Program Pelatihan --</option>';
                data.forEach(p => programSelect.add(new Option(p.nama_program, p.id)));
            })
            .catch(err => {
                console.error(err);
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
    document.getElementById('materials-section').style.display = 'none';
    
    if (programId) {
        paketSelect.disabled = false;
        fetch(`${baseUrl}/paket-by-program/${programId}`)
            .then(response => response.json())
            .then(data => {
                paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
                data.forEach(p => paketSelect.add(new Option(p.nama_paket, p.id)));
            })
            .catch(err => {
                console.error(err);
                paketSelect.innerHTML = '<option value="">Gagal memuat data</option>';
            });
    }
});

// Event listener untuk Paket (Load Bahan)
document.getElementById('paket_id').addEventListener('change', function() {
    const kejuruanId = document.getElementById('kejuruan_id').value;
    const programId = document.getElementById('program_pelatihan_id').value;
    const paketId = this.value;
    const materialsList = document.getElementById('materials-list');
    
    materialsList.innerHTML = '';
    document.getElementById('materials-section').style.display = 'none';
    
    if (paketId && kejuruanId && programId) {
        document.getElementById('materials-section').style.display = 'block';
        fetch(`${baseUrl}/bahan-by-filters?kejuruan_id=${kejuruanId}&program_pelatihan_id=${programId}&paket_id=${paketId}`)
            .then(response => response.json())
            .then(data => {
                if (data.length > 0) {
                    data.forEach(bahan => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td><input type="checkbox" class="form-check-input material-checkbox" value="${bahan.id}" onchange="toggleMaterialInput(${bahan.id})"></td>
                            <td>${bahan.nama_bahan}</td>
                            <td>${bahan.spesifikasi ? bahan.spesifikasi : '-'}</td>
                            <td>${bahan.satuan}</td>
                            <td><span class="badge bg-info">${bahan.stok_tersedia}</span></td>
                            <td>
                                <input type="number" class="form-control material-quantity" id="qty_${bahan.id}" name="materials[${bahan.id}][jumlah]" min="1" max="${bahan.stok_tersedia}" value="0" disabled style="width: 100px;">
                                <input type="hidden" name="materials[${bahan.id}][bahan_id]" value="${bahan.id}">
                            </td>
                        `;
                        materialsList.appendChild(row);
                    });
                } else {
                    materialsList.innerHTML = '<tr><td colspan="6" class="text-center">Tidak ada bahan ditemukan</td></tr>';
                }
            })
            .catch(err => materialsList.innerHTML = '<tr><td colspan="6" class="text-center">Gagal memuat bahan</td></tr>');
    }
});

// Function to enable/disable quantity input based on checkbox
function toggleMaterialInput(bahanId) {
    const checkbox = document.querySelector(`input[value="${bahanId}"]`);
    const qtyInput = document.getElementById(`qty_${bahanId}`);
    
    if (checkbox.checked) {
        qtyInput.disabled = false;
        qtyInput.focus();
        // Set max attribute based on available stock
        const row = checkbox.closest('tr');
        const stokSpan = row.querySelector('td:nth-child(5) span');
        const maxStock = parseInt(stokSpan.textContent);
        qtyInput.max = maxStock;
        
        // Add event listener to validate quantity
        qtyInput.addEventListener('input', function() {
            const enteredQty = parseInt(this.value) || 0;
            if (enteredQty > maxStock) {
                this.value = maxStock;
                alert(`Jumlah tidak boleh lebih dari stok tersedia (${maxStock})`);
            }
        });
    } else {
        qtyInput.disabled = true;
        qtyInput.value = '0';
    }
    
    // Check if any materials are selected to show instructor section
    checkMaterialsSelection();
}

// Function to check if any materials are selected
function checkMaterialsSelection() {
    const checkboxes = document.querySelectorAll('.material-checkbox:checked');
    const dateSection = document.getElementById('date-section');
    const otherSection = document.getElementById('other-section');
    const submitSection = document.getElementById('submit-section');
    
    if (checkboxes.length > 0) {
        dateSection.style.display = 'flex';
        otherSection.style.display = 'flex';
        submitSection.style.display = 'block';
        
        // Update progress indicator
        document.querySelectorAll('.step')[1].classList.add('completed');
        document.querySelectorAll('.step')[2].classList.add('active');
    } else {
        dateSection.style.display = 'none';
        otherSection.style.display = 'none';
        submitSection.style.display = 'none';
        
        // Reset progress indicator
        document.querySelectorAll('.step')[1].classList.remove('active', 'completed');
        document.querySelectorAll('.step')[2].classList.remove('active', 'completed');
    }
}

// Clean up form before submission - remove unchecked materials
document.getElementById('bahanKeluarForm').addEventListener('submit', function(e) {
    // Find all rows in the materials table
    const rows = document.querySelectorAll('#materials-list tr');
    
    rows.forEach(row => {
        const checkbox = row.querySelector('.material-checkbox');
        if (checkbox && !checkbox.checked) {
            // Remove the inputs in this row if the checkbox is not checked
            const qtyInputs = row.querySelectorAll('input[name*="[jumlah]"]');
            const bahanIdInputs = row.querySelectorAll('input[name*="[bahan_id]"]');
            
            qtyInputs.forEach(input => input.remove());
            bahanIdInputs.forEach(input => input.remove());
        }
    });
});
</script>
@endsection
