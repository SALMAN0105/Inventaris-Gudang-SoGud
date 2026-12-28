@extends('layouts.kai')

@section('title', 'Permintaan Bahan Baru')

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
                    <h4 class="card-title">Form Permintaan Bahan Baru</h4>
                    <a href="{{ route('permintaan-bahan.index') }}" class="btn btn-secondary btn-sm ms-auto">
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

                <form action="{{ route('permintaan-bahan.store') }}" method="POST" id="permintaanForm" enctype="multipart/form-data">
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
                            <div class="step-label">Detail Permintaan</div>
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

                    <!-- Step 3: Request Details (Initially hidden) -->
                    <div class="row" id="request-section" style="display: none;">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tanggal_keluar">Tanggal Permintaan <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="tanggal_keluar" name="tanggal_keluar" value="{{ old('tanggal_keluar', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="row" id="request-section-extra" style="display: none;">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="instruktur">Instruktur <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="instruktur" name="instruktur" placeholder="Masukkan nama instruktur" value="{{ old('instruktur', auth()->user()->name ?? '') }}" required>
                            </div>
                        </div>

                    
                    <!-- Submit Button (Initially hidden) -->
                    <div class="form-group mt-4" id="submit-section" style="display: none;">
                        <hr>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fa fa-paper-plane"></i> Ajukan Permintaan
                            </button>
                            <a href="{{ route('permintaan-bahan.index') }}" class="btn btn-secondary btn-lg">
                                <i class="fa fa-times"></i> Batal
                            </a>
                        </div>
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
    const materialsSection = document.getElementById('materials-section');
    const requestSection = document.getElementById('request-section');
    const submitSection = document.getElementById('submit-section');
    
    // Load program pelatihan based on kejuruan selection
    kejuruanSelect.addEventListener('change', function() {
        const kejuruanId = this.value;
        
        // Reset dependent selects
        programSelect.innerHTML = '<option value="">-- Pilih Program Pelatihan --</option>';
        paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
        programSelect.disabled = true;
        paketSelect.disabled = true;
        
        // Hide subsequent sections
        materialsSection.style.display = 'none';
        requestSection.style.display = 'none';
        submitSection.style.display = 'none';
        
        // Reset progress indicators
        document.querySelector('.progress-steps .step:nth-child(1)').classList.add('active');
        document.querySelector('.progress-steps .step:nth-child(1)').classList.remove('completed');
        document.querySelector('.progress-steps .step:nth-child(2)').classList.remove('active', 'completed');
        document.querySelector('.progress-steps .step:nth-child(3)').classList.remove('active', 'completed');
        
        if(kejuruanId) {
            // Fetch program pelatihan berdasarkan kejuruan
            fetch("{{ url('api/program-pelatihan-by-kejuruan') }}/" + kejuruanId)
                .then(response => response.json())
                .then(data => {
                    if(data && Array.isArray(data)) {
                        data.forEach(program => {
                            const option = document.createElement('option');
                            option.value = program.id;
                            option.textContent = program.nama_program;
                            programSelect.appendChild(option);
                        });
                        programSelect.disabled = false;
                    } else {
                        console.error('Invalid data format received for programs');
                    }
                })
                .catch(error => {
                    console.error('Error fetching programs:', error);
                    programSelect.innerHTML = '<option value="">-- Gagal memuat data --</option>';
                });
        }
    });
    
    // Load paket based on program pelatihan selection
    programSelect.addEventListener('change', function() {
        const programId = this.value;
        
        // Reset paket select
        paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
        paketSelect.disabled = true;
        
        // Hide subsequent sections
        materialsSection.style.display = 'none';
        requestSection.style.display = 'none';
        submitSection.style.display = 'none';
        
        // Reset progress indicators
        document.querySelector('.progress-steps .step:nth-child(2)').classList.add('active');
        document.querySelector('.progress-steps .step:nth-child(2)').classList.remove('completed');
        document.querySelector('.progress-steps .step:nth-child(3)').classList.remove('active', 'completed');
        
        if(programId) {
            // Fetch paket berdasarkan program pelatihan
            fetch("{{ url('api/paket-by-program') }}/" + programId)
                .then(response => response.json())
                .then(data => {
                    if(data && Array.isArray(data)) {
                        data.forEach(paket => {
                            const option = document.createElement('option');
                            option.value = paket.id;
                            option.textContent = paket.nama_paket;
                            paketSelect.appendChild(option);
                        });
                        paketSelect.disabled = false;
                    } else {
                        console.error('Invalid data format received for packages');
                    }
                })
                .catch(error => {
                    console.error('Error fetching paket:', error);
                    paketSelect.innerHTML = '<option value="">-- Gagal memuat data --</option>';
                });
        }
    });
    
    // Load materials when paket is selected
    paketSelect.addEventListener('change', function() {
        const paketId = this.value;
        const kejuruanId = kejuruanSelect.value;
        const programId = programSelect.value;
        
        if(paketId && kejuruanId && programId) {
            // Fetch bahan berdasarkan filters
            var urlBahan = "{{ url('api/bahan-by-filters') }}?kejuruan_id=" + kejuruanId + "&program_pelatihan_id=" + programId + "&paket_id=" + paketId;fetch(urlBahan)
                .then(response => response.json())
                .then(data => {
                    const materialsList = document.getElementById('materials-list');
                    materialsList.innerHTML = '';
                    
                    if(data && Array.isArray(data) && data.length > 0) {
                        data.forEach((bahan, index) => {
                            const row = document.createElement('tr');
                            
                            // Calculate available stock
                            // The API should return stok_tersedia if implemented in the controller
                            const stokTersedia = bahan.stok_tersedia !== undefined ? bahan.stok_tersedia : 0;
                            
                            row.innerHTML = `
                                <td>
                                    <input type="checkbox" class="form-check-input material-checkbox" value="${bahan.id}" 
                                           onchange="toggleMaterialInput(${bahan.id})">
                                </td>
                                <td>${bahan.nama_bahan}</td>
                                <td>${bahan.spesifikasi ?? '-' }</td>
                                <td>${bahan.satuan}</td>
                                <td>
                                    <span class="badge bg-${stokTersedia > 0 ? 'success' : (stokTersedia == 0 ? 'danger' : 'warning')}">
                                        ${stokTersedia}
                                    </span>
                                </td>
                                <td>
                                    <input type="number" class="form-control material-quantity" id="qty_${bahan.id}" 
                                           name="materials[${bahan.id}][jumlah]" min="1" max="${stokTersedia}" value="0" disabled 
                                           style="width: 100px;" placeholder="Jumlah">
                                    <input type="hidden" id="hid_${bahan.id}" name="materials[${bahan.id}][bahan_id]" value="${bahan.id}" disabled>
                                </td>
                            `;                            
                            materialsList.appendChild(row);
                        });
                        
                        // Show materials section
                        materialsSection.style.display = 'block';
                        
                        // Update progress indicator
                        document.querySelector('.progress-steps .step:nth-child(1)').classList.remove('active');
                        document.querySelector('.progress-steps .step:nth-child(1)').classList.add('completed');
                        document.querySelector('.progress-steps .step:nth-child(2)').classList.add('active');
                    } else {
                        materialsList.innerHTML = '<tr><td colspan="6" class="text-center">Tidak ada bahan tersedia</td></tr>';
                        materialsSection.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error fetching materials:', error);
                    const materialsList = document.getElementById('materials-list');
                    materialsList.innerHTML = '<tr><td colspan="6" class="text-center">Gagal memuat data bahan</td></tr>';
                    materialsSection.style.display = 'block';
                });
        }
    });
});

// Function to enable/disable quantity input based on checkbox
function toggleMaterialInput(bahanId) {
    const checkbox = document.querySelector(`.material-checkbox[value="${bahanId}"]`);
    const qtyInput = document.getElementById(`qty_${bahanId}`);
    const hidInput = document.getElementById(`hid_${bahanId}`);
    
    if (checkbox.checked) {
        qtyInput.disabled = false;
        if (hidInput) hidInput.disabled = false;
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
        if (hidInput) hidInput.disabled = true;
    }
    
    // Check if any materials are selected to show request section
    checkMaterialsSelection();
}

// Function to check if any materials are selected
function checkMaterialsSelection() {
    const checkboxes = document.querySelectorAll('.material-checkbox:checked');
    const requestSection = document.getElementById('request-section');
    const requestSectionExtra = document.getElementById('request-section-extra');
    const submitSection = document.getElementById('submit-section');
    
    if(checkboxes.length > 0) {
        // Update progress indicator
        document.querySelector('.progress-steps .step:nth-child(2)').classList.remove('active');
        document.querySelector('.progress-steps .step:nth-child(2)').classList.add('completed');
        document.querySelector('.progress-steps .step:nth-child(3)').classList.add('active');
        
        requestSection.style.display = 'block';
        requestSectionExtra.style.display = 'block';
        submitSection.style.display = 'block';
    } else {
        requestSection.style.display = 'none';
        requestSectionExtra.style.display = 'none';
        submitSection.style.display = 'none';
        
        // Update progress indicator
        document.querySelector('.progress-steps .step:nth-child(2)').classList.remove('completed');
        document.querySelector('.progress-steps .step:nth-child(2)').classList.add('active');
        document.querySelector('.progress-steps .step:nth-child(3)').classList.remove('active');
    }
}

// Form validation
document.getElementById('permintaanForm').addEventListener('submit', function(e) {
    const checkboxes = document.querySelectorAll('.material-checkbox:checked');
    let hasValidInputs = false;
    
    checkboxes.forEach(checkbox => {
        const bahanId = checkbox.value;
        const qtyInput = document.getElementById(`qty_${bahanId}`);
        if(qtyInput && parseInt(qtyInput.value) > 0) {
            hasValidInputs = true;
        }
    });
    
    if(!hasValidInputs) {
        e.preventDefault();
        alert('Silakan pilih setidaknya satu bahan dengan jumlah yang valid.');
        return false;
    }
    
    // Validate new required fields
    const tanggalKeluar = document.getElementById('tanggal_keluar').value;
    const instruktur = document.getElementById('instruktur').value;
    
    if (!tanggalKeluar) {
        e.preventDefault();
        alert('Tanggal Keluar harus diisi.');
        return false;
    }
    
    if (!instruktur) {
        e.preventDefault();
        alert('Instruktur harus diisi.');
        return false;
    }
});
</script>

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

@endsection
